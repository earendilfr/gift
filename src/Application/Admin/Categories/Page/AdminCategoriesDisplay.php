<?php

namespace App\Application\Admin\Categories\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\AdminCategoriesDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminCategoriesDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
        private readonly AdminCategoriesDatabaseService $db,    
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
    ) {
        $submitValues = array_map("trim_recursive", (array)$request->getParsedBody());
        $queryParams = array_map("trim_recursive", $request->getQueryParams());

        $categories = $this->db->findAllCategoriesWithItems();

        return $this->templateRenderer->render(
            $response,
            "admin/categories.html.twig",
            [
                "categories" => $categories,
                "queryParams" => $queryParams,
            ],
        );
    }
}
