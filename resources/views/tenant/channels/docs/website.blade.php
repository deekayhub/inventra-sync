<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('Custom website connection setup') }}</h3>
    <p class="mt-1 text-sm text-muted-foreground">{{ __('Use this when you sell on your own website/app and want Inventra to sync listings, inventory, and orders through a simple API contract.') }}</p>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-line bg-muted/20 p-4">
            <h4 class="text-sm font-semibold text-foreground">{{ __('Credentials required in Inventra') }}</h4>
            <ul class="mt-2 space-y-1 text-sm text-muted-foreground">
                <li><span class="font-medium text-foreground">{{ __('Website URL') }}</span> - public HTTPS base URL, e.g. <code class="rounded bg-muted px-1 py-0.5">https://mystore.com</code>.</li>
                <li><span class="font-medium text-foreground">{{ __('API key') }}</span> - sent by Inventra as <code class="rounded bg-muted px-1 py-0.5">Authorization: Bearer &lt;api_key&gt;</code>.</li>
                <li><span class="font-medium text-foreground">{{ __('Webhook signing secret') }}</span> - used to verify webhooks sent from your website to Inventra.</li>
            </ul>
        </div>
        <div class="rounded-xl border border-line bg-muted/20 p-4">
            <h4 class="text-sm font-semibold text-foreground">{{ __('How it works') }}</h4>
            <ul class="mt-2 space-y-1 text-sm text-muted-foreground">
                <li>{{ __('Inventra calls your website API to validate connection, import listings, and push/fetch inventory.') }}</li>
                <li>{{ __('Your website sends signed order webhooks to Inventra.') }}</li>
                <li>{{ __('Inventra verifies signature, deduplicates payloads, and processes order events asynchronously.') }}</li>
            </ul>
        </div>
    </div>
</section>

<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('1) Endpoints your website must expose') }}</h3>
    <p class="mt-1 text-sm text-muted-foreground">{{ __('Implement these endpoints on your website. Inventra authenticates with the API key bearer token.') }}</p>

    <div class="mt-4 overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead>
                <tr class="border-b border-line text-[11px] font-semibold uppercase tracking-[0.08em] text-muted-foreground">
                    <th class="px-3 py-2">{{ __('Method') }}</th>
                    <th class="px-3 py-2">{{ __('Path') }}</th>
                    <th class="px-3 py-2">{{ __('Purpose') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line text-muted-foreground">
                <tr><td class="px-3 py-2 font-medium text-foreground">GET</td><td class="px-3 py-2 font-mono text-xs">/api/inventra/connection</td><td class="px-3 py-2">{{ __('Connection/credential check. Return 200 OK.') }}</td></tr>
                <tr><td class="px-3 py-2 font-medium text-foreground">GET</td><td class="px-3 py-2 font-mono text-xs">/api/inventra/listings</td><td class="px-3 py-2">{{ __('Return listings/products to import.') }}</td></tr>
                <tr><td class="px-3 py-2 font-medium text-foreground">GET</td><td class="px-3 py-2 font-mono text-xs">/api/inventra/inventory/{externalId}</td><td class="px-3 py-2">{{ __('Return current quantity for a listing/SKU.') }}</td></tr>
                <tr><td class="px-3 py-2 font-medium text-foreground">PUT</td><td class="px-3 py-2 font-mono text-xs">/api/inventra/inventory/{externalId}</td><td class="px-3 py-2">{{ __('Accept inventory pushes from Inventra.') }}</td></tr>
                <tr><td class="px-3 py-2 font-medium text-foreground">GET</td><td class="px-3 py-2 font-mono text-xs">/api/inventra/orders/{externalOrderId}</td><td class="px-3 py-2">{{ __('Optional but recommended: fetch full order details.') }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-muted-foreground">{{ __('Listings response example') }}</p>
            <pre class="mt-2 overflow-x-auto rounded-lg border border-line bg-zinc-950 p-3 text-xs text-zinc-100"><code>{
  "data": [
    {
      "external_id": "SKU-1",
      "title": "Black T-Shirt",
      "status": "active"
    }
  ]
}</code></pre>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-muted-foreground">{{ __('Inventory push request example') }}</p>
            <pre class="mt-2 overflow-x-auto rounded-lg border border-line bg-zinc-950 p-3 text-xs text-zinc-100"><code>PUT /api/inventra/inventory/SKU-1
Authorization: Bearer &lt;api_key&gt;
Content-Type: application/json

{
  "external_id": "SKU-1",
  "quantity": 12
}</code></pre>
        </div>
    </div>
</section>

<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('2) Send order webhooks from your website to Inventra') }}</h3>
    <p class="mt-1 text-sm text-muted-foreground">{{ __('When an order is created/updated on your website, POST a signed webhook to Inventra.') }}</p>

    <div class="mt-3 space-y-3 text-sm text-muted-foreground">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-muted-foreground">{{ __('Webhook URL') }}</p>
            <pre class="mt-2 overflow-x-auto rounded-lg border border-line bg-zinc-950 p-3 text-xs text-zinc-100"><code>POST {{ $webhookUrl }}</code></pre>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-muted-foreground">{{ __('Required headers') }}</p>
            <pre class="mt-2 overflow-x-auto rounded-lg border border-line bg-zinc-950 p-3 text-xs text-zinc-100"><code>Content-Type: application/json
X-Website-Signature: &lt;base64_hmac_sha256(raw_body, webhook_secret)&gt;
X-Website-Webhook-Id: &lt;unique-event-id&gt;
X-Website-Topic: orders/create</code></pre>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-muted-foreground">{{ __('Payload example') }}</p>
            <pre class="mt-2 overflow-x-auto rounded-lg border border-line bg-zinc-950 p-3 text-xs text-zinc-100"><code>{
  "id": "1001",
  "status": "confirmed",
  "currency": "USD",
  "customer_name": "Jane Doe",
  "customer_email": "jane@example.com",
  "total_amount": 199.99,
  "ordered_at": "2026-12-01T10:00:00Z",
  "items": [
    {
      "id": "1",
      "sku": "SKU-1",
      "title": "Black T-Shirt",
      "price": 99.995,
      "quantity": 2
    }
  ]
}</code></pre>
        </div>
        <p>{{ __('Signature format:') }} <code class="rounded bg-muted px-1 py-0.5">base64_encode(hash_hmac('sha256', $rawBody, $webhookSecret, true))</code>. {{ __('Inventra also accepts `sha256=<signature>`.') }}</p>
    </div>
</section>

<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('3) Test the integration') }}</h3>
    <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-muted-foreground">
        <li>{{ __('Connect your website in Inventra with HTTPS URL, API key, and webhook secret.') }}</li>
        <li>{{ __('From Channels, click Import and confirm listings appear.') }}</li>
        <li>{{ __('Send a signed test webhook to the URL above and verify the order is imported.') }}</li>
        <li>{{ __('Adjust stock in Inventra and confirm your website receives the PUT inventory request.') }}</li>
    </ol>
    <p class="mt-3 text-xs text-muted-foreground">{{ __('Important: use a public HTTPS website URL. Localhost/private IPs are rejected for security.') }}</p>
</section>
