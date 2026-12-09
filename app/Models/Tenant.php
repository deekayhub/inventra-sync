<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    use Billable;

    // Single-database tenancy: no HasDatabase trait.
    use HasDomains;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    public const RESERVED_SUBDOMAINS = [
        'admin', 'api', 'app', 'assets', 'cdn', 'ftp', 'help', 'localhost', 'mail', 'static', 'support', 'www',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    /**
     * @return list<string>
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'email',
            'data',
        ];
    }

    /**
     * Normalize a hostname submitted through a form.
     */
    public static function normalizeHostname(string $domain): string
    {
        $domain = Str::lower(trim($domain));
        $domain = Str::after($domain, 'https://');
        $domain = Str::after($domain, 'http://');
        $domain = Str::before($domain, '/');
        $domain = Str::before($domain, ':');

        return rtrim($domain, '.');
    }

    /**
     * Status is stored in the virtual data column. Existing tenants without
     * an explicit value are treated as active.
     */
    protected function status(): Attribute
    {
        return Attribute::get(function (mixed $value): string {
            return $value === self::STATUS_SUSPENDED ? self::STATUS_SUSPENDED : self::STATUS_ACTIVE;
        });
    }

    public function plan(): ?Plan
    {
        $planId = $this->planId();

        return $planId ? Plan::query()->find($planId) : null;
    }

    public function planId(): ?int
    {
        $value = $this->getAttribute('plan_id');

        return is_numeric($value) ? (int) $value : null;
    }

    public function assignPlan(Plan $plan, ?Carbon $trialEndsAt = null, bool $markTrialUsed = true): void
    {
        $attributes = [
            'plan_id' => $plan->getKey(),
        ];

        if ($trialEndsAt !== null) {
            $attributes['trial_ends_at'] = $trialEndsAt->toIso8601String();
            $attributes['trial_started_at'] = now()->toIso8601String();
        }

        if ($markTrialUsed && $trialEndsAt !== null) {
            $attributes['trial_used_at'] = now()->toIso8601String();
        }

        $this->update($attributes);
    }

    public function trialEndsAt(): ?Carbon
    {
        $value = $this->getAttribute('trial_ends_at');

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public function trialDaysRemaining(): ?int
    {
        $endsAt = $this->trialEndsAt();

        if (! $endsAt) {
            return null;
        }

        return max(0, (int) now()->startOfDay()->diffInDays($endsAt->startOfDay(), false));
    }

    public function isOnTrial(): bool
    {
        $endsAt = $this->trialEndsAt();

        return $endsAt !== null && $endsAt->isFuture();
    }

    public function hasUsedTrial(): bool
    {
        return filled($this->getAttribute('trial_used_at'));
    }

    public function billingStatusLabel(): string
    {
        $subscription = $this->subscription('default');

        if ($subscription) {
            if (method_exists($subscription, 'onTrial') && $subscription->onTrial()) {
                return 'trialing';
            }

            return (string) ($subscription->stripe_status ?? 'active');
        }

        if ($this->isOnTrial()) {
            return 'trialing';
        }

        if ($this->trialEndsAt()?->isPast()) {
            return 'trial_expired';
        }

        if ($this->planId() !== null) {
            return 'no_subscription';
        }

        return 'unsubscribed';
    }

    public function hasBillingAccess(): bool
    {
        $subscription = $this->subscription('default');

        if ($subscription) {
            $status = (string) ($subscription->stripe_status ?? '');

            if (in_array($status, ['active', 'trialing'], true)) {
                return true;
            }

            if (method_exists($subscription, 'onGracePeriod') && $subscription->onGracePeriod()) {
                return true;
            }

            if (method_exists($subscription, 'onTrial') && $subscription->onTrial()) {
                return true;
            }

            if ($status === 'past_due') {
                return true; // grace handling can be tightened later
            }

            return false;
        }

        // Local trial mode (before Stripe checkout / when Stripe not configured).
        if ($this->isOnTrial()) {
            return true;
        }

        // No plan selected means don't block legacy tenants.
        if ($this->planId() === null && $this->trialEndsAt() === null) {
            return true;
        }

        return false;
    }

    /**
     * Restrict the query to active tenants.
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('data->status', self::STATUS_ACTIVE)
                ->orWhereNull('data->status');
        });
    }

    /**
     * Restrict the query to suspended tenants.
     */
    #[Scope]
    protected function suspended(Builder $query): Builder
    {
        return $query->where('data->status', self::STATUS_SUSPENDED);
    }

    /**
     * Resolve the short subdomain label for this tenant, if any.
     */
    public function subdomain(): ?string
    {
        $centralDomain = (string) config('tenancy.central_domains')[0];

        return $this->domainNames()
            ->map(function (string $domain) use ($centralDomain): ?string {
                if (str_ends_with($domain, '.'.$centralDomain)) {
                    return Str::before($domain, '.'.$centralDomain);
                }

                return str_contains($domain, '.') ? null : $domain;
            })
            ->filter()
            ->first();
    }

    /**
     * Resolve the custom hostname for this tenant, if any.
     */
    public function customDomain(): ?string
    {
        $centralDomain = (string) config('tenancy.central_domains')[0];

        return $this->domainNames()->first(
            fn (string $domain): bool => str_contains($domain, '.') && ! str_ends_with($domain, '.'.$centralDomain)
        );
    }

    /**
     * Resolve the hostname a user should land on after authenticating.
     */
    public function preferredHost(): ?string
    {
        $customDomain = $this->customDomain();

        if ($customDomain !== null) {
            return $customDomain;
        }

        $subdomain = $this->subdomain();

        if ($subdomain === null) {
            return null;
        }

        return $subdomain.'.'.config('tenancy.central_domains')[0];
    }

    /** @return Collection<int, string> */
    private function domainNames(): Collection
    {
        $domains = $this->relationLoaded('domains')
            ? $this->getRelation('domains')
            : $this->domains()->get();

        return $domains->pluck('domain')
            ->map(fn (mixed $domain): string => (string) $domain)
            ->values();
    }
}
