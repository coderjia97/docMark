<?php
/**
 * 项目入口文件
 */

require __DIR__.'/../vendor/autoload.php';

date_default_timezone_set('UTC');

require __DIR__ . '/../config/bootstrap.php';

$app->run();