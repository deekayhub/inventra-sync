<?php

use App\Adapters\AmazonChannelAdapter;
use App\Adapters\ChannelAdapterResolver;
use App\Adapters\ShopifyChannelAdapter;
use App\Adapters\WebsiteChannelAdapter;
use App\Models\ChannelConnection;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    config()->set('channels.shopify.api_version', '2025-10');
});

test('shopify adapter validates credentials against the shop endpoint', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://demo-store.myshopify.com/admin/api/2025-10/shop.json' => Http::response(['shop' => ['id' => 1]], 200),
    ]);

    $valid = app(ShopifyChannelAdapter::class)->validateCredentials([
        'shop_domain' => 'demo-store.myshopify.com',
        'access_token' => 'secret-token',
        'location_id' => '9',
    ]);

    expect($valid)->toBeTrue();
});

test('shopify adapter fails safely for invalid credentials', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://demo-store.myshopify.com/admin/api/2025-10/shop.json' => Http::response(['errors' => 'Unauthorized'], 401),
    ]);

    $valid = app(ShopifyChannelAdapter::class)->validateCredentials([
        'shop_domain' => 'demo-store.myshopify.com',
        'access_token' => 'bad-token',
        'location_id' => '9',
    ]);

    expect($valid)->toBeFalse();
});

test('shopify adapter does not follow redirects from a shop url', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://demo-store.myshopify.com/admin/api/2025-10/shop.json' => Http::response('', 302, [
            'Location' => 'http://127.0.0.1/private',
        ]),
    ]);

    $valid = app(ShopifyChannelAdapter::class)->validateCredentials([
        'shop_domain' => 'demo-store.myshopify.com',
        'access_token' => 'secret-token',
        'location_id' => '9',
    ]);

    expect($valid)->toBeFalse();

    Http::assertSentCount(1);
});

test('shopify adapter maps product variants to inventory item listings', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://demo-store.myshopify.com/admin/api/2025-10/products.json*' => Http::response([
            'products' => [
                [
                    'id' => 101,
                    'title' => 'Widget',
                    'status' => 'active',
                    'variants' => [
                        ['id' => 201, 'inventory_item_id' => 301, 'title' => 'Default'],
                    ],
                ],
            ],
        ], 200),
    ]);

    $listings = app(ShopifyChannelAdapter::class)->fetchListings([
        'shop_domain' => 'demo-store.myshopify.com',
        'access_token' => 'secret-token',
        'location_id' => '9',
    ]);

    expect($listings)->toBe([
        ['external_id' => '301', 'title' => 'Widget Default', 'status' => 'active'],
    ]);
});

test('shopify adapter pushes inventory to the configured location', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://demo-store.myshopify.com/admin/api/2025-10/inventory_levels/set.json' => Http::response([], 200),
    ]);

    $pushed = app(ShopifyChannelAdapter::class)->pushInventory([
        'shop_domain' => 'demo-store.myshopify.com',
        'access_token' => 'secret-token',
        'location_id' => '9',
    ], '301', 12);

    expect($pushed)->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === 'https://demo-store.myshopify.com/admin/api/2025-10/inventory_levels/set.json'
        && $request->header('X-Shopify-Access-Token') === ['secret-token']
        && $request['location_id'] === '9'
        && $request['inventory_item_id'] === '301'
        && $request['available'] === 12);
});

test('amazon adapter validates credentials against the marketplace participations endpoint', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://sellingpartnerapi-na.amazon.com/sellers/v1/marketplaceParticipations' => Http::response(['payload' => []], 200),
    ]);

    $valid = app(AmazonChannelAdapter::class)->validateCredentials([
        'seller_id' => 'A1SELLER',
        'marketplace_id' => 'ATVPDKIKX0DER',
        'access_token' => 'secret-token',
        'endpoint' => 'https://sellingpartnerapi-na.amazon.com',
    ]);

    expect($valid)->toBeTrue();
});

test('amazon adapter fetches listings and pushes inventory', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://sellingpartnerapi-na.amazon.com/listings/2021-08-01/items/A1SELLER*' => Http::response([
            'items' => [
                [
                    'sku' => 'SKU-1',
                    'summaries' => [['itemName' => 'Widget', 'status' => ['BUYABLE']]],
                ],
            ],
        ], 200),
        'https://sellingpartnerapi-na.amazon.com/listings/2021-08-01/items/A1SELLER/SKU-1' => Http::response([], 200),
    ]);

    $adapter = app(AmazonChannelAdapter::class);
    $credentials = [
        'seller_id' => 'A1SELLER',
        'marketplace_id' => 'ATVPDKIKX0DER',
        'access_token' => 'secret-token',
        'endpoint' => 'https://sellingpartnerapi-na.amazon.com',
    ];

    expect($adapter->fetchListings($credentials))->toBe([
        ['external_id' => 'SKU-1', 'title' => 'Widget', 'status' => 'BUYABLE'],
    ]);

    expect($adapter->pushInventory($credentials, 'SKU-1', 8))->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && str_contains($request->url(), '/listings/2021-08-01/items/A1SELLER/SKU-1')
        && $request->hasHeader('Authorization', 'Bearer secret-token'));
});

test('website adapter validates credentials and fetches listings', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://mystore.example.com/api/inventra/connection' => Http::response(['ok' => true], 200),
        'https://mystore.example.com/api/inventra/listings' => Http::response([
            'data' => [
                ['external_id' => 'SKU-1', 'title' => 'Widget', 'status' => 'active'],
            ],
        ], 200),
    ]);

    $adapter = app(WebsiteChannelAdapter::class);
    $credentials = [
        'base_url' => 'https://mystore.example.com',
        'api_key' => 'secret-key',
    ];

    expect($adapter->validateCredentials($credentials))->toBeTrue()
        ->and($adapter->fetchListings($credentials))->toBe([
            ['external_id' => 'SKU-1', 'title' => 'Widget', 'status' => 'active'],
        ]);
});

test('resolver returns the adapter for each supported provider', function (): void {
    $resolver = app(ChannelAdapterResolver::class);

    expect($resolver->resolve(ChannelConnection::PROVIDER_SHOPIFY))->toBeInstanceOf(ShopifyChannelAdapter::class)
        ->and($resolver->resolve(ChannelConnection::PROVIDER_AMAZON))->toBeInstanceOf(AmazonChannelAdapter::class)
        ->and($resolver->resolve(ChannelConnection::PROVIDER_WEBSITE))->toBeInstanceOf(WebsiteChannelAdapter::class);
});
