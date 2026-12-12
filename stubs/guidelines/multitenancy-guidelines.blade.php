## Laravel Multitenancy (Spatie)

This project uses Spatie Laravel Multitenancy v4 with a single database configuration. Documentation: https://spatie.be/docs/laravel-multitenancy/v4/introduction

## Core Configuration

- **Single Database Setup**: All tenants share the same database, differentiated by `tenant_id` columns
- **Domain/Subdomain Tenant Resolution**: Uses `DomainOrSubdomainTenantFinder` to determine current tenant
- **Cache Prefixing**: If `PrefixCacheTask` is enabled, verify that the configured cache store honors the prefix by testing the same key under two tenants.

## Tenant-Aware Models

### BelongsToTenant Trait
`BelongsToTenant` is an application convention, not a scope supplied by Spatie. Check the implementation before relying on it for directly tenant-owned models.

- **Tenant scoping**: Filter ordinary queries to the current tenant. Fail closed when context is missing rather than returning every tenant's data.
- **Ownership**: Assign missing ownership on create from the active tenant, reject conflicting owners and prevent ordinary updates from moving records between tenants.

<code-snippet name="Model with Tenant Awareness" lang="php">
<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class YourModel extends Model
{
    use BelongsToTenant;
}
</code-snippet>

### Typical Application-Defined Scopes
- **`withoutTenantScope()`**: Remove tenant filtering for admin operations or cross-tenant queries
- **`forTenant(Tenant $tenant)`**: Query specific tenant's data

<code-snippet name="Using Tenant Scopes" lang="php">
// Get all records across tenants (admin operation)
$allUsers = User::withoutTenantScope()->get();

// Query specific tenant's data
$tenantUsers = User::forTenant($specificTenant)->get();
</code-snippet>

## Database Schema
- **Add `tenant_id` column**: All tenant-aware tables must include a `tenant_id` foreign key
- **Foreign key constraints**: Link to the landlord `tenants` table

## Current Tenant Access
- **Access current tenant**: Use `Tenant::current()` to get the active tenant
- **Tenant relationship**: Access via `$model->tenant()` relationship method
