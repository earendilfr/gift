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

final readonly class ShopListDisplay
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
        $shopUser = $this->db->findUserById($shopUserId = $args["uid"]);

        if (!$shopUser->user_id) {
            throw new GenericException(
                __("No user with id %d.", $shopUserId),
            );
        }

        $shopItems = $this->db->findItemsByUser($shopUserId);

        return $this->templateRenderer->render(
            $response,
            "shop/listItems.html.twig",
            [
                "shopUserId" => (int)$shopUserId,
                "shopUser" => $shopUser,
                "shopItems" => $shopItems,
                "queryParams" => $queryParams,
            ],
        );
    }
}
