# Строим вместе — интернет-магазин стройматериалов

Интернет-магазин строительных и отделочных материалов в Иванове: витрина на Vite, WordPress/WooCommerce-тема, личный кабинет, B2B-сценарии и обмен с 1С.

**Сайт:** [stroivmeste.com](https://stroivmeste.com)  
**Стек:** Vite 6, HTML5, SCSS (BEM), JavaScript, WordPress, WooCommerce, PHP 8.3, Docker, MySQL 8  
**Репозиторий:** [Acollit/Stroim-Vmeste](https://github.com/Acollit/Stroim-Vmeste)

## Превью

| Десктоп | Мобильная версия | Каталог |
| --- | --- | --- |
| <a href="https://stroivmeste.com"><img src="docs/screenshots/preview-desktop.webp" alt="Главная страница «Строим вместе» на десктопе" width="440"></a> | <a href="https://stroivmeste.com"><img src="docs/screenshots/preview-mobile.webp" alt="Главная страница «Строим вместе» на мобильном" width="150"></a> | <a href="https://stroivmeste.com/catalog/"><img src="docs/screenshots/preview-catalog.webp" alt="Каталог товаров «Строим вместе»" width="440"></a> |

## О проекте

«Строим вместе» — магазин стройматериалов с розничными и оптовыми сценариями. Проект включает публичную витрину, WordPress-тему для WooCommerce, личный кабинет покупателя, B2B-функциональность, обмен товарами и заказами с 1С, а также Docker-окружение для локальной разработки.

## Что реализовано

- Многостраничная адаптивная витрина: главная, каталог, карточка товара, корзина, оформление заказа, личный кабинет, блог, статьи, документы, доставка, о компании, B2B, контакты, служебные страницы
- Кастомная WordPress/WooCommerce-тема: шаблоны каталога, товара, корзины, checkout и личного кабинета, AJAX-фильтры и подгрузка товаров, «Купить в один клик», избранное, недавно просмотренные
- Личный кабинет: заказы, адреса, способы оплаты, уведомления, профиль, регистрация, B2B-объекты
- Оформление заказа с выбором способа получения, города доставки и платёжных шлюзов
- Обмен с 1С: приём данных в `mu-plugin`, собственный плагин `starter-product-updater` (импорт, сопоставление и обновление товаров), импорт продаж, остатков, изображений и ZIP-выгрузок
- Формы обратной связи и заявок, CRM-уведомления, SMTP-настройки через переменные окружения
- 14 автотестов бизнес-логики на Node.js (`node:test`) и PHP — обмен с 1С, корзина, избранное, checkout, юнит-коды товаров, заявки
- Docker Compose: MySQL 8, WordPress PHP 8.3, WP-CLI с автоматической инициализацией и seed-скриптами

## Структура

```
src/                         — HTML-страницы, SCSS, JS, изображения, данные витрины
vite/                        — плагины и скрипты сборки, копирование ассетов в тему
docker/
├── theme/                   — WordPress/WooCommerce-тема
│   ├── inc/                 — обмен с 1С, кабинет, checkout, каталог, SEO, CRM
│   ├── woocommerce/         — переопределённые шаблоны WooCommerce
│   ├── template-parts/      — карточки, фильтры, модальные окна
│   └── inc/blocks/          — Gutenberg-блоки
├── mu-plugins/              — приёмщик обмена с 1С
├── plugins/                 — собственный плагин + README по сторонним плагинам
├── bin/                     — скрипты инициализации и наполнения
├── docker-compose.yml
└── .env.example
tests/                       — 14 тестов JS и PHP
public/                      — шрифты и PHP-обработчик формы
```

## Запуск фронтенда

Требуется Node.js 18+.

```bash
npm install
npm run dev        # витрина на Vite
npm run build      # production-сборка
npm run build:wp   # сборка и копирование ассетов в docker/theme/dist
```

## Запуск WordPress в Docker

```bash
cd docker
cp .env.example .env
docker compose up -d
```

WordPress будет доступен на `http://localhost:8080`. При первом запуске `wp-cli` установит WordPress, активирует тему и выполнит начальную настройку. Сторонние плагины (WooCommerce, Contact Form 7, ACF Pro, wc1c-maincore) в репозиторий не входят — порядок установки описан в [`docker/plugins/README.md`](docker/plugins/README.md).

## Тесты

```bash
node --test tests/*.test.js
```

PHP-сценарии из `tests/*.test.php` запускаются через `php <файл>` и не требуют установленного WordPress.

## Автор

Артём Чемнаков — frontend-разработчик (React / TypeScript / WordPress)

- Telegram: [@Acollit](https://t.me/Acollit)
- GitHub: [github.com/Acollit](https://github.com/Acollit)
