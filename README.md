# Rev Auto BD

Online shop for car accessories, care products, lubricants and spare parts in Bangladesh. Live at [rev.marketleadbd.com](https://rev.marketleadbd.com).

- Storefront: Vue 3 single page app on a Laravel 13 JSON API (`/api/v1`).
- Admin: Blade + Tabler panel at `/admin` with role based access for staff and call center agents.
- Cash on delivery checkout with delivery charge by district, coupons, repeat order and IP/device blocking, abandoned checkout capture.
- Courier booking (Steadfast, Pathao, Carrybee) and BD Courier fraud check.
- Facebook Pixel with Conversions API, Google Tag Manager and Analytics, all set from the admin.

## Storefront

| Home | Shop |
| --- | --- |
| ![Home](docs/screenshots/store-home.png) | ![Shop](docs/screenshots/store-shop.png) |

| Product | Home on a phone |
| --- | --- |
| ![Product](docs/screenshots/store-product.png) | ![Home on a phone](docs/screenshots/store-home-mobile.png) |

## Admin

| Dashboard | Orders |
| --- | --- |
| ![Dashboard](docs/screenshots/admin-dashboard.png) | ![Orders](docs/screenshots/admin-orders.png) |

| Products | Edit product |
| --- | --- |
| ![Products](docs/screenshots/admin-products.png) | ![Edit product](docs/screenshots/admin-product-edit.png) |

| Call center | Settings |
| --- | --- |
| ![Call center](docs/screenshots/admin-call-center.png) | ![Settings](docs/screenshots/admin-settings.png) |

| Roles and permissions | Dashboard on a phone |
| --- | --- |
| ![Roles](docs/screenshots/admin-roles.png) | ![Dashboard on a phone](docs/screenshots/admin-dashboard-mobile.png) |

## Running locally

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve --port=8175
```

The seeder needs `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`.

## Stack

PHP 8.3, Laravel 13, Sanctum, MySQL, Vue 3, Pinia, Vite, Tabler.

Developed by [Md. Nur Jamal Miah](https://github.com/nur949) (nurjamalbabu949@gmail.com).
