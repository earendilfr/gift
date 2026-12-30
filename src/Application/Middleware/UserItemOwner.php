<?php

namespace App\Application\Middleware;

use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Interfaces\RouteParserInterface;
use Psr\Log\LoggerInterface;

use App\Database\Service\MiddlewareDatabaseService;
use App\Module\Responder\RedirectHandler;

final readonly class UserItemOwner implements MiddlewareInterface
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
        $shopUserId = $request->getAttribute("uid");
        $itemId = $request->getAttribute("iid");
        if ($loggedUserId = $this->session->get("userId") !== null && $shopUserId && $itemId) {
            if ($this->db->isItemOwner($loggedUserId, $shopUserId, $itemId)) {
                return $handler->handle($request);
            }
            $response = $this->responseFactory->createResponse();
            return $this->redirectHandler->redirectToRouteName(
                $response,
                "home-page",
            );
        }
        return $handler->handle($request);
    }
}
