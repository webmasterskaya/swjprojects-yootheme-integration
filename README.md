# Интеграция SW JProjects и YOOtheme PRO

Системный плагин Joomla `plg_system_yooswjprojects` добавляет в YOOtheme Pro **21 источник динамического контента и 7 типов шаблонов из компонента SW JProjects**.

![Выбор динамического источника «SWJProjects - Выбранные проекты» в YOOtheme Pro](docs/screenshots/dynamic-source.png)

[Установка](#установка) · [Шаблоны](#шаблоны-страниц-swjprojects) · [Динамические источники](#динамические-источники) · [Сборка](#build) · [Docker Compose](#локальный-стенд-docker-compose) · [Качество кода](#качество-php-кода) · [Тесты](#тесты)

## Совместимость

| Зависимость | Требования | Проверено |
| --- | --- | --- |
| Joomla | 5.4 и выше | 5.4.6 |
| SW JProjects | 2.8.0 и выше | 2.8.0 |
| YOOtheme Pro | 5.x | 5.0.53 |
| PHP | 8.2 и выше, `mbstring`, `SimpleXML` | 8.2.29 |

## Установка

1. Установите SW JProjects и YOOtheme Pro. Назначьте стиль YOOtheme страницам компонента.
2. Установите `plg_system_yooswjprojects.zip` из [релиза](https://github.com/webmasterskaya/swjprojects-yootheme-integration/releases) или [локальной сборки](#build) через менеджер расширений Joomla.
3. Включите системные плагины YOOtheme и `yooswjprojects`. Перезапустите Customizer.

Для обновления установите ZIP поверх текущей версии и очистите кеш Joomla.

### Параметры плагина

| Параметр | Назначение |
| --- | --- |
| `catalog_language` | Язык записей и изображений каталога на одноязычном сайте. Язык интерфейса Joomla сохраняется |
| `profile_menu` | ID пункта меню профиля разработчика |
| `projects_menu` | ID пункта меню проектов разработчика |

Ненулевые ID пунктов меню в аргументах источника имеют приоритет над [параметрами плагина](yooswjprojects.xml).

## Шаблоны страниц SWJProjects

[Типы шаблонов](src/YOOTheme/Source/Listener/LoadBuilderConfig.php) соответствуют представлениям `com_swjprojects`. YOOtheme Pro применяет первый шаблон, совпавший по [контексту и условиям назначения](src/YOOTheme/Source/Listener/MatchTemplate.php).

| Шаблон | Идентификатор |
| --- | --- |
| Проекты | `com_swjprojects.projects` |
| Отдельный проект | `com_swjprojects.project` |
| Версии проекта | `com_swjprojects.versions` |
| Отдельная версия | `com_swjprojects.version` |
| Документация | `com_swjprojects.documentation` |
| Отдельный документ | `com_swjprojects.document` |
| Ключи пользователя | `com_swjprojects.userkeys` |

## Динамические источники

В [схеме YOOtheme Pro](src/YOOTheme/Source/Listener/LoadSourceTypes.php) `Type` обозначает объект, `[Type]` — список объектов.

### Источники страницы

Контекст задаёт текущее представление `com_swjprojects`. Для списков используется пагинация модели Joomla.

| `view` | Источник | Запрос | Тип результата |
| --- | --- | --- | --- |
| `projects` | Категория | `projectsCategory` | `ProjectCategory` |
| `projects` | Проекты | `projects` | `[Project]` |
| `project` | Проект | `project` | `Project` |
| `versions` | Проект | `versionsProject` | `Project` |
| `versions` | Версии | `versions` | `[ProjectVersion]` |
| `version` | Версия | `version` | `ProjectVersion` |
| `documentation` | Проект | `documentationProject` | `Project` |
| `documentation` | Документы | `documents` | `[ProjectDocument]` |
| `document` | Документ | `document` | `ProjectDocument` |
| `userkeys` | Страница ключей | `swjKeysPage` | `SWJKeysPage` |
| `userkeys` | Ключи пользователя | `swjUserKeys` | `[SWJUserKey]` |

`swjUserKeys` возвращает только ключи текущего пользователя. В Customizer выборка пуста. Страницу `userkeys` необходимо исключить из общего кеша.

### Независимые источники

Запросы группы «Произвольные источники» не зависят от представления `com_swjprojects`. В `customProjects` фильтр `maintainer=current` читает параметр URL `swj_author`, а `joomla_type=current` — `swj_type`.

| Источник | Запрос | Тип результата |
| --- | --- | --- |
| Выбранный проект | `customProject` | `Project` |
| Выбранные проекты | `customProjects` | `[Project]` |
| Выбранная категория | `swjCategory` | `ProjectCategory` |
| Выбранные категории | `swjCategories` | `[ProjectCategory]` |
| Выбранные версии | `customVersions` | `[ProjectVersion]` |
| Выбранные документы | `customDocuments` | `[ProjectDocument]` |
| Разработчик | `swjMaintainer` | `SWJMaintainer` |
| Разработчики | `swjMaintainers` | `[SWJMaintainer]` |
| Типы расширений | `swjExtensionTypes` | `[SWJExtensionType]` |
| Страница каталога | `swjDirectory` | `SWJDirectory` |

<a name="build"></a>

## Сборка из исходников

Для сборки ZIP нужны GNU Make, Node.js 22, npm и доступ к сети для установки зависимостей и загрузки схемы Joomla.

```sh
make build-yootheme-plugin VERSION=1.2.3
```

Артефакт — `dist/plg_system_yooswjprojects.zip`. Каталог вывода задаёт `DIST_DIR`. Список целей [Makefile](Makefile) доступен через `make help`.

[Скрипт сборки](build/release.js) берёт версию из `VERSION` или `git describe --tags --always`. При отсутствии истории используется `dev`. Скрипт удаляет префикс `v` перед номером и обновляет `yooswjprojects.xml` и `media/joomla.asset.json` в рабочем дереве.

| Команда | Действие |
| --- | --- |
| `make install-node` | `npm ci` |
| `make install-php` / `make install-php-dev` | `composer install --no-dev` / `composer install` с оптимизацией автозагрузчика |
| `make install` / `make install-dev` | Установка зависимостей npm и Composer для релиза / разработки |
| `make update-version VERSION=1.2.3` | Замена версии в манифесте и существующем реестре ресурсов |
| `make build-node` | Сборка JavaScript и генерация реестра ресурсов через `npm run build` |
| `make artifact` | Проверка версий и упаковка ZIP |
| `make build-yootheme-plugin` | Полная сборка ZIP с установкой только зависимостей npm |
| `make build-package` | Полная сборка ZIP с `make install`. Composer удаляет пакеты разработки из `vendor` |

`update-yootheme-plugin-version` и `artifact-yootheme-plugin` — псевдонимы целей `update-version` и `artifact`.

### Фронтенд

[Rollup](rollup.config.mjs) собирает [окно выбора проекта](build/media_source/plg_system_yooswjprojects/js/projects-picker.es6.js) и локализацию редактора в `media/js/projects-picker.<hash>.js` и `media/js/projects-picker.<hash>.min.js`. Vue предоставляет YOOtheme Pro. Хеш зависит от версии плагина, поэтому после `make update-version` требуется `make build-node`.

`postbuild` проверяет реестр ресурсов по схеме Joomla и удаляет устаревшие сборки.

### Публикация релиза

При событии `release.published` [GitHub Actions](.github/workflows/artifact.yml) собирает ZIP с версией из тега и прикрепляет его к релизу. Изменения версии в Git не фиксируются.

## Локальный стенд Docker Compose

Конфигурация [Compose](compose.yaml) использует `.env` на основе [`.env.example`](.env.example). Для новой установки задайте `MYSQL_ROOT_PASSWORD`, `MYSQL_PASSWORD` и `JOOMLA_ADMIN_PASSWORD`. Пароль администратора Joomla должен содержать не менее 13 символов.

```sh
make install-dev
make build-node
make up
```

При первой установке Joomla сервис `joomla` ищет расширения через `extension:discover` и устанавливает найденные через `extension:discover:install`. После установки SW JProjects и YOOtheme Pro включите `yooswjprojects`.

| Параметр | Назначение |
| --- | --- |
| `SITE_EXTERNAL_PORT`, `MYSQL_EXTERNAL_PORT` | Порты Joomla и MariaDB на `127.0.0.1`, по умолчанию `8082` и `9306` |
| `COMPOSE_PROJECT_NAME`, `MARIADB_VERSION` | Том `${COMPOSE_PROJECT_NAME}-db-data` и версия MariaDB (по умолчанию `11.4`) |
| `JOOMLA_DB_PREFIX` | Префикс таблиц, по умолчанию `joom_` |
| `JOOMLA_EXTENSIONS_URLS`, `JOOMLA_EXTENSIONS_PATHS` | URL и пути к архивам внутри контейнера для первой установки. Разделитель — точка с запятой |
| `XDEBUG_MODE`, `XDEBUG_CLIENT_PORT` | Режим Xdebug и порт отладчика на `host.docker.internal` (по умолчанию `9004`) |
| `UPLOAD_MAX_FILESIZE` | Лимит загрузки и размера POST, по умолчанию `50M` |
| `SWJ_TEST_*` | URL и пути функциональных тестов |

Корень сайта `docker/joomla` смонтирован в `/var/www/html`. Файл `yooswjprojects.xml` и каталоги `services`, `src` подключены в `plugins/system/yooswjprojects`, каталог `media` — в `media/plg_system_yooswjprojects`. Исходники плагина доступны в контейнере только для чтения.

| Команды | Действие |
| --- | --- |
| `make build` / `make rebuild` | Сборка образов с кешем / без кеша |
| `make up` / `make up-rebuild` | Запуск / пересборка и пересоздание контейнеров |
| `make restart` / `make down` | Перезапуск / остановка и удаление контейнеров с сохранением тома БД |
| `make up-alone` / `make down-orphans` | Запуск / остановка с удалением контейнеров вне основного файла Compose, включая `tests` и `tests-db` |
| `make joomla-connect` / `make db-connect` | Оболочка сервиса `joomla` / `db` |
| `make cache-clean` | Очистка кеша Joomla |
| `make down-v` | **Удаление контейнеров и тома БД**. Файлы в `docker/joomla` сохраняются |

При миграции со старого стенда остановите контейнеры с сохранением тома, перенесите содержимое `www` в `docker/joomla` и сохраните `COMPOSE_PROJECT_NAME` и версию MariaDB. Параметры `JOOMLA_PORT` и `MYSQL_PORT` переименованы в `SITE_EXTERNAL_PORT` и `MYSQL_EXTERNAL_PORT`, сервис `app` — в `joomla`.

## Качество PHP-кода

[Проверка pull request](.github/workflows/code-quality.yml) включает `php -l` и [PHP CS Fixer](.php-cs-fixer.dist.php) на PHP 8.2. Область проверки — `services`, `src` и `tests`, кроме `tests/_output` и `tests/Support/_generated`. Для `tests/Support/Scenarios` проверяется только синтаксис.

- `make cs-check` — проверка стиля с выводом diff без изменения файлов.
- `make cs-fix` — применение исправлений, включая правила миграции на PHP 8.2.

## Тесты

Для разработки требуются Composer 2, PHP 8.2+ с расширениями `curl`, `dom`, `fileinfo`, `mbstring`, `pdo_mysql`, `simplexml`, `xmlwriter` и Node.js 22 с npm.

```sh
make install-dev
make test
```

`make test` запускает Codeception Unit и тесты Node.js без Docker, Joomla и `.env`. В [GitHub Actions](.github/workflows/tests.yml) они запускаются на pull request и push в `main` или `master`.

| Make | Composer | Покрытие |
| --- | --- | --- |
| `make test-unit` | `composer test` | Схема, шаблоны, фильтры, сортировка, локализация и подключение ресурсов |
| `make test-js` | `composer test:js` | Выбор проекта, локализация редактора, замена версии и состав ZIP |

### Функциональные тесты

Для `make test-functional` или `composer test:functional` нужны собранные ресурсы, запущенный сервис `db` и Joomla в `docker/joomla` с русским интерфейсом, демонстрационным каталогом, активным плагином и шаблонами YOOtheme.

[Compose](compose.tests.yaml) запускает `tests` и `tests-db` без публикации портов. [Скрипт подготовки](tests/Support/Docker/prepare.php) копирует выбранные таблицы в MariaDB в памяти. Пользователи, сессии, ключи SW JProjects и данные MCP не копируются.

Codeception проверяет параметры плагина, фильтрацию бесплатных проектов и гостевой доступ к странице ключей по HTTP. [Фикстуры](tests/Fixtures/Functional) содержат запросы и ожидаемые ответы. После HTTP-сценариев выполняются CLI-проверки.

### CLI-проверки на стенде

```sh
docker compose exec -T joomla php tests/localization.php
docker compose exec -T joomla php tests/directory.php
```

Дополнительные сценарии — [проверка SW JProjects 2.8.0](docs/swjprojects-2.8.0.md).

## Поддержка и лицензия

[GitHub Issues](https://github.com/webmasterskaya/swjprojects-yootheme-integration/issues) · [Лицензия MIT](composer.json)
