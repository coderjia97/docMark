<?php

use Symfony\Component\Console\Application;
use Psr\Container\ContainerInterface;

return [
    // Application settings
    'settings' => function () {
        return require __DIR__ . '/settings.php';
    },

    Application::class => function (ContainerInterface $container) {
        $app = new Application($container->get('settings')['app_name'], $container->get('settings')['version']);

        $CommandFilesPath = scandir($container->get('settings')['command_path']);
        foreach ($CommandFilesPath as $file) {
            $className = substr($file, 0, strpos($file, ".php"));

            if (!empty($className)) {
                $app->add($container->get("Script\\Command\\" . $className));
            }
        }

        return $app;
    }
];
