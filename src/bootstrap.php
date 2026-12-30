<?php

/*
 *
 */

use DI\ContainerBuilder;
use Slim\App;

require_once(ROOT_DIR . "/vendor/autoload.php");

# Instantiate a ContainerBuilder
$containerBuilder = new ContainerBuilder();

# Build instance of a container based on conterner definition
$container = $containerBuilder->addDefinitions(ROOT_DIR . "/src/container.php")
                              ->build();

# Create the app instance based on this container
return $container->get(App::class);
