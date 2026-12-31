<?php

namespace App\Application\Authentication\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class PasswordChangeDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
    ) {
        $queryParams = array_map("trim",$request->getQueryParams());

        return $this->templateRenderer->render(
            $response,
            "authentication/password-change.html.twig",
            [
                "userId" => (int)$this->session->get("userId"),
                "queryParams" => $queryParams,
            ],
        );
    }
}
