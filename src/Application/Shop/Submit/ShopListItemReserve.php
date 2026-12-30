<?php

namespace App\Application\Shop\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Database\Entity\User;
use App\Database\Service\ShopDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class ShopListItemReserve
{
    public function __construct (
        private RedirectHandler $redirectHandler,
        private TemplateRenderer $templateRenderer,
        private LoggerInterface $logger,
        private SessionManagerInterface $sessionManager,
        private SessionInterface $session,
        private Connection $connection,
        private ShopDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ): ResponseInterface {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        try {
            $loggedUser = $this->db->findUserById($loggedUserId = $this->session->get("userId"));
            $shopUser = $this->db->findUserById($shopUserId = $args["uid"]);
            $shopItem = $this->db->findItemById($shopItemId = $args["iid"]);
            if (!$loggedUser->user_id) {
                throw new GenericException(__("No user with id %d.", $loggedUserId));
            } elseif (!$shopUser->user_id) {
                throw new GenericException(__("No user with id %d.", $shopUserId));
            } elseif (!$shopItem->item_id) {
                throw new GenericException(__("No item with id %s", $shopItemId));
            }

            $this->connection->begin();
            if (!$this->db->reserveItem($loggedUser, $shopItem)) {
                throw new GenericException(__(
                    "Unable to reserve item %s for %s",
                    $shopItem->description,
                    $shopUser->fullname,
                ));
            }
            $this->connection->commit();
            $msg = __("You have reserve item %s for %s", $shopItem->description, $shopUser->fullname);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);

            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            ($shopUserId !== $loggedUserId) ? "shop-list-page" : "home-page",
                            ["uid" => $shopUserId],
                        );
        } catch (GenericException $ex) {
            $this->connection->rollback();
            $this->logger->error($ex->getMessage());
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage" => $ex->getMessage(),
            ]);
            return $this->templateRenderer->render(
                $response->withStatus(417),
                ($shopUserId !== $loggedUserId) ? "shop/listItems.html.twig" : "home/home.html.twig",
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
