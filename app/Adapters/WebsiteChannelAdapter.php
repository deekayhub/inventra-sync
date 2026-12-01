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

class WebsiteChannelAdapter implements ChannelAdapter
{
    use VerifiesWebhookSignatures;

    public function validateCredentials(array $credentials): bool
    {
        $this->assertCredentials($credentials);

        try {
            $response = $this->client($credentials)
                ->get($this->url($credentials, '/api/inventra/connection'));
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful();
    }

    public function fetchListings(array $credentials): array
    {
        $this->assertCredentials($credentials);

        $response = $this->client($credentials)
            ->get($this->url($credentials, '/api/inventra/listings'))
            ->throw();

        $listings = [];

        foreach ($response->json('data', $response->json('listings', [])) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $externalId = (string) ($item['external_id'] ?? $item['id'] ?? $item['sku'] ?? '');

            if ($externalId === '') {
                continue;
            }

            $listings[] = [
                'external_id' => $externalId,
                'title' => (string) ($item['title'] ?? $item['name'] ?? $externalId),
                'status' => (string) ($item['status'] ?? 'active'),
            ];
        }

        return $listings;
    }

    public function pushInventory(array $credentials, string $externalId, int $quantity): bool
    {
        $this->assertCredentials($credentials);

        $response = $this->client($credentials)
            ->put($this->url($credentials, '/api/inventra/inventory/'.rawurlencode($externalId)), [
                'external_id' => $externalId,
                'quantity' => $quantity,
            ]);

        return $response->throw()->successful();
    }

    public function fetchInventory(array $credentials, string $externalId): ?int
    {
        $this->assertCredentials($credentials);

        $response = $this->client($credentials)
            ->get($this->url($credentials, '/api/inventra/inventory/'.rawurlencode($externalId)));

        if ($response->notFound()) {
            return null;
        }

        $quantity = $response->throw()->json('quantity', $response->json('data.quantity'));

        return is_numeric($quantity) ? (int) $quantity : null;
    }

    public function verifyWebhookSignature(string $payload, string $signature, string $secret): bool
    {
        return $this->signaturesMatch($payload, $signature, $secret);
    }

    public function parseWebhookEvent(string $payload, array $headers): array
    {
        $decoded = json_decode($payload, true);

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Invalid website webhook payload.');
        }

        $order = $this->normalizeOrder($decoded);
        $externalEventId = $this->headerValue($headers, 'X-Website-Webhook-Id');

        if ($externalEventId === '') {
            $externalEventId = hash('sha256', $payload);
        }

        return [
            'external_event_id' => $externalEventId,
            'topic' => $this->headerValue($headers, 'X-Website-Topic') ?: 'orders/create',
            'external_order_id' => $order['external_order_id'] ?? null,
            'payload' => $order,
        ];
    }

    public function fetchOrder(array $credentials, string $externalOrderId): array
    {
        $this->assertCredentials($credentials);

        $response = $this->client($credentials)
            ->get($this->url($credentials, '/api/inventra/orders/'.rawurlencode($externalOrderId)))
            ->throw();

        $order = $response->json('data');

        if (! is_array($order)) {
            $order = $response->json();
        }

        if (! is_array($order)) {
            throw new InvalidArgumentException('Website order response was invalid.');
        }

        return $this->normalizeOrder($order);
    }

    /** @param array<string, mixed> $order */
    private function normalizeOrder(array $order): array
    {
        $payload = is_array($order['order'] ?? null) ? $order['order'] : $order;
        $externalOrderId = (string) ($payload['external_order_id'] ?? $payload['id'] ?? $payload['order_id'] ?? '');

        if ($externalOrderId === '') {
            throw new InvalidArgumentException('Website order did not include an ID.');
        }

        $items = [];

        foreach (is_array($payload['items'] ?? $payload['line_items'] ?? null) ? ($payload['items'] ?? $payload['line_items']) : [] as $lineItem) {
            if (! is_array($lineItem)) {
                continue;
            }

            $externalItemId = (string) ($lineItem['external_item_id'] ?? $lineItem['id'] ?? $lineItem['sku'] ?? '');

            if ($externalItemId === '') {
                continue;
            }

            $items[] = [
                'external_item_id' => $externalItemId,
                'sku' => isset($lineItem['sku']) ? (string) $lineItem['sku'] : null,
                'title' => (string) ($lineItem['title'] ?? $lineItem['name'] ?? $externalItemId),
                'price' => (float) ($lineItem['price'] ?? 0),
                'quantity' => max(1, (int) ($lineItem['quantity'] ?? 1)),
            ];
        }

        return [
            'external_order_id' => $externalOrderId,
            'status' => (string) ($payload['status'] ?? 'confirmed'),
            'currency' => strtoupper((string) ($payload['currency'] ?? 'USD')),
            'customer_name' => isset($payload['customer_name']) ? (string) $payload['customer_name'] : null,
            'customer_email' => isset($payload['customer_email']) ? (string) $payload['customer_email'] : null,
            'total_amount' => (float) ($payload['total_amount'] ?? $payload['total'] ?? 0),
            'ordered_at' => $payload['ordered_at'] ?? $payload['created_at'] ?? null,
            'items' => $items,
        ];
    }

    /** @param array<string, string> $credentials */
    private function assertCredentials(array $credentials): void
    {
        $this->credential($credentials, 'base_url');
        $this->credential($credentials, 'api_key');
    }

    /** @param array<string, string> $credentials */
    private function credential(array $credentials, string $key): string
    {
        $value = $credentials[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("Missing channel credential [{$key}].");
        }

        if ($key === 'base_url') {
            $parts = parse_url(trim($value));
            $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';

            if (
                ! is_array($parts)
                || ($parts['scheme'] ?? null) !== 'https'
                || $host === ''
                || filter_var($host, FILTER_VALIDATE_IP) !== false
                || in_array(mb_strtolower($host), ['localhost'], true)
            ) {
                throw new InvalidArgumentException('Invalid website base URL.');
            }
        }

        return trim($value);
    }

    /** @param array<string, string> $credentials */
    private function url(array $credentials, string $path): string
    {
        return rtrim($this->credential($credentials, 'base_url'), '/').$path;
    }

    /** @param array<string, string> $credentials */
    private function client(array $credentials): PendingRequest
    {
        return Http::withToken($this->credential($credentials, 'api_key'))
            ->acceptJson()
            ->asJson()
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
