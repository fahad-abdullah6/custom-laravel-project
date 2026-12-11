# Self-hosted storefront

## Interactive UI preview

Download [preview/index.html](preview/index.html) using GitHub's **Download raw file** action and open it in a browser, or serve the preview directory with a static web server. The Bengali storefront, admin dashboard and Hero editor share sample products and COD orders through this browser's local storage. The preview uses no credentials and sends no orders to a merchant. To rebuild the standalone file, run `npm ci` and `node preview/build.mjs` from `dashboard/`. Source image credits are included in the preview footer.

Laravel 12 serves the catalog, COD checkout and authenticated store APIs. The React dashboard is exported by Next.js. Serve the project at the domain root with the web document root set to public/.

## Local installation

Use PHP 8.2+ with Laravel's required extensions and a PDO driver, Composer 2 and Node 22+ on the build machine.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan shop:owner owner@example.com
(cd dashboard && npm ci && npm run build)
mkdir -p public/dashboard
cp -R dashboard/out/. public/dashboard/
php artisan serve --port=3000
```

Open /admin, sign in, publish a product, then open the storefront and place a COD order. The order and remaining stock are stored in the database. For MySQL set the DB_CONNECTION and database credentials before migrating. For deployment configure HTTPS, APP_URL, APP_ENV=production and APP_DEBUG=false. Only storage/ and bootstrap/cache/ require application write access. Include the exported dashboard in the deployment package.

Run `php artisan test` after configuring the development application key. The feature tests use an isolated SQLite database.

## Store integrations

Each installation uses its own `.env` and database. Fill in the SSLCommerz, Steadfast, Meta, and TikTok variables listed in `.env.example` for that store. Empty tracking IDs and tokens keep those providers disabled. `SSLCOMMERZ_LIVE=false` uses the SSLCommerz sandbox. Set `APP_URL` to the public HTTPS store URL for payment callbacks and tracking event URLs.

Purchase events are sent when a cash on delivery order is accepted or an online payment is verified. Failed Meta and TikTok Events API requests remain in `tracking_events` for retry. Configure Laravel's scheduler on the server to run `php artisan schedule:run` every minute. The command `php artisan tracking:send` also processes pending events manually.
