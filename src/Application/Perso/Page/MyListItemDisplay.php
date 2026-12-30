<?php

namespace App\Application\Perso\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\PersoDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class MyListItemDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
        private readonly PersoDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ) {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim", $request->getQueryParams());
        $itemId = $args["id"];

        if ($itemId) {
            $preloadValues = $this->db->findItemById($itemId)?->toArray() ?? [];
        } else {
            $preloadValues = [];
        }

        return $this->templateRenderer->render(
            $reponse,
            "shops/item.html.twig",
            [
                "itemId" => (int)$itemId,
                "queryParams" => $queryParams,
                "preloadValues" => $preloadValues,
            ],
        );
    }
}
