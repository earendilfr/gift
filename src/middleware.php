<?php

use Odan\Session\Middleware\SessionStartMiddleware;
use Selective\BasePath\BasePathMiddleware;
use Slim\App;
use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;
use SlimErrorRenderer\Middleware\ExceptionHandlingMiddleware;
use SlimErrorRenderer\Middleware\NonFatalErrorHandlingMiddleware;

use App\Application\Middleware\TwigCustomMiddleware;

return function (App $app) {
    $app->addBodyParsingMiddleware();

    $app->add(TwigMiddleware::createFromContainer($app, Twig::class));
    $app->add(TwigCustomMiddleware::class);
    $app->add(SessionStartMiddleware::class);

    $app->addRoutingMiddleware();
    $app->add(BasePathMiddleware::class);
};
