<?php

namespace App\Application\Admin\GlobalEvents\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\AdminGlobalEventsDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminGlobalEventDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
        private readonly AdminGlobalEventsDatabaseService $db,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ) {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim", $request->getQueryParams());
        $eventId = $args["eid"] ?? 0;

        if ($eventId > 0) {
            $preloadValues = $this->db->findGlobalEventById($eventId)->toArray() ?? [];
        } else {
            $preloadValues = [];
        }

        return $this->templateRenderer->render(
            $response,
            "admin/globalEvent.html.twig",
            [
                "eventId" => (int)$eventId,
                "queryParams" => $queryParams,
                "preloadValues" => $preloadValues,
            ],
        );
    }
}
