<?php

declare(strict_types=1);

// Mounted as configuration.php in the ephemeral test container only.
final class JConfig
{
    public $dbtype = 'mysqli';
    public $host = 'tests-db';
    public $user = 'tester';
    public $db = 'swj_test';
    public $dbprefix = 'test_';
    public $password;
    public $secret;
    public $sitename = 'SWJProjects tests';
    public $live_site = '';
    public $offline = false;
    public $error_reporting = 'default';
    public $debug = false;
    public $sef = true;
    public $sef_rewrite = false;
    public $session_handler = 'database';
    public $lifetime = 15;
    public $access = 1;
    public $list_limit = 20;
    public $offset = 'UTC';
    public $caching = 0;
    public $mailonline = false;
    public $log_path = '/tmp';
    public $tmp_path = '/var/www/html/tmp';

    public function __construct()
    {
        // Joomla treats cli-server as CLI and otherwise includes the request path in the site root.
        if (PHP_SAPI === 'cli-server') {
            $this->live_site = getenv('SWJ_TEST_BASE_URL');
        }
        $this->password = getenv('SWJ_TEST_PASSWORD');
        $this->secret = getenv('SWJ_TEST_SECRET');
    }
}
