# Multitenancy (Path-Based)

Uses `spatie/laravel-multitenancy` with **path-based** tenancy (URL prefix `/{tenant}/`, not subdomains). Single shared database; isolation via `tenant_id` foreign keys + query scoping. `Tenant`, `{tenant}`, `tenant_id` and the helper names below are examples. Use the consuming application's model, route parameters, columns and helpers.

## Core Concepts

- **`Tenant::current()`** is the single source of truth for active tenant context. NEVER use the user's stored tenant preference (e.g. `$user->last_tenant_id`) for tenant resolution.
- The user's stored tenant preference is for **post-login redirect only** (sends user to `/{last-tenant-slug}/dashboard`).

## Routes

- Public routes: no prefix.
- `/dashboard`: named `dashboard.redirect`, resolves the user's default tenant and redirects to `/{slug}/dashboard`.
- Tenant-scoped routes live under `Route::middleware(['auth','verified','tenant'])->prefix('{tenant}')->group(...)`.

## `tenant` Middleware (`SetTenantFromPath`)

The kit does not install this middleware. Check the application's registration in `bootstrap/app.php` and its route groups. A typical `SetTenantFromPath` middleware:
1. Resolves `{tenant}` by slug
2. Validates the authenticated user is a tenant member (403 if not)
3. Runs the remaining request inside `$tenant->execute(...)` so the previous context is restored even on exceptions
4. Inside that scope, updates the user's stored tenant preference if they switched tenants
5. Calls `forgetParameter('tenant')` only for route groups whose controllers omit the tenant parameter

## `BelongsToTenant` Trait

`App\Models\Concerns\BelongsToTenant` is an application convention, not a scope installed by Spatie. Check the implementation before relying on it. For models owned directly by a tenant, design for these guarantees:
- Scope ordinary queries to `Tenant::current()` and fail closed if context is missing. Missing context must not mean access to every tenant.
- Assign missing ownership on create from the active tenant, reject conflicting owners and prevent ordinary updates from moving records between tenants.

Typical application-defined helpers:

- `scopeWithoutTenantScope()` — cross-tenant queries
- `scopeForTenant(Tenant $tenant)` — query a specific tenant
- `tenant()` BelongsTo relationship

Do **not** apply to models reached through already-scoped parents (e.g. line items go through an already-scoped order).

## Controllers, Policies, Actions

- **Controllers** inside the `{tenant}` group: use `Tenant::current()` for tenant logic. With `BelongsToTenant`, explicit `where('tenant_id', ...)` is only needed for special cases.
- **Policies:** use null-safe `Tenant::current()?->id` for ownership checks — decouples authz from the user's stored tenant preference.
- **Actions:** require an active tenant for ordinary work. At public, webhook or maintenance entry points, first verify authority over the specific owner, then run the operation inside `$owner->execute(...)`. Never let an unrelated ambient tenant override that owner. Limit explicit cross-tenant queries to the authorized lookup or scan.

## Queued Jobs

Check `queues_are_tenant_aware_by_default` in `config/multitenancy.php`, the `TenantAware` / `NotTenantAware` interfaces and the `tenant_aware_jobs` / `not_tenant_aware_jobs` lists. Spatie's default queue action restores the captured tenant before `handle()` and rejects tenant-aware jobs with no tenant ID.

**Public routes and maintenance:** dispatch tenant-aware work inside the authorized owner's scope. Use a statement body for `Job::dispatch(...)` inside `execute()`. An arrow function implicitly returns the pending dispatch, so the job may be queued after the previous tenant is restored. Follow the application's transaction and queue delivery rules.

## Cache Isolation

If `PrefixCacheTask` is enabled in `switch_tenant_tasks`, verify that the cache store in use honors the configured prefix. Test the same key under two tenants rather than assuming all stores are isolated.

## Frontend

Get current tenant slug from Inertia shared props (e.g. `page.props.auth?.currentTenant?.slug`). Pass to Wayfinder route helpers. Tenant switching: `router.visit('/{slug}/dashboard')` — no POST endpoint.

## Auth Redirects

Login, registration, and invitation acceptance redirect to `route('dashboard.redirect')` (the `/dashboard` endpoint), which resolves the user's default tenant and redirects to `/{slug}/dashboard`.

## Testing

- Add a `tenantUrl(Tenant $tenant, string $path)` helper in `tests/Pest.php` for tenant-scoped test URLs.
- Set the test's default tenant with `$tenant->makeCurrent()` before tenant-dependent work. For fixtures belonging to another tenant, use its `execute()` callback; the default is restored on return.
- Call `Tenant::forgetCurrent()` in `afterEach` to prevent tenant state leaking between tests.
- Assert the application's cross-tenant denial contract: binding may hide the record (404) or a policy may deny access (403). Verify no mutation occurred.
- Test missing context, conflicting ownership, restoration after both success and exceptions, and dispatch under the intended tenant.

<code-snippet name="Job test tenant setup" lang="php">
beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->defaultTenant->makeCurrent();
});

afterEach(function () {
    Tenant::forgetCurrent();
});
</code-snippet>
