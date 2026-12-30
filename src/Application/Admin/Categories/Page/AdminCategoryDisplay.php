<?php

namespace App\Application\Admin\Categories\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\AdminCategoriesDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminCategoryDisplay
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
        array $args = [],
    ) {
        $submitValues = array_map("trim_recursive", (array)$request->getParsedBody());
        $queryParams = array_map("trim_recursive", $request->getQueryParams());
        $categoryId = $args["cid"] ?? 0;

        if ($categoryId > 0) {
            $preloadValues = $this->db->findCategoryById($categoryId)?->toArray() ?? [];
        } else {
            $preloadValues = [];
        }

        return $this->templateRenderer
                    ->render(
                        $response,
                        "admin/category.html.twig",
                        [
                            "categoryId" => (int)$categoryId,
                            "queryParams" => $queryParams,
                            "preloadValues" => $preloadValues,
                        ],
                    );
    }
}
