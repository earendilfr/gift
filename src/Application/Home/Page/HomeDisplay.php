<?php

namespace App\Application\Home\Page;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Interfaces\RouteParserInterface;

use App\Database\Service\HomeDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;


final readonly class HomeDisplay
{
    public function __construct (
        private RedirectHandler $redirectHandler,
        private RouteParserInterface $routeParser,
        private TemplateRenderer $templateRenderer,
        private SessionInterface $session,
        private readonly HomeDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $queryParams = $request->getQueryParams();

        $loggedUser = $this->db->findUserById($loggedUserId = $this->session->get("userId"));
        if (!$loggedUser->user_id) {
            throw new GenericException(
                __("No user with id %d.", $loggedUserId),
            );
        }
        $myitems = $this->db->findItemsByUser($loggedUserId);
        $shopUsers = $this->db->findUsersShopFor($loggedUserId);
        $noShopUsers = $this->db->findUsersNotShopFor($loggedUserId);

        return $this->templateRenderer->render(
            $response,
            "home/home.html.twig",
            [
                "shopUserId" => (int)$loggedUserId,
                "myitems" => $myitems,
                "shopUsers" => $shopUsers,
                "noShopUsers" => $noShopUsers,
                "queryParams" => $queryParams,
            ],
        );
    }
}
