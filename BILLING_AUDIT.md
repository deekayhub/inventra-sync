# BILLING_AUDIT.md

## Existing Architecture Findings

- Laravel framework: `^13.17` (PHP 8.4).
- Tenancy: Stancl/Tenancy with single shared database. `Tenant` extends `Stancl\Tenancy\Database\Models\Tenant`, uses `HasDomains`, no `HasDatabase`. Custom columns: `id`, `name`, `email`, `data`.
- Tenant isolation: organization-scoped models (products, inventory, orders, etc.) with tenant scoping; shared DB requires explicit `tenant_id` filters and global scopes.
- RBAC: Spatie permission tables present (`permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`); `is_super_admin` flag on users.
- No billing/subscription tables exist. No Laravel Cashier installed (not in composer.json).
- Organization model is `App\Models\Tenant` (not a separate Organization model). Users have `tenant_id`.

## Required Package Changes

- Add `laravel/cashier` (Stripe) after verifying compatibility with Laravel 13.17.
- Add Stripe SDK dependency (pulled by Cashier).
- Configure Cashier billable model as `App\Models\Tenant` (organization-level, not User).
- Publish and review Cashier migrations; adapt to shared-DB tenancy (ensure tenant scoping and indexes).

## Required Database Changes

- `plans` table: id, name, slug, description, monthly_price, currency, product_limit, trial_days, stripe_product_id, stripe_price_id, is_active, timestamps.
- Cashier tables (`customers`, `subscriptions`, `subscription_items`) with billable = Tenant; verify tenant isolation (billable_id = tenant id).
- `stripe_webhook_events` table: id, stripe_event_id (unique), event_type, processing_status, payload, processed_at, error_message, timestamps.
- Optional: add `trial_used_at`/`has_had_trial` tracking on tenants to prevent repeated trial abuse (or derive from subscription history).

## Proposed Subscription Architecture

- Billable entity: `App\Models\Tenant` (organization). Add `Billable` trait to Tenant.
- `Plan` model managed by Platform Super Admin.
- `SubscriptionLimitService` for product limit enforcement (counts non-deleted products per tenant).
- Centralized subscription access policy (middleware/policy) based on status + grace period.
- Webhook controller verifying Stripe signatures, idempotent processing via `stripe_webhook_events`.
- Trial eligibility check on backend before checkout; persist trial usage.

## Stripe Configuration Requirements

- Env: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`.
- Stripe Products/Prices created per plan; IDs stored in `plans` (not hardcoded).
- Webhook endpoint registered in Stripe dashboard; events listed in docs/BILLING.md.
- Test mode for development.

## Potential Conflicts

- Cashier's default migrations assume billable model has standard columns; Tenant uses JSON `data` column and Stancl base. Need ensure `stripe_id`, `pm_type`, `pm_last_four`, `trial_ends_at` columns added to tenants table or use Cashier customer table (preferred to avoid altering Tenant).
- Shared DB: Cashier tables must not leak across tenants; since billable is Tenant, scope by `billable_id` (tenant id). All queries must filter.
- Existing `tenants` table managed by Stancl; adding columns may conflict with `getCustomColumns`. Prefer separate `customers` table (Cashier default) to store Stripe customer per tenant.
- Product limit enforcement must integrate with existing product creation flows and bulk imports; race conditions require DB transactions/locking.
- Super admin vs tenant admin permissions need new permissions added to existing RBAC.

## Recommended Implementation Phases

1. Audit complete (this document) + review.
2. Install and configure Cashier; publish migrations; review schema.
3. Create `plans` table + Plan model + platform CRUD.
4. Implement Stripe checkout + 14-day trial with eligibility guard.
5. Implement webhook sync + idempotency.
6. Implement SubscriptionLimitService + enforce on product creation/import.
7. Implement tenant billing UI/API + access policy.
8. Add automated tests (billing, webhooks, limits, isolation).
9. Documentation updates.
