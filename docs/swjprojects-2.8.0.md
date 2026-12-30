# SW JProjects 2.8.0 и YOOtheme Pro

Проверено 29 декабря 2026 года на Joomla 5.4.6. [Релиз](https://github.com/WebTolk/SWJProjects/releases/tag/v.2.8.0) установлен из ZIP [сервера обновлений](https://web-tolk.ru/component/swjprojects/jupdate?element=pkg_swjprojects). SHA-256 — 100e9038fac785515a5cb5cbf60740ba100d3a85c6b5e1662fa3194ad122e6f3. Схема базы компонента — 2.8.0.3.

## Доступ

Модели Project, Projects, Versions и Documentation проверяют доступ на стороне компонента. Для прямых запросов категорий и выбора проектов интеграция использует src/YOOTheme/Source/Helper/CatalogQuery.php. Он применяет ViewAccess к проектам, категориям и их предкам до пагинации. Для версий до 2.8 без ViewAccess остаётся проверка публикации.

## Повторная проверка

Выполните запрос в контексте гостя на копии демокаталога.

```graphql
{
  customProject(id: "2") { title version payment_price gallery { src } category { title } }
  customProjects(limit: 50) { id title }
  swjCategories(limit: 30) { id title }
  customVersions(project: "2") { version }
  customDocuments(project: "2") { title }
}
```

1. Ожидаются 36 проектов, семь категорий с родительской, две версии и три статьи проекта.
2. Только на копии задайте доступ Registered категории 3 и проекту 4. Список и выбор проектов у гостя должны вернуть 29 записей. Закройте родительскую категорию 2. Вложенные категории и проекты должны исчезнуть. Отмените изменения.
3. На копии создайте и перевыпустите ключ. Проверьте скачивание бесплатного и платного архива. Без ключа и с ключом другого проекта платное скачивание должно вернуть HTTP 403.
4. Сравните записи ключей до и после обновления без вывода секретов. Проверьте генерацию при длинах 8, 16, 32 и 64 и алфавите с нулём, пробелами и дублями.

Web Services проверен на изолированной копии по GET для projects, categories, versions, documents и keys. Отдельная установка API не обновлялась.
