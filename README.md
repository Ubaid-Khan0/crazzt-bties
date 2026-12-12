# Crazzy Bites Shop Manager

Standalone Laravel application for managing the physical Crazzy Bites shop.

## Access model

- A fresh database opens a one-time Super Owner setup form at `/`.
- The first Super Owner is created under a database lock; setup then closes.
- The Super Owner can create, enable, and disable Owner accounts.
- Owners and the Super Owner have separate server-authorized dashboards.
- Authentication uses hashed passwords, secure session regeneration, CSRF protection, and login throttling.
- Brute-force controls limit repeated attempts per IP and per email/IP pair, while security headers block framing, MIME sniffing, and unauthorized browser capabilities.
- Production deployments must use HTTPS and set `SESSION_SECURE_COOKIE=true`.

This model supersedes the original single-owner assumption following the request for separate Super Owner and Owner dashboards.

## Operational workflow

1. Configure menu products, categories, and prices under **Products**. Menu products are not inventory.
2. Record purchases, corrections, damage, and waste for Bottles, Shawarma Bread, and Burger Buns under **Inventory**.
3. Create dine-in, takeaway, or delivery orders under **New order**.
4. Saving an order calculates prices on the server and transactionally deducts Burger Buns, Shawarma Bread, and the exact Cold Drink bottle variant where applicable.
5. The saved order opens an 80mm browser-printable receipt. Reprinting has no stock side effects.
6. Cancelling an order marks paid orders as refunded and restores order-linked supply deductions exactly once.

Shop address and contact details remain configurable inputs and have not been invented.

## Production deployment

The Docker/Caddy/PostgreSQL production procedure is documented in [DEPLOYMENT.md](DEPLOYMENT.md). Netlify cannot run this Laravel/PHP application directly.

The photographed menu catalog is loaded idempotently with `php artisan db:seed --class=MenuProductSeeder`. Rerunning it will not overwrite prices or names subsequently edited by an owner.

## Local development

```bash
php artisan migrate
npm run build
php artisan serve
```

Open the displayed URL and create the first Super Owner. Never commit `.env`.

## Verification

```bash
vendor/bin/pint --test
php artisan test
npm run build
```

## Framework information

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
