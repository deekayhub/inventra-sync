
# BILLING.md

# Subscription & Billing Module

## 1. Overview

Inventra will use a subscription-based SaaS pricing model.

Each tenant organization must have an active subscription or an eligible trial to access the tenant workspace.

The subscription plan determines the maximum number of products that the organization can create.

Payment gateway: Stripe  
Billing interval: Monthly  
Free trial: 14 days  
Initial plans: Starter, Growth, Business

Use Laravel Cashier (Stripe) if compatible with the existing Laravel 13 application and starter-kit architecture.

Do not create a separate Laravel application or duplicate existing authentication, organization, tenancy, or RBAC functionality.

## 2. Initial Subscription Plans

| Plan | Product Limit | Billing Interval |
|---|---:|---|
| Starter | 100 | Monthly |
| Growth | 1,000 | Monthly |
| Business | 5,000 | Monthly |

Prices must be configurable and must not be hardcoded throughout the application.

The final prices will be configured in Stripe and mapped to local plan records.

Every plan supports a 14-day free trial.

The platform administrator must be able to change plan limits, prices, availability, and Stripe Price IDs without changing application code.

## 3. Trial Policy

- Each eligible tenant can receive a 14-day trial.
- The trial starts when the tenant subscribes to a plan.
- Collect a payment method before starting the trial.
- Stripe should automatically attempt the first monthly payment after the trial expires.
- Display the trial start date and trial expiration date.
- Notify the tenant before the trial expires.
- A tenant should not receive repeated free trials simply by cancelling and subscribing again.
- Trial eligibility must be checked on the backend.

The trial duration must be configurable, with 14 days as the initial default.

## 4. Subscription Ownership

Subscriptions belong to the tenant organization, not individual tenant users.

The organization owner or an authorized billing administrator can manage the subscription.

Other tenant users should not be allowed to change plans or payment methods unless their permissions explicitly allow it.

Use the existing organization and tenancy implementation.

Before implementing Cashier, inspect the existing organization model and determine the correct billable model.

Do not assume that the authenticated user is the subscription owner.

## 5. Plan Management

Platform Super Admin capabilities:

- Create and update plans.
- Set monthly prices.
- Configure product limits.
- Configure trial duration.
- Activate or deactivate plans.
- Configure Stripe Product and Price IDs.
- View tenant subscriptions.
- View subscription status and payment history.
- Manually manage subscription access when authorized.

Do not delete plans that are already referenced by subscriptions. Deactivate them instead.

## 6. Tenant Billing Features

Tenant billing page:

- Current plan.
- Current subscription status.
- Product usage.
- Product limit.
- Trial remaining days.
- Next billing date.
- Monthly subscription amount.
- Payment method management.
- Upgrade and downgrade options.
- Cancel subscription.
- Invoice and payment history.

Example usage:

Products used: 75 / 100

Display a usage indicator and show an upgrade option when the tenant approaches its product limit.

## 7. Product Limit Enforcement

Product limits must be enforced on the backend.

Create a reusable service, for example:

SubscriptionLimitService

Responsibilities:

- Retrieve the organization's current subscription.
- Retrieve its active plan.
- Calculate product usage.
- Check whether additional products can be created.
- Return the allowed product limit.
- Provide a clear limit-exceeded response.

Enforce limits in:

- Product creation.
- Product duplication.
- Bulk product imports.
- Product creation through APIs.
- Any other workflow that creates products.

Use a transaction and appropriate locking around product creation and limit checks to reduce race conditions from concurrent requests.

Use one consistent product-counting rule across the application.

Initial counting rule:
- Count non-deleted products owned by the tenant.
- Exclude soft-deleted products.
- Product variants do not count separately.
- Do not delete existing products when the subscription changes to a lower limit.

If an organization exceeds its new plan limit after downgrading, block additional product creation until it is within the limit.

## 8. Stripe Integration

Use Stripe for recurring monthly payments.

Use Laravel Cashier if compatible with the existing project.

Required capabilities:

- Create or retrieve Stripe customer.
- Start subscription checkout.
- Support a 14-day trial.
- Manage subscription upgrades and downgrades.
- Cancel subscription.
- Resume subscription where supported.
- Manage payment methods.
- Retrieve invoices.
- Synchronize subscription status using webhooks.

Never expose Stripe secret keys in frontend code.

Store secret keys and webhook signing secrets in environment variables.

Example environment configuration:

STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=

Use Stripe Price IDs from local plan configuration.

Do not hardcode Stripe Price IDs in controllers or frontend components.

## 9. Stripe Webhooks

Process relevant Stripe events, including:

