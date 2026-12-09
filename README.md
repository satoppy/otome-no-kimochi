# 乙女のキモチ (Otome no Kimochi)

Otome no Kimochi is a Japanese-language magazine about dating and relationships for women. Readers can browse and search articles, jump to sections using a table of contents, and find related stories. The editorial dashboard supports writing articles, uploading images, scheduling publication, and managing administrator and writer accounts.

[Visit Otome no Kimochi](https://otome.satoppy.com/)

## Requirements

The site uses Laravel 13, Blade, and Eloquent. CSS and JavaScript are served directly from `public/`.

- PHP 8.3 or later in the 8.x series, with Argon2id support and the `pdo_mysql` extension
- Composer 2.2 or later in the 2.x series
- MySQL or MariaDB

## Local setup

1. From the repository root, copy `.env.example` to `.env`.
2. Create an empty local database. In `.env`, set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Adjust `DB_HOST` and `DB_PORT` if needed. Set `SITE_DOMAIN` to `http://127.0.0.1:8000` so canonical and social sharing URLs point to your local site.
3. Install the dependencies, generate the application key, and create the database tables.

   ```sh
   composer install
   php artisan key:generate
   php artisan migrate
   ```

4. To use the editorial dashboard, create the first administrator while the users table is empty. Replace `localadmin` with your preferred login ID. The command prompts for a display name and password.

   ```sh
   php artisan site:admin localadmin
   ```

5. Start the development server with `php artisan serve`. Open [the local site](http://127.0.0.1:8000/) or [the admin login](http://127.0.0.1:8000/admin/login/).

## Tests

The feature tests use an in-memory SQLite database and require the `pdo_sqlite` extension.

```sh
php artisan test
```
