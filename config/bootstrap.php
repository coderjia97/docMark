<?php

use Symfony\Component\Console\Application;

$settings = require __DIR__ . '/../config/settings.php';


$builder = new \DI\ContainerBuilder();

$builder->addDefinitions(__DIR__ . '/../config/container.php');

$container = $builder->build();

$app = $container->get(Application::class);

return $app;

