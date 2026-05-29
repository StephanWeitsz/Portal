# RBAC Strategy

## Permission Naming

Permissions use `module.action` names. Keep modules plural or domain-specific and actions as lowercase verbs:

- `posts.create`
- `posts.update`
- `payments.import`
- `vehicles.approve`
- `queries.close`

The active module map lives in `config/rbac.php`.

## Roles

- `super-admin`: full access through `Gate::before` and all permissions in seed data.
- `managing-agent`: operational estate management access across all modules.
- `hoa-admin`: high-trust HOA administration and approvals.
- `committee-member`: committee workflow access, narrowed further by committee portfolio when routes need portfolio scoping.
- `resident`: self-service resident access.

## Middleware

Route examples:

```php
Route::middleware(['auth', 'permission:vehicles.approve'])->post('/vehicles/{vehicle}/approve', ApproveVehicleController::class);
Route::middleware(['auth', 'role:hoa-admin|managing-agent'])->get('/admin', AdminDashboardController::class);
Route::middleware(['auth', 'role_or_permission:hoa-admin|committee.assign'])->post('/committee/portfolio', AssignPortfolioController::class);
Route::middleware(['auth', 'committee.portfolio:finance'])->get('/committee/finance', FinancePortfolioController::class);
```

Laravel middleware aliases are registered in `bootstrap/app.php`.

## Policies

Package policies extend `App\\Policies\\ModulePolicy`. The base policy maps Laravel abilities to matching permissions:

- `viewAny` and `view` -> `module.view`
- `create` -> `module.create`
- `update` -> `module.update`
- `delete` -> `module.delete`
- extra workflow abilities -> `module.approve`, `module.import`, `module.export`, `module.assign`

When a policy needs ownership or portfolio scoping, override the specific method in the package policy and call the matching parent ability first.

## Gates

`App\\Providers\\AppServiceProvider` registers:

- a `Gate::before` bypass for `super-admin`
- one Gate per configured permission, allowing `Gate::allows('posts.create')`, Blade `@can('posts.create')`, and `$user->can('posts.create')`

Spatie also registers permissions with Laravel's Gate once the package is installed, so this explicit registration keeps the app aligned with the central `config/rbac.php` map.

## Committee Portfolios

Committee portfolio assignments are stored in `committee_member_profiles`:

- `user_id`: committee member
- `portfolio`: one of `config('rbac.committee_portfolios')`
- `assigned_by`: admin user who assigned the portfolio
- `assigned_at`: assignment timestamp
- `notes`: optional context

Use `Packages\\Committee\\Actions\\AssignCommitteePortfolio` from controllers/services. Admins should authorize `committee.assign` before calling it.

## Install Notes

Install and publish Spatie before migrating/seeding:

```bash
composer update spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\\Permission\\PermissionServiceProvider"
php artisan migrate
php artisan db:seed --class=RbacSeeder
```
