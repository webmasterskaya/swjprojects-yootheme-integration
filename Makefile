COMPOSE ?= docker compose
JOOMLA_SERVICE ?= joomla
DB_SERVICE ?= db
JOOMLA_CLI ?= cli/joomla.php
DIST_DIR ?= dist
PHP_CS_FIXER ?= vendor/bin/php-cs-fixer
CODECEPT ?= vendor/bin/codecept

# build/release.js resolves the Git version and output path on all platforms.
export DIST_DIR
export VERSION

.DEFAULT_GOAL := help

# Rollup reads the version from the updated manifest.
.NOTPARALLEL:

.PHONY: help build rebuild up up-rebuild up-alone down down-orphans restart down-v joomla-connect db-connect cache-clean \
        install install-dev install-node install-php install-php-dev build-node test test-unit test-functional test-js \
        cs-check cs-fix update-version artifact build-package update-yootheme-plugin-version artifact-yootheme-plugin \
        build-yootheme-plugin

build: ## Собрать образы контейнеров
	$(COMPOSE) build

rebuild: ## Пересобрать образы без кеша
	$(COMPOSE) build --no-cache

up: ## Запустить контейнеры
	$(COMPOSE) up -d

up-rebuild: ## Пересобрать образы и пересоздать контейнеры
	$(COMPOSE) up -d --force-recreate --build

up-alone: ## Запустить стенд и удалить контейнеры, отсутствующие в Compose
	$(COMPOSE) up -d --remove-orphans

down: ## Остановить и удалить контейнеры проекта
	$(COMPOSE) down

down-orphans: ## Остановить стенд и удалить в том числе контейнеры, отсутствующие в Compose
	$(COMPOSE) down --remove-orphans

restart: ## Перезапустить контейнеры
	$(COMPOSE) restart

down-v: ## Удалить контейнеры и тома проекта, включая базу данных Joomla
	$(COMPOSE) down -v

joomla-connect: ## Открыть оболочку в контейнере Joomla
	$(COMPOSE) exec $(JOOMLA_SERVICE) sh

db-connect: ## Открыть оболочку в контейнере MariaDB
	$(COMPOSE) exec $(DB_SERVICE) sh

cache-clean: ## Очистить кеш Joomla
	$(COMPOSE) exec -T $(JOOMLA_SERVICE) php $(JOOMLA_CLI) cache:clean

install: install-node install-php ## Установить зависимости для сборки релиза

install-dev: install-node install-php-dev ## Установить зависимости для разработки и тестов

install-node: ## Установить зависимости npm
	@npm ci

install-php: ## Установить зависимости Composer без пакетов для разработки
	@composer install --no-dev --optimize-autoloader

install-php-dev: ## Установить зависимости Composer, включая инструменты разработки
	@composer install --optimize-autoloader

build-node: ## Собрать скрипты плагина через Rollup и обновить реестр ресурсов Joomla
	@npm run build

test: test-unit test-js ## Запустить быстрые тесты PHP и JavaScript

test-unit: ## Запустить модульные тесты Codeception
	@php "$(CODECEPT)" run Unit

test-functional: ## Проверить Joomla и YOOtheme на временной копии стенда
	@composer test:functional

test-js: ## Запустить тесты окна выбора проекта и сборки плагина
	@npm test

cs-check: ## Проверить форматирование PHP-кода
	@php "$(PHP_CS_FIXER)" fix --dry-run --diff --using-cache=no

cs-fix: ## Исправить форматирование PHP-кода
	@php "$(PHP_CS_FIXER)" fix

update-version: ## Установить версию в манифесте и реестре ресурсов Joomla
	@node build/release.js update-version

artifact: ## Создать установочный ZIP-архив из собранных файлов
	@node build/release.js artifact

build-package: install update-version build-node artifact ## Установить релизные зависимости и собрать архив

update-yootheme-plugin-version: update-version ## Установить версию плагина YOOtheme Pro

artifact-yootheme-plugin: artifact ## Создать установочный ZIP-архив плагина YOOtheme Pro

build-yootheme-plugin: install-node update-yootheme-plugin-version build-node artifact-yootheme-plugin ## Собрать плагин YOOtheme Pro

help: ## Показать доступные команды
ifeq ($(OS),Windows_NT)
	@node -e "const lines = require('fs').readFileSync(process.argv[1], 'utf8').split(/\r?\n/); for (const line of lines.sort()) { const m = line.match(/^([a-z-]+):.*?## (.+)/); if (m) console.log(m[1].padEnd(30), m[2]) }" "$(firstword $(MAKEFILE_LIST))"
else
	@grep -E '^[a-zA-Z_-]+:.*## ' "$(firstword $(MAKEFILE_LIST))" | sort | \
	awk 'BEGIN {FS = ":.*## "}; {printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}'
endif
