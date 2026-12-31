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

final readonly class UserAuthentified implements MiddlewareInterface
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
        # Check if user is logged in
        $loggedUserId = $this->session->get("userId");
        if ($loggedUserId) {
            $loggerUser = $this->db->findUserById($loggedUserId);
            if ($loggerUser->approved) {
                return $handler->handle($request);
            }
            $this->sessionManager->destroy();
            $this->sessionManager->start();
            $this->sessionManager->regenerateId();
        }

        $response = $this->responseFactory->createResponse();
        $queryParams = ["redirect" => $request->getUri()->getPath()];

        return $this->redirectHandler->redirectToRouteName(
            $response,
            "login-page",
            [],
            $queryParams,
        );
    }
}
