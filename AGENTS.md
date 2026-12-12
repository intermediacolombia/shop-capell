# Repository Guidelines

## Project Structure

- `index.php` routes storefront requests to `template/`. Apache rewrite rules live in `.htaccess`, and shared storefront layout files live in `template/inc/`.
- `actions/` contains AJAX and form handlers for the cart, checkout, and Mercado Pago. Shared configuration and cart calculations live in `inc/`.
- `admin/` contains back-office pages and assets. Load `admin/login/session.php` at the start of protected admin pages.
- Storefront assets live in `template/assets/` and `public/`. Email templates live in `mailer/`, WhatsApp notifications in `ws_api/`, and scheduled jobs in `cron/`.

## Local Development

- Run `composer install` to install PHP dependencies from `composer.lock`, including the Mercado Pago SDK and PHPMailer.
- Use PHP 8 and MySQL 8. Create a disposable local database and import `txcfsrrf_shop.sql`. From PowerShell, open the MySQL client and run `SOURCE txcfsrrf_shop.sql` after selecting the database.
- Configure local database access and the base URL in `inc/config.php`. Serve the repository with Apache and enable `mod_rewrite` to exercise storefront URLs. Bootstrap and jQuery assets require no build step.

## Coding Style

Use four spaces for PHP indentation and follow the surrounding code. Use lowercase underscore-separated filenames for new action handlers, such as `cart_update.php`. Reuse existing PDO access and cart helpers, and bind user-supplied values in SQL queries. Keep local credentials and integration tokens out of commits.

## Testing

Run `php -l actions/checkout_process.php` or the equivalent command for each changed PHP file. The repository has no configured automated test suite or coverage threshold. Smoke-test the affected flow through its normal storefront or admin entry point. For checkout changes, verify cart totals, shipping, coupons, and payment handling with test credentials.

## Commits & Pull Requests

Git history uses short, plain-language subjects, mostly in Spanish. Name the affected behavior in the subject. In pull requests, describe the change and verification performed, link the relevant issue when available, and include screenshots for visible storefront or admin changes. Call out any database or configuration changes.
