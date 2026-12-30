<?php

namespace App\Application\Middleware\DB;

use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Interfaces\RouteParserInterface;
use Slim\Routing\RouteContext;
use Psr\Log\LoggerInterface;

use App\Database\Service\MiddlewareDatabaseService;
use App\Module\Responder\RedirectHandler;

final readonly class UserExists implements MiddlewareInterface
{
    public function __construct ( 
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly MiddlewareDatabaseService $db,
        private readonly LoggerInterface $logger,
    ) { 
    }

    public function process (
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $userId = RouteContext::fromRequest($request)->getRoute()->getArgument("uid") ?? 0;
        if ($this->db->findUserById($userId)->user_id) {
            return $handler->handle($request);
        }
        $this->session->setValues([
            "formLevel" => "error",
            "formMessage" => __("No user exist with the ID provided"),
        ]);
        $response = $this->responseFactory->createResponse();
        return $this->redirectHandler->redirectToRouteName(
            $response,
            "home-page",
        );
    }
}
