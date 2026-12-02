<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('Shopify connection setup') }}</h3>
    <p class="mt-1 text-sm text-muted-foreground">{{ __('Use this guide to connect a Shopify store and receive inventory/order updates safely.') }}</p>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-line bg-muted/20 p-4">
            <h4 class="text-sm font-semibold text-foreground">{{ __('Credentials required in Inventra') }}</h4>
            <ul class="mt-2 space-y-1 text-sm text-muted-foreground">
                <li><span class="font-medium text-foreground">{{ __('Connection name') }}</span> - any internal label.</li>
                <li><span class="font-medium text-foreground">{{ __('Shopify domain') }}</span> - e.g. <code class="rounded bg-muted px-1 py-0.5">your-store.myshopify.com</code>.</li>
                <li><span class="font-medium text-foreground">{{ __('Admin API access token') }}</span> - private/custom app token with required product/inventory/order permissions.</li>
                <li><span class="font-medium text-foreground">{{ __('Inventory location ID') }}</span> - Shopify location used for stock pushes.</li>
                <li><span class="font-medium text-foreground">{{ __('Webhook signing secret') }}</span> - used to verify incoming webhooks.</li>
            </ul>
        </div>

        <div class="rounded-xl border border-line bg-muted/20 p-4">
            <h4 class="text-sm font-semibold text-foreground">{{ __('What Inventra does') }}</h4>
            <ul class="mt-2 space-y-1 text-sm text-muted-foreground">
                <li>{{ __('Validates credentials against Shopify API.') }}</li>
                <li>{{ __('Imports listings from Shopify products/variants.') }}</li>
                <li>{{ __('Pushes inventory updates to the configured location.') }}</li>
                <li>{{ __('Receives and verifies Shopify order webhooks before processing.') }}</li>
            </ul>
        </div>
    </div>
</section>

<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('Webhook configuration') }}</h3>
    <div class="mt-3 space-y-3 text-sm text-muted-foreground">
        <p>{{ __('Create Shopify order webhooks pointing to this tenant URL:') }}</p>
        <pre class="overflow-x-auto rounded-lg border border-line bg-zinc-950 p-3 text-xs text-zinc-100"><code>{{ $webhookUrl }}</code></pre>
        <p>{{ __('Signature header expected by Inventra:') }} <code class="rounded bg-muted px-1 py-0.5">X-Shopify-Hmac-Sha256</code></p>
        <p>{{ __('Use the same webhook signing secret in Shopify and in Inventra. Only verified order webhooks are accepted and processed.') }}</p>
    </div>
</section>
