<?php

/*
 * Dependancy injection for container configuration
 */

# Used for database connection
use Cake\Database\Connection;
# Used for log 
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\ErrorLogHandler;
use Monolog\Handler\SyslogHandler;
use Monolog\Logger;
# Used for session handling
use Odan\Session\PhpSession;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
# Used for PSR 
# https://en.wikipedia.org/wiki/PHP_Standard_Recommendation
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Log\LoggerInterface;
# Used for Slim framework
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Http\Environment;
use Slim\Http\Uri;
use Slim\Interfaces\RouteParserInterface;
use Slim\Views\Twig;
use Slim\Views\TwigExtension;
# Used for SlimErro handling
use SlimErrorRenderer\Middleware\ExceptionHandlingMiddleware;
use SlimErrorRenderer\Middleware\NonFatalErrorHandlingMiddleware;
# Used for Mailing
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;

# Custom application class
use App\Module\Responder\ErrorPageRenderer;
use App\Module\Setting\Settings;
use App\Module\Twig\CustomTwigExtension;

return [
    # Load setiings
    "settings" => function() {
        return require(ROOT_DIR . "/src/settings.php");
    },

    # Object to access settings
    Settings::class => function (ContainerInterface $container) {
        return new Settings($container->get('settings'));
    },

    # Create Slim app
    App::class => function(ContainerInterface $container) {
        $app = AppFactory::createFromContainer($container);
        # Register the routes
        (require(ROOT_DIR . "/src/routes.php"))($app);
        # Register the middleware functions
        (require(ROOT_DIR . "/src/middleware.php"))($app);

        return $app;
    },

    # HTTP Factories (used to create request and response)
    ResponseFactoryInterface::class => function (ContainerInterface $container) {
        return $container->get(Psr17Factory::class);
    },
    ServerRequestFactoryInterface::class => function (ContainerInterface $container) {
        return $container->get(Psr17Factory::class);
    },

    # Required to create urls with urlFor
    RouteParserInterface::class => function (ContainerInterface $container) {
        return $container->get(App::class)->getRouteCollector()->getRouteParser();
    },

    # Logging
    LoggerInterface::class => function (ContainerInterface $container) {
        $loggerSettings = $container->get("settings")["logger"];
        $logger = new Logger("gift");

        if ($loggerSettings["mode"] === "syslog") {
            return $logger->pushHandler(new SyslogHandler(
                ident: $loggerSettings["ident"] ?? "gift",
            ));
        } else {
            return $logger->pushHandler(new ErrorLogHandler());
        }
    },

    # Handle exceptions
    ExceptionHandlingMiddleware::class => function (ContainerInterface $container) {
        $settings = $container->get("settings");
        return new ExceptionHandlingMiddleware(
            $container->get(ResponseFactoryInterface::class),
            $settings["error"]["log_errors"] ? $container->get(LoggerInterface::class) : null,
            $settings["error"]["display_error_details"],
            $settings["public"]["email"]["main_contact_email"] ?? null,
            $container->get(ErrorPageRenderer::class),
        );
    },
    NonFatalErrorHandlingMiddleware::class => function (ContainerInterface $container) {
        $errorSettings = $container->get("settings")["error"];
        return new NonFatalErrorHandlingMiddleware(
            $errorSettings["display_error_details"],
            $errorSettings["log_errors"] ? $container->get(LoggerInterface::class) : null,
        );
    },

    # Manage Database connection
    Connection::class => function (ContainerInterface $container) {
        $dbSettings = $container->get('settings')['db'];
        return new Connection($dbSettings);
    },
    PDO::class => function (ContainerInterface $container) {
        $driver = $container->get(Connection::class)->getDriver();
        $class = new ReflectionClass($driver);
        $method = $class->getMethod('getPdo');
        // Make function getPdo() public
        $method->setAccessible(true);

        return $method->invoke($driver);
    },

    # Template renderer using Twig
    Twig::class => function (ContainerInterface $container) {
        $rendererSettings = $container->get("settings")["renderer"];
        $view = Twig::create(
            $rendererSettings["path"] ?? ROOT_DIR . "/templates",
            [
                "cache" => $rendererSettings["cache"] ?? false,
                "debug" => true,
            ],
        );
        $view->addExtension(new \Twig\Extension\DebugExtension());
        $view->addExtension(new CustomTwigExtension());
        return $view;
    },

    # Manage Seesion
    SessionManagerInterface::class => function (ContainerInterface $container) {
        return $container->get(SessionInterface::class);
    },
    SessionInterface::class => function (ContainerInterface $container) {
        $sessionSettings = $container->get("settings")["session"];
        return new PhpSession($sessionSettings);
    },

    # Mailer object
    MailerInterface::class => function (ContainerInterface $container) {
        $mailSettings = $container->get("settings")["smtp"];
        if (strlen($mailSettings["password"] ?? "") > 0) {
            $dsn = sprintf("%s://%s:%s@%s:%d",
                $mailSettings["type"],
                $mailSettings["username"],
                $mailSettings["password"],
                $mailSettings["host"],
                $mailSettings["port"] ?? 25,
            );
        } elseif (strlen($mailSettings["username"] ?? "") > 0) {
            $dsn = sprintf("%s://%s@%s::%d",
                $mailSettings["type"],
                $mailSettings["username"],
                $mailSettings["host"],
                $mailSettings["port"] ?? 25,
            );
        } else {
            $dsn = sprintf("%s://%s:%d",
                $mailSettings["type"],
                $mailSettings["host"],
                $mailSettings["port"] ?? 25,
            );
        }
        $container->get(LoggerInterface::class)->notice($dsn);
        return new Mailer(Transport::fromDsn($dsn));
    },
];
