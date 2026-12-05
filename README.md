# Compass ICT with Kamran Sir

PHP 8 + MySQL learning platform (courses, exams, payments, certificates).

## Run with Docker

```bash
cp .env.example .env        # adjust passwords / ports if needed
docker compose up -d --build
```

| Service    | URL                          |
|------------|------------------------------|
| Website    | http://localhost:8090        |
| MySQL      | `localhost:3307` (user `compass` / `compass_secret`) |
| phpMyAdmin | http://localhost:8091 — start with `docker compose --profile tools up -d` |

`sql/database.sql` is imported automatically the **first** time the database volume is created.
To reset the database from scratch: `docker compose down -v && docker compose up -d`.

The code is bind-mounted, so edits show up immediately. `check.php` and `tests/smoke.php` only answer
to localhost; inside Docker, requests come from the bridge network, so they return 403.

Common commands:

```bash
docker compose logs -f app                       # Apache/PHP logs
docker compose exec db mysql -ucompass -pcompass_secret compass_ict
docker compose exec -T db mysql -uroot -proot_secret compass_ict < sql/phaseX_migration.sql
docker compose down                              # stop (data kept)
```

## Run with XAMPP

Copy the folder to `htdocs/compass-ict/`, import `sql/database.sql` in phpMyAdmin, and open
http://localhost/compass-ict/. Put local secrets in `includes/config.local.php` (git-ignored).

## Configuration

Values come from `includes/config.local.php`, then from environment variables (`DB_HOST`, `DB_NAME`,
`DB_USER`, `DB_PASS`, `APP_ENV`, `APP_URL`), then from the defaults in `includes/config.php`.
