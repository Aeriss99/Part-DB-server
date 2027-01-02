<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;
require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}
if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

//ParaTest runs several processes in parallel, which is identified by the TEST_TOKEN variable. A SQLite database is locked
//as a whole while writing, so every process needs its own copy of the test database. Other databases are handled by the
//"dbname_suffix" option in the doctrine config.
$testToken = $_SERVER['TEST_TOKEN'] ?? '';
if ($testToken !== '' && str_starts_with($_SERVER['DATABASE_URL'], 'sqlite:///')) {
    $source = str_replace('%kernel.project_dir%', dirname(__DIR__), substr($_SERVER['DATABASE_URL'], strlen('sqlite:///')));
    $copy = preg_replace('/\.db$/', '', $source).'_paratest'.$testToken.'.db';
    if (!copy($source, $copy)) {
        throw new RuntimeException('Could not create the test database for ParaTest worker '.$testToken);
    }
    $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///'.$copy;
    putenv('DATABASE_URL='.$_SERVER['DATABASE_URL']);
}
