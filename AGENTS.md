# Repository Guidelines

## Project Structure

This repository is an application overlay for Laravel 12, not a complete Laravel installation. `app/Http/Controllers/` contains request handling, `app/Models/` contains Eloquent models, `routes/web.php` defines web routes, `resources/views/` contains Blade templates, and `database/migrations/` contains schema changes. `.env.example` documents configuration keys; never commit a real `.env`. The Laravel scaffold, Composer manifests, `artisan`, dependencies, and automated tests are supplied by the host application and are not present here.

## Build, Test, and Development

There are no repository-local build or test commands. In a Laravel 12 host application with this overlay installed, use:

- `composer install` to install framework dependencies (in the complete host project).
- `php artisan migrate` to apply migrations against a configured database; back up data before production changes.
- `php artisan route:list` to inspect registered routes.
- `php artisan config:cache` to rebuild production configuration after environment changes.

The README describes staging and deployment setup. Validate changes in a staging installation; this overlay has not been tested in a PHP environment.

## Coding Style and Naming

Follow Laravel conventions: PSR-12 PHP style, four-space indentation, `StudlyCase` classes, `camelCase` methods and variables, and descriptive snake_case migration filenames with timestamps. Keep controllers in `App\Http\Controllers`, models in `App\Models`, routes named, and Blade templates in `resources/views`. Match nearby code and favor Laravel validation, authorization checks, and database transactions for state changes. No formatter or linter configuration is included.

## Testing Guidelines

No test framework or test directory is included. When working in the full host application, add feature tests for routes, role permissions, validation, and activity archiving, and run them with `php artisan test`. Do not treat a successful syntax check as coverage of database or authorization behavior.

## Commits and Pull Requests

Git history is not available in this checkout, so no existing commit convention can be verified. Use short imperative commit subjects (for example, `Add activity history filter`). Pull requests should explain the user-visible change, list migrations or configuration impact, link related issues, and include screenshots for Blade/UI changes. Call out staging verification and any deployment steps.

## Security and Configuration

Keep credentials and `APP_KEY` out of source control. Preserve the README's least-privilege guidance: use a migration database account only for schema changes, keep `APP_DEBUG=false` in production, and grant the web server write access only to Laravel's runtime directories in the host project.
