<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Cashier\Subscription;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('admin.plans.index', ['plans' => Plan::orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.plans.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:plans,slug'],
            'description' => ['nullable', 'string'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'product_limit' => ['required', 'integer', 'min:0'],
            'trial_days' => ['required', 'integer', 'min:0'],
            'stripe_product_id' => ['nullable', 'string', 'max:255'],
            'stripe_price_id' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        Plan::create($data);

        return redirect()->route('admin.plans.index')->with('status', __('Plan created.'));
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.edit', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:plans,slug,'.$plan->id],
            'description' => ['nullable', 'string'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'product_limit' => ['required', 'integer', 'min:0'],
            'trial_days' => ['required', 'integer', 'min:0'],
            'stripe_product_id' => ['nullable', 'string', 'max:255'],
            'stripe_price_id' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $plan->update($data);

        return redirect()->route('admin.plans.index')->with('status', __('Plan updated.'));
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        $inUse = $plan->stripe_price_id
            ? Subscription::query()->where('stripe_price', $plan->stripe_price_id)->exists()
            : false;

        if ($inUse) {
            $plan->update(['is_active' => false]);

            return redirect()->route('admin.plans.index')->with('status', __('Plan deactivated because it is in use.'));
        }

        $plan->delete();

        return redirect()->route('admin.plans.index')->with('status', __('Plan deleted.'));
    }
}
