# Изображения на сайте

## Источник

Демо-фото загружаются скриптом [`scripts/fetch-stock-images.sh`](../scripts/fetch-stock-images.sh) с [Unsplash](https://unsplash.com) (лицензия Unsplash License).

## Файлы

| Путь | Назначение |
|------|------------|
| `wp-content/themes/vishivka/assets/images/hero.*` | Фон главного экрана |
| `.../products/{slug}.*` | Карточки изделий (`robe`, `cap`, `tshirt`, `apron`, `chevron`, `wholesale`) |
| `.../gallery/case-01..04.*` | Блок «Примеры работ» и `/keisy/` |

Дубликат для скриптов: `assets/images/` (mirror).

При `setup.sh` изображения импортируются в медиатеку WordPress и назначаются **миниатюрой записи** для изделий.

## Замена фото

1. **Через админку:** Изделия → открыть запись → «Изображение записи».
2. **Через репозиторий:** положить новый `.webp` в `assets/images/...` и выполнить `./scripts/setup.sh` (повторный seed обновит вложения).

## Hero

Если нужен другой hero без переустановки: замените `assets/images/hero.webp` и очистите кэш браузера. URL в теме: `vishivka_hero_image_url()` (файл или attachment ID в `theme_mod`).

## Оптимизация

Рекомендуемая ширина: 1200–1600 px, формат WebP quality 80–85.
