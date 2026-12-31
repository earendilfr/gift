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
        $queryParams = array_map("trim", $request->getQueryParams());
        $eventId = $args["eid"] ?? 0;

        $preloadValues = ($eventId > 0) ?
            $this->db->findGlobalEventById($eventId)->toArray() ?? [] :
            [];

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
