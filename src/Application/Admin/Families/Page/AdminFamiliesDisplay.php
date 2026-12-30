<?php

namespace App\Application\Admin\Families\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\AdminFamiliesDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminFamiliesDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
        private readonly AdminFamiliesDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
    ) {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim", $request->getQueryParams());

        $families = $this->db->findAllFamiliesWithMembers();

        return $this->templateRenderer->render(
            $response,
            "admin/families.html.twig",
            [
                "families" => $families,
                "queryParams" => $queryParams,
            ]
        );
    }
}
