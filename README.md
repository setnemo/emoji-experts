# Emoji Experts

Telegram-бот для гри у вгадування емодзі на PHP 7.4 з використанням `longman/telegram-bot`, MySQL та Redis.

## Вимоги

- Docker і Docker Compose (або локальний PHP `>= 7.4` з розширеннями `pdo_mysql`, `json`, `redis` та Composer)
- MySQL (з підтримкою кодування `utf8mb4`)
- Redis (у `app/Core/RedisStorage.php` використовується хост `redis`)
- Зовнішня Docker-мережа `telegram-bots-network` (якщо використовується `docker-compose.yml`)

---

## Перший запуск

### 1. Створіть зовнішню мережу Docker (якщо ще не створена)

```bash
docker network create telegram-bots-network
```

Переконайтесь, що в мережі `telegram-bots-network` доступні контейнери MySQL та Redis (хост `redis`).

### 2. Налаштуйте `.env`

Скопіюйте `.env.dist` у `.env` та заповніть параметри:

```bash
cp .env.dist .env
```

Змінні середовища:

| Змінна | Призначення |
| --- | --- |
| `TG_TOKEN` | Токен бота від `@BotFather` |
| `TG_BOT_NAME` | Username бота (без `@`) |
| `DB_HOST` | Хост MySQL |
| `DB_PORT` | Порт MySQL (наприклад, `3306`) |
| `DB_NAME` | Назва бази даних |
| `DB_USERNAME` | Користувач БД |
| `DB_PASSWORD` | Пароль користувача БД |
| `EX_TOKEN` | Додатковий токен (з `.env.dist`) |
| `ADMIN` | Числовий Telegram ID адміністратора (для `enableAdmin`) |
| `HOOK_OFF` | Опційно: `1`, щоб вимкнути автоматичну реєстрацію/видалення webhook у `TelegramWrapper` |

### 3. Виставте права `775` на директорію `logs` та лог-файли

PHP-FPM у контейнері працює від користувача `www-data` (`docker/php/php-fpm.conf`), а `App::run()` пише логи у `logs/app.log` та `logs/debug.log`. Перед запуском створіть лог-файли та надайте права `775`:

```bash
mkdir -p logs/app logs/supervisor
touch logs/app.log logs/debug.log
chmod -R 775 logs
```

Або через `Makefile`:

```bash
make permissions
```

> За потреби на хості або в контейнері також призначте власника/групу, з якою працює `www-data` (наприклад, `chown -R www-data:www-data logs`).

### 4. Зберіть і запустіть контейнери

```bash
make build
```

Під час збірки `docker/php/Dockerfile` автоматично виконує `composer install`. Якщо код змонтовано через volume і `vendor/` відсутній на хості, встановіть залежності в контейнері:

```bash
make install
```

### 5. Накатіть міграції та засійте емодзі

```bash
make migrate-seed
```

Ця команда створить усі необхідні таблиці БД та завантажить довідник емодзі з `emoji.json` у таблицю `emoji_fix`.

### 6. Налаштуйте Telegram Webhook

Вебхук працює через HTTPS-точку входу `index.php` (Nginx у `docker-compose.yml` слухає порт `7999:80`, перед ним має стояти HTTPS reverse proxy).

Є два способи реєстрації webhook:

1. **Автоматично через код (`app/Core/TelegramWrapper.php`)**:
   - Під час першого HTTP-запиту на `index.php` (якщо не задано `HOOK_OFF` і в Redis немає ключа `<TG_BOT_NAME>_new_registered`) викликається `setWebhook(...)`.
   - У `TelegramWrapper::register()` зараз прописано URL `https://emoji.webhook.pp.ua` — якщо розгортаєте бота на іншому домені, оновіть `$hook_url` у `app/Core/TelegramWrapper.php`.
   - Якщо URL змінювався після першого запуску, видаліть ключ `<TG_BOT_NAME>_new_registered` у Redis, щоб реєстрація виконалася повторно.

2. **Вручну через Telegram Bot API (рекомендовано разом з `HOOK_OFF=1` у `.env`)**:

```bash
make hook-set HOOK_URL=https://your-domain.example.com
make hook-info
```

Для видалення webhook:

```bash
make hook-delete
```

---

## Міграції бази даних

