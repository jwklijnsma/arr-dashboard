# Development

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate   # DB_DATABASE=database/database.sqlite
php artisan serve
```

Checks (the same as CI):

```bash
vendor/bin/pint --test
php artisan test
php tools/lang-check.php
```

The tests fake every HTTP call (`Http::fake`, stray requests fail), so they need no servers.
