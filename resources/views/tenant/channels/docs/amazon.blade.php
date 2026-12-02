<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('Amazon connection setup') }}</h3>
    <p class="mt-1 text-sm text-muted-foreground">{{ __('Connect Amazon SP-API credentials so Inventra can sync listings, inventory, and orders.') }}</p>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-line bg-muted/20 p-4">
            <h4 class="text-sm font-semibold text-foreground">{{ __('Credentials required in Inventra') }}</h4>
            <ul class="mt-2 space-y-1 text-sm text-muted-foreground">
                <li><span class="font-medium text-foreground">{{ __('Seller ID') }}</span> - your Amazon seller identifier.</li>
                <li><span class="font-medium text-foreground">{{ __('Marketplace ID') }}</span> - marketplace to sync (e.g. ATVPDKIKX0DER).</li>
                <li><span class="font-medium text-foreground">{{ __('SP-API access token') }}</span> - access token for API requests.</li>
                <li><span class="font-medium text-foreground">{{ __('SP-API endpoint') }}</span> - regional endpoint, default <code class="rounded bg-muted px-1 py-0.5">https://sellingpartnerapi-na.amazon.com</code>.</li>
                <li><span class="font-medium text-foreground">{{ __('Webhook signing secret') }}</span> - used to verify inbound notifications.</li>
            </ul>
        </div>

        <div class="rounded-xl border border-line bg-muted/20 p-4">
            <h4 class="text-sm font-semibold text-foreground">{{ __('Setup checklist') }}</h4>
            <ul class="mt-2 space-y-1 text-sm text-muted-foreground">
                <li>{{ __('Configure SP-API app/authorization in Amazon Seller Central/Developer setup.') }}</li>
                <li>{{ __('Ensure the token has permissions for listings, inventory, and orders as needed.') }}</li>
                <li>{{ __('Use the correct regional endpoint and marketplace ID for your seller account.') }}</li>
                <li>{{ __('Configure order notifications/webhooks to post to the Inventra webhook URL with a verifiable signature.') }}</li>
            </ul>
        </div>
    </div>
</section>

<section class="surface-card p-4 sm:p-5">
    <h3 class="text-base font-semibold text-foreground">{{ __('Webhook configuration') }}</h3>
    <div class="mt-3 space-y-3 text-sm text-muted-foreground">
        <p>{{ __('Inventra webhook URL for this Amazon connection:') }}</p>
        <pre class="overflow-x-auto rounded-lg border border-line bg-zinc-950 p-3 text-xs text-zinc-100"><code>{{ $webhookUrl }}</code></pre>
        <p>{{ __('Signature header expected by current Inventra implementation:') }} <code class="rounded bg-muted px-1 py-0.5">X-Amz-Signature</code></p>
        <p>{{ __('Inventra verifies the raw payload HMAC using your webhook signing secret before processing order events. Confirm your Amazon notification/signing setup matches this contract before going live.') }}</p>
    </div>
</section>
