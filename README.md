<<<<<<< HEAD
# Precy's Beauty Salon

A Laravel 13 appointment management app for salon admins, staff, and customers. The interface uses Blade, Bootstrap 5, and a responsive salon-inspired theme.

## Local setup

1. Install PHP dependencies with `composer install`.
2. Copy `.env.example` to `.env` and set your database credentials. The example is configured for MySQL; create the `precy_beauty_salon` database before migrating.
3. Generate an application key with `php artisan key:generate`.
4. Install frontend dependencies with `npm install`.
5. Apply migrations and load sample accounts/services with `php artisan migrate --seed`.
6. Build assets with `npm run build`, then run `php artisan serve`.

The local `.env` can also use SQLite for a quick demo. Migrations work with both SQLite and MySQL.

## Demo sign-in

All seeded demo accounts use `password`.

| Role | Email |
| --- | --- |
| Admin | `admin@precyssalon.com` |
| Staff | `staff@precyssalon.com` |
| Customer | `customer@example.com` |

Customers can also create their own account from the sign-in page. Admins can add staff accounts and salon services, assign dated staff shifts, and remove shifts from their dashboard. Staff can view their upcoming assigned shifts from **My schedule**.

## Tests

Run the test suite with `php artisan test`. The workflow tests cover role-based access, appointment booking and time conflicts, staff schedule assignments and visibility, and automatic sales recording for completed services.
=======
# Salon_laravel
salon booking management system
>>>>>>> fb28fadd0a0e1a9b8b91d948850b8f3fb2f5f818
# Precy's Beauty Salon

A Laravel 13 appointment management app for salon admins, staff, and customers. The interface uses Blade, Bootstrap 5, and a responsive salon-inspired theme.

## Local Setup

1. Install PHP dependencies with `composer install`.
2. Copy `.env.example` to `.env` and set your database credentials.
3. Generate an application key with `php artisan key:generate`.
4. Install frontend dependencies with `npm install`.
5. Apply migrations and load sample accounts/services with `php artisan migrate --seed`.
6. Build assets with `npm run build`, then run `php artisan serve`.

## Demo Sign-In

All seeded demo accounts use `password`.

| Role | Email |
|---|---|
| Admin | `admin@precyssalon.com` |
| Staff | `staff@precyssalon.com` |
| Customer | `customer@example.com` |

Customers can also create their own account from the sign-in page.

## Tests

Run the test suite with `php artisan test`.