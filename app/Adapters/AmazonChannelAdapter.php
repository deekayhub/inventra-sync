<?php

namespace App\Adapters;

use App\Adapters\Concerns\VerifiesWebhookSignatures;
use App\Contracts\ChannelAdapter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

class AmazonChannelAdapter implements ChannelAdapter
{
    use VerifiesWebhookSignatures;

    private const DEFAULT_ENDPOINT = 'https://sellingpartnerapi-na.amazon.com';

    public function validateCredentials(array $credentials): bool
    {
        $this->assertCredentials($credentials);

        try {
            $response = $this->client($credentials)
                ->get($this->url($credentials, '/sellers/v1/marketplaceParticipations'));
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful();
    }

    public function fetchListings(array $credentials): array
    {
        $this->assertCredentials($credentials);

        $response = $this->client($credentials)
            ->get($this->url($credentials, '/listings/2021-08-01/items/'.rawurlencode($this->credential($credentials, 'seller_id'))), [
                'marketplaceIds' => $this->credential($credentials, 'marketplace_id'),
                'pageSize' => 20,
            ])
            ->throw();

        $listings = [];

        foreach ($response->json('items', []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $externalId = (string) ($item['sku'] ?? $item['asin'] ?? '');

            if ($externalId === '') {
                continue;
            }

            $summary = is_array($item['summaries'][0] ?? null) ? $item['summaries'][0] : [];
            $title = (string) ($summary['itemName'] ?? $externalId);
            $status = (string) ($summary['status'][0] ?? 'active');

            $listings[] = [
                'external_id' => $externalId,
                'title' => $title,
                'status' => $status,
            ];
        }

        return $listings;
    }

    public function pushInventory(array $credentials, string $externalId, int $quantity): bool
    {
        $this->assertCredentials($credentials);

        $sellerId = $this->credential($credentials, 'seller_id');
        $marketplaceId = $this->credential($credentials, 'marketplace_id');
        $sku = rawurlencode($externalId);

        $response = $this->client($credentials)
            ->put($this->url($credentials, "/listings/2021-08-01/items/{$sellerId}/{$sku}"), [
                'productType' => 'PRODUCT',
                'patches' => [
                    [
                        'op' => 'replace',
                        'path' => '/attributes/fulfillment_availability',
                        'value' => [
                            [
                                'fulfillment_channel_code' => 'DEFAULT',
                                'quantity' => $quantity,
                            ],
                        ],
                    ],
                ],
                'marketplaceIds' => [$marketplaceId],
            ]);

        return $response->throw()->successful();
    }

    public function fetchInventory(array $credentials, string $externalId): ?int
    {
        $this->assertCredentials($credentials);

        $response = $this->client($credentials)
            ->get($this->url($credentials, '/fba/inventory/v1/summaries'), [
                'granularityType' => 'Marketplace',
                'granularityId' => $this->credential($credentials, 'marketplace_id'),
                'marketplaceIds' => $this->credential($credentials, 'marketplace_id'),
                'sellerSkus' => $externalId,
            ]);

        if ($response->notFound()) {
            return null;
        }

        $summaries = $response->throw()->json('payload.inventorySummaries', []);

        foreach (is_array($summaries) ? $summaries : [] as $summary) {
            if (! is_array($summary)) {
                continue;
            }

            $quantity = $summary['totalQuantity'] ?? $summary['fulfillableQuantity'] ?? null;

            if (is_numeric($quantity)) {
                return (int) $quantity;
            }
        }

        return null;
    }

    public function verifyWebhookSignature(string $payload, string $signature, string $secret): bool
    {
        return $this->signaturesMatch($payload, $signature, $secret);
    }

    public function parseWebhookEvent(string $payload, array $headers): array
    {
        $decoded = json_decode($payload, true);

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Invalid Amazon webhook payload.');
        }

        $order = $this->normalizeOrder($decoded);
        $externalEventId = $this->headerValue($headers, 'X-Amz-Sns-Message-Id');

        if ($externalEventId === '') {
            $externalEventId = hash('sha256', $payload);
        }

        return [
            'external_event_id' => $externalEventId,
            'topic' => $this->headerValue($headers, 'X-Amz-Notification-Type') ?: 'amazon_order_created',
            'external_order_id' => $order['external_order_id'] ?? null,
            'payload' => $order,
        ];
    }

    public function fetchOrder(array $credentials, string $externalOrderId): array
    {
        $this->assertCredentials($credentials);

        $order = $this->client($credentials)
            ->get($this->url($credentials, '/orders/v0/orders/'.rawurlencode($externalOrderId)))
            ->throw()
            ->json('payload', []);

        if (! is_array($order)) {
            throw new InvalidArgumentException('Amazon order response was invalid.');
        }

        return $this->normalizeOrder($order);
    }

    /** @param array<string, mixed> $order */
    private function normalizeOrder(array $order): array
    {
        $externalOrderId = (string) ($order['AmazonOrderId'] ?? $order['id'] ?? '');

        if ($externalOrderId === '') {
            throw new InvalidArgumentException('Amazon order did not include an ID.');
        }

        $items = [];

        foreach (is_array($order['OrderItems'] ?? $order['items'] ?? null) ? ($order['OrderItems'] ?? $order['items']) : [] as $lineItem) {
            if (! is_array($lineItem)) {
                continue;
            }

            $externalItemId = (string) ($lineItem['OrderItemId'] ?? $lineItem['id'] ?? $lineItem['SKU'] ?? '');

            if ($externalItemId === '') {
                continue;
            }

            $itemPrice = is_array($lineItem['ItemPrice'] ?? null) ? $lineItem['ItemPrice'] : [];

            $items[] = [
                'external_item_id' => $externalItemId,
                'sku' => isset($lineItem['SellerSKU']) ? (string) $lineItem['SellerSKU'] : (isset($lineItem['sku']) ? (string) $lineItem['sku'] : null),
                'title' => (string) ($lineItem['Title'] ?? $lineItem['title'] ?? $externalItemId),
                'price' => (float) ($itemPrice['Amount'] ?? $lineItem['price'] ?? 0),
                'quantity' => max(1, (int) ($lineItem['QuantityOrdered'] ?? $lineItem['quantity'] ?? 1)),
            ];
        }

        $buyerInfo = is_array($order['BuyerInfo'] ?? null) ? $order['BuyerInfo'] : [];
        $orderTotal = is_array($order['OrderTotal'] ?? null) ? $order['OrderTotal'] : [];
        $status = match (mb_strtolower((string) ($order['OrderStatus'] ?? $order['status'] ?? ''))) {
            'pending' => 'pending',
            'unshipped', 'partiallyshipped' => 'processing',
            'shipped' => 'fulfilled',
            'canceled', 'cancelled' => 'cancelled',
            default => 'confirmed',
        };

        return [
            'external_order_id' => $externalOrderId,
            'status' => $status,
            'currency' => strtoupper((string) ($orderTotal['CurrencyCode'] ?? $order['currency'] ?? 'USD')),
            'customer_name' => isset($buyerInfo['BuyerName']) ? (string) $buyerInfo['BuyerName'] : ($order['customer_name'] ?? null),
            'customer_email' => $buyerInfo['BuyerEmail'] ?? $order['customer_email'] ?? null,
            'total_amount' => (float) ($orderTotal['Amount'] ?? $order['total_amount'] ?? 0),
            'ordered_at' => $order['PurchaseDate'] ?? $order['ordered_at'] ?? null,
            'items' => $items,
        ];
    }

    /** @param array<string, string> $credentials */
    private function assertCredentials(array $credentials): void
    {
        foreach (['seller_id', 'marketplace_id', 'access_token'] as $key) {
            $this->credential($credentials, $key);
        }

        $endpoint = $credentials['endpoint'] ?? self::DEFAULT_ENDPOINT;

        if (! is_string($endpoint) || ! preg_match('#^https://#i', $endpoint)) {
            throw new InvalidArgumentException('Invalid Amazon endpoint.');
        }
    }

    /** @param array<string, string> $credentials */
    private function credential(array $credentials, string $key): string
    {
        $value = $credentials[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("Missing channel credential [{$key}].");
        }

        return trim($value);
    }

    /** @param array<string, string> $credentials */
    private function url(array $credentials, string $path): string
    {
        $endpoint = rtrim((string) ($credentials['endpoint'] ?? self::DEFAULT_ENDPOINT), '/');

        return $endpoint.$path;
    }

    /** @param array<string, string> $credentials */
    private function client(array $credentials): PendingRequest
    {
        return Http::withToken($this->credential($credentials, 'access_token'))
            ->acceptJson()
            ->withoutRedirecting()
            ->connectTimeout((int) config('channels.http.connect_timeout'))
            ->timeout((int) config('channels.http.timeout'))
            ->retry(
                (int) config('channels.http.retry_times'),
                (int) config('channels.http.retry_delay_ms'),
                fn (?Throwable $exception): bool => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429)),
                throw: false,
            );
    }
}
