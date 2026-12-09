<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\LoginController;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $plans = Plan::query()->where('is_active', true)->orderBy('monthly_price')->get();
        $requestedPlan = $request->query('plan');
        $selectedPlanId = old('plan_id');

        if (! $selectedPlanId && is_string($requestedPlan) && $requestedPlan !== '') {
            $matchedPlan = $plans->first(fn (Plan $plan): bool => (string) $plan->slug === $requestedPlan || (string) $plan->id === $requestedPlan);
            $selectedPlanId = $matchedPlan?->id;
        }

        return view('auth.register', [
            'plans' => $plans,
            'selectedPlanId' => $selectedPlanId,
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->normalizeInput($request);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'tenant_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'subdomain' => [
                'required',
                'string',
                'max:63',
                'regex:/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/',
                'not_in:'.implode(',', Tenant::RESERVED_SUBDOMAINS),
                Rule::unique('domains', 'domain'),
            ],
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], $this->messages());

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request): void {
            $centralDomain = (string) config('tenancy.central_domains')[0];
            $subdomain = (string) $request->input('subdomain');

            if ($subdomain !== '' && DB::table('domains')->where('domain', $subdomain.'.'.$centralDomain)->exists()) {
                $validator->errors()->add('subdomain', __('That subdomain is already in use.'));
            }
        });

        $validated = $validator->validate();
        $plan = Plan::query()->where('is_active', true)->findOrFail((int) $validated['plan_id']);

        [$tenant, $user] = DB::transaction(function () use ($validated, $plan): array {
            $tenant = Tenant::create([
                'name' => $validated['tenant_name'],
                'email' => $validated['email'],
            ]);

            $tenant->domains()->create(['domain' => $validated['subdomain']]);

            $trialEndsAt = now()->addDays(max(0, (int) $plan->trial_days));
            $tenant->assignPlan($plan, $trialEndsAt, true);
            $tenant->forceFill(['trial_ends_at' => $trialEndsAt])->save();

            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $user->forceFill(['tenant_id' => $tenant->getTenantKey()])->save();

            $this->assignOwnerRole($tenant, $user);

            return [$tenant, $user];
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        $host = $validated['subdomain'].'.'.config('tenancy.central_domains')[0];

        return redirect(tenant_route($host, 'tenant.login', [
            'token' => LoginController::issueToken($user, $tenant),
        ]));
    }

    private function assignOwnerRole(Tenant $tenant, User $user): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $previousCacheKey = $registrar->cacheKey;

        $registrar->setPermissionsTeamId($tenant->getTenantKey());
        $registrar->initializeCache();
        $registrar->cacheKey = (string) config('permission.cache.key').'.tenant.'.$tenant->getTenantKey();

        try {
            $user->assignRole(Role::findByName(PermissionSeeder::ADMIN_ROLE));
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->initializeCache();
            $registrar->cacheKey = $previousCacheKey;
        }
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'subdomain.regex' => __('Use lowercase letters, numbers and hyphens only.'),
            'subdomain.not_in' => __('That subdomain is reserved.'),
            'subdomain.unique' => __('That subdomain is already in use.'),
            'subdomain.required' => __('Choose a subdomain.'),
            'plan_id.required' => __('Choose a plan to start your trial.'),
            'plan_id.exists' => __('Selected plan is not available.'),
        ];
    }

    private function normalizeInput(Request $request): void
    {
        $subdomain = $request->string('subdomain')->toString();

        $request->merge([
            'subdomain' => $subdomain !== '' ? Str::lower(trim(Str::replace(' ', '-', $subdomain))) : null,
        ]);
    }
}
