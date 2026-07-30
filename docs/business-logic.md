# Бизнес-логика Vishivka (референс без копирования вёрстки)

Сайт построен по **процессной модели** сервисов вышивки на текстиле: клиент оставляет заявку, менеджер считает стоимость и ведёт заказ по воронке. Онлайн-оплаты и фиксированных цен в каталоге нет.

## Воронка заявки

| Статус | Смысл |
|--------|--------|
| `new` | Новая заявка с сайта |
| `consultation` | Менеджер уточняет детали |
| `mockup` | Подготовка макета вышивки |
| `approval` | Согласование с клиентом |
| `production` | Производство (обычно после предоплаты) |
| `shipping` | Отгрузка / доставка |
| `completed` | Закрыта |
| `cancelled` | Отменена |

Статусы меняются в админке: **Vishivka → Заявки**.

## Типы форм

| Shortcode | `lead_type` | Назначение |
|-----------|-------------|------------|
| `[vishivka_form type="general"]` | `general` | Общая заявка / контакты |
| `[vishivka_form type="product" product="cap"]` | `product` | Заказ конкретного изделия |
| `[vishivka_quote_wizard]` | `quote_wizard` | Расчёт: изделие → тираж → контакты |

## Поля заявки

- **Изделие** (`product_slug`): robe, cap, tshirt, apron, chevron, wholesale, unknown
- **Вышивка** (`embroidery_type`): logo, character, text, consultation, custom
- **Тираж** (`quantity_tier`): 1-10, 11-100, 101-1000, custom (+ `quantity_custom`)
- **Связь** (`contact_channel`): phone, telegram, whatsapp
- **Контакты**: имя, телефон, комментарий
- **ПДн**: обязательный чекбокс

## Каталог изделий

CPT `vishivka_product` — карточки на главной и отдельные страницы с формой заказа (`#order`).

## FAQ

CPT `vishivka_faq` — темы как у типового B2B/B2C-сайта вышивки (цена, 1 шт., доставка, оплата, сроки, фото), тексты **оригинальные**.

## Опциональный модуль WooCommerce

При `INSTALL_WOO=true` в `.env` дополнительно ставится WooCommerce + NextXen (онлайн-редактор на mockup). Это **не** основной поток заявок.

## Уведомления

Новая заявка → `wp_mail` на `VISHIVKA_ADMIN_EMAIL` (или email из настроек Vishivka). При `WP_DEBUG_LOG` дублируется в лог.

## Защита от спама (MVP)

- WordPress nonce
- Honeypot-поле `vishivka_hp`
- Rate limit: 1 запрос в минуту с IP (transient)
