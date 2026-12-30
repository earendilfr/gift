<?php

namespace App\Application\Authentication\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\RegisterDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class RegisterDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
        private readonly RegisterDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
    ) {
        $queryParams = array_map("trim", $request->getQueryParams());
        $families = $this->db->findAllFamilies();
        return $this->templateRenderer->render(
            $response,
            "authentication/register.html.twig",
            [
                "queryParams" => $queryParams,
                "families" => $families,
            ],
        );
    }
}