Система міграцій складається з CLI-раннера `migrate.php`, класу `EmojiExperts\Database\Migrator` (`app/Database/Migrator.php`) та файлів у `database/`:

- `database/migrations/001_create_telegram_bot_tables.php` — створює таблиці `longman/telegram-bot` із `vendor/longman/telegram-bot/structure.sql` (`user`, `chat`, `conversation`, `message` тощо).
- `database/migrations/002_create_emoji_fix_table.sql` — створює таблицю `emoji_fix` у `utf8mb4` для зберігання емодзі, їхніх кодів, назв і категорій.
- `database/migrations/003_create_games_table.sql` — створює таблицю `games` (із зовнішнім ключем `user_id -> user.id` та індексами під лідерборд і пошук активної гри).
- `database/migrations/004_add_lang_to_emoji_fix_table.sql` — додає поле `lang` в `emoji_fix` і оновлює індекси (`codes + lang`, `lang + category + subcategory`) для розділення `en` та `uk`.
- `database/migrations/005_add_lang_to_games_table.sql` — додає поле `lang` у `games` та індекс `(lang, user_id, score)`.
- `database/migrations/006_create_user_settings_table.sql` — створює таблицю `user_settings` для збереження обраної мови користувача (`en` або `uk`).
- `database/migrations/down/*.sql` — SQL-скрипти для відкату `.sql`-міграцій.
- `database/seeders/EmojiSeeder.php` — ідемпотентний сідер для наповнення/оновлення `emoji_fix` одразу для обох мов (`emoji.json` як `en` та `emoji_uk.json` як `uk`).

Історія виконаних міграцій зберігається у таблиці `migrations` (створюється автоматично при першому запуску).

### Основні команди міграцій

У Docker-контейнері (через `Makefile`):

```bash
make migrate           # Застосувати всі очікуючі міграції
make migrate-seed      # Застосувати міграції та засіяти emoji_fix
make migrate-status    # Показати статус міграцій (applied / pending)
make migrate-rollback  # Відкотити останній батч міграцій
make seed              # Засіяти або оновити emoji_fix для обох мов (en + uk)
make seed-en           # Засіяти лише англійську (emoji.json)
make seed-uk           # Засіяти лише українську (emoji_uk.json)
```

Напряму через PHP CLI (у контейнері або локально):

```bash
php migrate.php up
php migrate.php up --seed
php migrate.php status
php migrate.php seed
php migrate.php seed --lang=en
php migrate.php seed --lang=uk
php migrate.php rollback
php migrate.php rollback --steps=2
php migrate.php rollback --all
```

> Якщо запускаєте `make`-команди локально без Docker, перевизначте `EXEC`:
> `make migrate-seed EXEC=""`

---

## Популярні команди `Makefile`

Переглянути повний список команд:

```bash
make help
```

| Команда | Опис |
| --- | --- |
| `make build` | Зібрати образи та запустити контейнери у фоні |
| `make up` | Запустити контейнери |
| `make down` | Зупинити та видалити контейнери |
| `make restart` | Перезапустити контейнери |
| `make ps` | Статус контейнерів |
| `make logs` | Перегляд логів Docker-контейнерів у реальному часі |
| `make shell` | Відкрити shell (`sh`) у PHP-контейнері |
| `make install` | Встановити Composer-залежності в контейнері |
| `make permissions` | Створити лог-файли та виставити права `775` на `logs` |
| `make migrate` | Запустити очікуючі міграції |
| `make migrate-seed` | Запустити міграції та засіяти `emoji_fix` |
| `make migrate-status` | Перевірити статус міграцій |
| `make migrate-rollback` | Відкотити останній батч міграцій |
| `make seed` | Запустити сідер емодзі для обох мов (`en` + `uk`) |
| `make seed-en` | Запустити сідер англійських назв емодзі з `emoji.json` |
| `make seed-uk` | Запустити сідер українських назв емодзі з `emoji_uk.json` |
| `make hook-info` | Перевірити стан Telegram webhook (`getWebhookInfo`) |
| `make hook-set HOOK_URL=...` | Встановити Telegram webhook на вказаний URL |
| `make hook-delete` | Видалити Telegram webhook (`deleteWebhook`) |
| `make app-logs` | Читати `logs/app.log` та `logs/debug.log` |
| `make lint` | Перевірити синтаксис усіх PHP-файлів (`php -l`) |
