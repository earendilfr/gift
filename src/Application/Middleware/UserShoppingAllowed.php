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

final readonly class UserShoppingAllowed implements MiddlewareInterface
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
        if ($loggedUserId = $this->session->get("userId") !== null && $shopUserId) {
            if (intval($loggedUserId) === intval($shopUserId)) {
                return $handler->handle($request);
            } elseif ($this->db->isShopper($loggedUserId, $shopUserId)) {
                return $handler->handle($request);
            }
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage" => __("Your are not allowed to perform shop action for this user"),
            ]);
            $response = $this->responseFactory->createResponse();
            return $this->redirectHandler->redirectToRouteName(
                $response,
                "home-page",
            );
        }
        return $handler->handle($request);
    }
}
