<?php

declare(strict_types=1);

// Read the demo site's schema, but only copy rows needed for rendering.
// In particular, sessions, users, download keys and MCP tables stay empty.
require '/source-config.php';
$config = new JConfig();
$source = new PDO("mysql:host=$config->host;dbname=$config->db;charset=utf8mb4", $config->user, $config->password);
$source->exec('START TRANSACTION READ ONLY');
$target = new PDO('mysql:host=tests-db;dbname=swj_test;charset=utf8mb4', 'tester', getenv('SWJ_TEST_PASSWORD'));

$copy = [
    'assets', 'categories', 'content', 'content_types', 'extensions', 'languages',
    'menu', 'menu_types', 'modules', 'modules_menu', 'schemas', 'template_styles',
    'usergroups', 'viewlevels', 'workflow_associations', 'workflow_stages', 'workflows',
    'swjprojects_categories', 'swjprojects_documentation', 'swjprojects_maintainers',
    'swjprojects_project_relations', 'swjprojects_projects', 'swjprojects_projects_categories',
    'swjprojects_translate_categories', 'swjprojects_translate_documentation',
    'swjprojects_translate_maintainers', 'swjprojects_translate_projects',
    'swjprojects_translate_versions', 'swjprojects_versions',
];

foreach ($source->query('SHOW FULL TABLES', PDO::FETCH_NUM) as [$table, $type]) {
    if ($type !== 'BASE TABLE' || !str_starts_with($table, $config->dbprefix) || !preg_match('/^\w+$/D', $table)) {
        continue;
    }
    $name = substr($table, strlen($config->dbprefix));
    $ddl = $source->query("SHOW CREATE TABLE `$table`")->fetchColumn(1);
    $target->exec(str_replace("`$table`", "`test_$name`", $ddl));
    if (!in_array($name, $copy, true)) {
        continue;
    }

    $insert = null;
    foreach ($source->query("SELECT * FROM `$table`", PDO::FETCH_NUM) as $row) {
        if ($insert === null) {
            $params = implode(',', array_fill(0, count($row), '?'));
            $insert = $target->prepare("INSERT INTO `test_$name` VALUES ($params)");
        }
        $insert->execute($row);
    }
}
$source->rollBack();
