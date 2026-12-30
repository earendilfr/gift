<?php

namespace App\Application\Authentication\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class LoginResetDisplay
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
        $submitValues = array_map("trim",(array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        if ($this->session->get("userId") !== null) {
            if (isset($queryParams["redirect"])) {
                return $this->redirectHandler->redirectToUrl(
                    $response,
                    $queryParams["redirect"],
                );
            }
            return $this->redirectHandler->redirectToRouteName(
                $response,
                "home-page",
            );
        }

        return $this->templateRenderer->render(
            $response,
            "authentication/password-reset.html.twig",
            ["queryParams" => $queryParams],
        );
    }
}
