<?php

namespace App\Application\Admin\Users\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\AdminUsersDatabaseService;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminUserDisplay
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly RouteParserInterface $routeParser,
        private readonly TemplateRenderer $templateRenderer,
        private readonly SessionInterface $session,
        private readonly AdminUsersDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ) {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim", $request->getQueryParams());
        $userId = $args["uid"] ?? 0;

        if ($userId > 0) {
            $preloadValues = $this->db->findUserById($userId)?->toArray() ?? [];
        } else {
            $preloadValues = [];
        }
        return $this->templateRenderer->render(
            $response,
            "admin/user.html.twig",
            [
                "userId" => (int)$userId,
                "queryParams" => $queryParams,
                "preloadValues" => $preloadValues,
            ]
        );
    }
}
