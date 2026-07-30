# Vishivka — вышивка на одежде (заявки + воронка)

Демо-сайт на **WordPress** с оригинальной темой и плагином **vishivka-core**: каталог изделий, формы заявок, многошаговый расчёт стоимости, воронка статусов в админке. Бизнес-логика вдохновлена типовым flow сервисов вышивки (заявка → консультация → макет → производство → доставка), **без копирования чужой вёрстки**.

## Требования

- Docker и Docker Compose
- ~2 ГБ для образов и volume

## Визуал

Премиальная тёмная тема (atelier): крупные фото изделий, hero, галерея работ. Изображения лежат в `wp-content/themes/vishivka/assets/images/`.

```bash
./scripts/fetch-stock-images.sh   # Unsplash или локальные placeholder
```

Подробнее: [docs/images.md](docs/images.md).

## Быстрый старт

```bash
cp .env.example .env   # при необходимости
chmod +x scripts/setup.sh
./scripts/setup.sh
```

Первый запуск: **5–15 минут** (скачивание образов).

## URL после установки

| Что | Адрес |
|-----|--------|
| Сайт | http://localhost:8081 |
| Админка | http://localhost:8081/wp-admin |
| Заявки | Vishivka → Заявки (или `/wp-admin/edit.php?post_type=vishivka_lead`) |
| Настройки | Vishivka → Настройки |

Логин по умолчанию: `admin` / `admin123` (из `.env`).

## Сценарий проверки

1. Откройте главную — блок **«Расчёт стоимости»** (3 шага).
2. Заполните wizard → редирект на `/spasibo/`.
3. В админке появилась заявка со статусом «Новая заявка».
4. Откройте изделие (например кепка) → форма с типом вышивки.
5. Смените статус заявки и добавьте заметку менеджера.

Подробнее: [docs/business-logic.md](docs/business-logic.md).

## Структура репозитория

```
wp-content/themes/vishivka/     # оригинальная тема
wp-content/plugins/vishivka-core/  # заявки, формы, CPT
scripts/setup.sh                # Docker + WP + seed
scripts/seed-content.php        # страницы, изделия, FAQ, меню
docker-compose.yml
docs/business-logic.md
docs/inkstitch.md               # ручной путь PNG → Ink/Stitch (опционально)
```

## Переменные `.env`

| Переменная | Описание |
|------------|----------|
| `WP_PORT`, `WP_URL` | Порт и URL сайта (по умолчанию 8081) |
| `VISHIVKA_ADMIN_EMAIL` | Куда слать письма о новых заявках |
| `INSTALL_WOO` | `true` — дополнительно WooCommerce + NextXen |

## Команды

```bash
docker compose up -d
docker compose down
./scripts/setup.sh              # повторный seed (идемпотентно)
docker compose down -v && ./scripts/setup.sh   # полный сброс
```

## Shortcodes

```
[vishivka_quote_wizard]
[vishivka_form type="general"]
[vishivka_form type="product" product="cap"]
```

Допустимые `product`: `robe`, `cap`, `tshirt`, `apron`, `chevron`, `wholesale`, `unknown`.

## Опциональный модуль: онлайн-редактор

При `INSTALL_WOO=true` ставится [NextXen Designer](https://wordpress.org/plugins/nextxen-designer/) и демо-товар с mockup. Это отдельный эксперимент; основной поток — **заявки**, не корзина.

## Ограничения MVP

- Политика ПДн — шаблон, нужен юридический текст перед продакшеном.
- Нет Telegram-бота и ЛК клиента.
- Цены на сайте не показываются — только расчёт менеджером.
