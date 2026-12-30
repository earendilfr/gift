<?php

namespace App\Application\Shop\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\ShopDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class ShopListItemDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
        private readonly LoggerInterface $logger,
        private readonly ShopDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ) {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim", $request->getQueryParams());
        $shopUserId = $args["uid"];
        $itemId = $args["iid"] ?? 0;

        if ($itemId > 0) {
            $preloadValues = $this->db->findItemById($itemId)?->toArray() ?? [];
        } else {
            $preloadValues = [];
        }
        $categories = $this->db->findAllCategories();
        return $this->templateRenderer->render(
            $response,
            "shop/item.html.twig",
            [
                "shopUserId" => (int)$shopUserId,
                "itemId" => (int)$itemId,
                "queryParams" => $queryParams,
                "preloadValues" => $preloadValues,
                "categories" => $categories,
            ],
        );
    }
}
