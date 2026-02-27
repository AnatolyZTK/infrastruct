# Docker: Nuxt + PHP + MySQL

## Структура

- **nuxt** — код монтируется через volume (`./nuxt-app` → `/app`), запуск dev-сервера с HMR.
- **php** — PHP-FPM 8.2, код монтируется через volume (`./php-app` → `/var/www/html`).
- **mysql** — MySQL 8.0 с volume для данных.
- **nginx** (опционально) — раздача PHP по порту 8080 (профиль `full` или `dev`).

## Команды

### Nuxt + PHP + MySQL

```bash
docker compose up nuxt php mysql
```

- Nuxt: http://localhost:3000 (код в `./nuxt-app` смонтирован, горячее обновление)
- MySQL: localhost:3306 (user `app`, password `app`, DB `app`)

### PHP + Nginx + MySQL

```bash
docker compose --profile full up php nginx mysql
```

- Сайт PHP: http://localhost:8080  
- Код PHP в `./php-app` примонтирован через volume.

### Только MySQL

```bash
docker compose up -d mysql
```

## Переменные MySQL

В `docker-compose.yml`: `MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`. Подставьте свои или вынесите в `.env`.
