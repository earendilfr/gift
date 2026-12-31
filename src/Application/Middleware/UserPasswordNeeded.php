<?php

namespace App\Application\Middleware;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Interfaces\RouteParserInterface;
use Psr\Log\LoggerInterface;

use App\Database\Service\MiddlewareDatabaseService;
use App\Module\Responder\RedirectHandler;

final readonly class UserPasswordNeeded implements MiddlewareInterface
{
    public function __construct (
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
        # Check if user is logged in
        $loggedUserId = $this->session->get("userId");
        if ($loggedUserId !== null) {
            $loggedUser = $this->db->findUserById($loggedUserId);
            if (!$loggedUser->need_password_change) {
                return $handler->handle($request);
            }
            $response = $this->responseFactory->createResponse();
            $queryParams = ["redirect" => $request->getUri()->getPath()];
            return $this->redirectHandler->redirectToRouteName(
                $response,
                "password-change-page",
                [],
                $queryParams,
            );
        }
        return $handler->handle($request);
    }
}