- customer.subscription.created
- customer.subscription.updated
- customer.subscription.deleted
- customer.subscription.trial_will_end
- invoice.paid
- invoice.payment_failed
- checkout.session.completed

Webhook requirements:

- Verify Stripe webhook signatures.
- Process events idempotently.
- Store event IDs to prevent duplicate processing.
- Queue webhook processing where appropriate.
- Log failures.
- Support retry handling.
- Never trust frontend checkout success as proof of payment.

Stripe is the payment provider, but the local application database must maintain a reliable synchronized subscription state.

## 10. Subscription Status and Access

Handle these subscription states:

- trialing
- active
- past_due
- incomplete
- unpaid
- canceled
- expired

Define access rules centrally rather than checking subscription status independently in controllers.

Suggested initial policy:

| Status | Workspace Access |
|---|---|
| Trialing | Allowed |
| Active | Allowed |
| Past Due | Allowed during configured grace period |
| Incomplete | Restricted until payment setup completes |
| Unpaid | Restricted |
| Canceled | Allowed until paid-through date, if applicable |
| Expired | Restricted |

The exact grace period and cancellation policy must be configurable.

Do not permanently delete tenant data because of a failed payment or expired subscription.

Provide a billing page where tenants can resolve payment issues.

## 11. Database Design

Inspect existing tables and Cashier migrations before creating new migrations.

Suggested logical entities:

### plans

- id
- name
- slug
- description
- monthly_price
- currency
- product_limit
- trial_days
- stripe_product_id
- stripe_price_id
- is_active
- timestamps

### organization subscription relationship

Use the existing organization model as the billable entity where appropriate.

Store or synchronize:

- organization reference
- Stripe customer reference
- Stripe subscription reference
- selected plan reference
- subscription status
- trial start and end dates
- current billing period start and end
- cancellation date
- timestamps

Use Laravel Cashier's subscription tables where appropriate.

Inspect its schema and adapt it carefully for the shared-database tenancy architecture. Do not duplicate Cashier's subscription storage without a clear requirement.

### stripe_webhook_events

- id
- stripe_event_id
- event_type
- processing_status
- payload
- processed_at
- error_message
- timestamps

Ensure Stripe event IDs are unique.

All tenant-owned billing data must be associated with the correct organization. Verify tenant isolation explicitly.

## 12. API Endpoints

Suggested tenant endpoints:

GET /api/billing/plans

GET /api/billing/subscription

GET /api/billing/usage

POST /api/billing/checkout

POST /api/billing/change-plan

POST /api/billing/cancel

POST /api/billing/resume

GET /api/billing/invoices

POST /api/billing/portal

Platform endpoints:

GET /api/platform/plans

POST /api/platform/plans

PUT /api/platform/plans/{id}

PATCH /api/platform/plans/{id}/status

GET /api/platform/subscriptions

These are proposed routes. Follow the existing API conventions and authorization structure.

## 13. Security

- Verify Stripe webhook signatures.
- Never accept plan prices from the frontend as authoritative.
- Resolve prices using trusted local plan records and Stripe Price IDs.
- Validate organization ownership for every billing action.
- Restrict billing management to authorized organization members.
- Protect Stripe credentials.
- Ensure one tenant cannot access another tenant's invoices or subscription.
- Log important billing actions.
- Make webhook processing idempotent.

## 14. Testing

Required tests:

- Plan listing.
- Plan activation and deactivation.
- Subscription creation.
- 14-day trial creation.
- Trial expiration.
- Trial eligibility and prevention of repeated trials.
- Stripe webhook signature verification.
- Duplicate webhook event handling.
- Successful payment.
- Failed payment.
- Subscription cancellation.
- Subscription upgrade and downgrade.
- Product limit enforcement.
- Bulk import limit enforcement.
- Concurrent product creation near the limit.
- Tenant billing isolation.
- Billing role authorization.
- Expired subscription access restrictions.

Use Stripe test mode for integration testing.

## 15. Implementation Rules

1. Audit the existing organization, tenancy, RBAC, and database architecture.
2. Check whether Laravel Cashier is already installed.
3. Confirm the correct billable model.
4. Inspect Cashier's migrations before modifying the database.
5. Implement the plan catalog.
6. Implement tenant subscription checkout.
7. Implement the 14-day trial.
8. Implement Stripe webhooks.
9. Implement product limit enforcement.
10. Implement tenant billing screens.
11. Implement platform plan management.
12. Add automated tests for billing and tenant isolation.

Do not start implementation before completing the existing project audit.

Do not duplicate existing organization, authentication, tenancy, or permission features.
