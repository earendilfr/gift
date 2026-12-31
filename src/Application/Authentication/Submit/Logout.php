<?php

namespace App\Application\Authentication\Submit;

use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Module\Responder\RedirectHandler;

final readonly class Logout
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ) {

        $this->logger->info(__(
            "Session for user %d will be closed",
            $this->session->get("userid"),
        ));

        $this->sessionManager->destroy();
        $this->sessionManager->start();
        $this->sessionManager->regenerateId();

        return $this->redirectHandler
                    ->redirectToRouteName(
                        $response,
                        "login-page",
                    );
    }
}
