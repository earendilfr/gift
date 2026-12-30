<?php

namespace App\Application\Shop\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Shop\ItemValidation;
use App\Database\Entity\Item;
use App\Database\Service\ShopDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class ShopListItemCreate
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly Connection $connection,
        private readonly ItemValidation $itemValidation,
        private readonly ShopDatabaseService $db,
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
            $this->itemValidation->validateItemForm($submitValues);
            $loggedUser = $this->db->findUserById($loggedUserId = $this->session->get("userId"));
            $shopUser = $this->db->findUserById($shopUserId = $args["uid"]);
            $shopItem = new Item($submitValues);

            if (!$loggedUser->user_id) {
                throw new GenericException(__("No user with id %d.", $loggedUserId));
            } elseif (!$shopUser->user_id) {
                throw new GenericException(__("No user with id %d.", $shopUserId));
            }
            $this->connection->begin();
            #if ($dbg = $this->db->createItem($shopItem)) {
            #    throw new GenericException(__(
            #        "Unable to create item %s for user %s",
            #        $shopItem->description,
            #        $shopUser->fullname,
            #    ));
            #}
            $dbg = $this->db->createItem($shopItem);
            $this->connection->commit();
            $msg = __("You have created the item %s", $shopItem->description);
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
            
        } catch (ValidationException $ve) {
            $this->connection->rollback();
            return $this->templateRenderer->renderOnValidationError(
                $response,
                "shop/item.html.twig",
                $ve,
                [
                    "queryParams" => $queryParams,
                    "preloadValues" => $submitValues,
                    "categories" => $this->db->findAllCategories(),
                ],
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
