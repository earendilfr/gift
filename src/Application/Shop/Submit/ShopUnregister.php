<?php

namespace App\Application\Shop\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Database\Entity\User;
use App\Database\Service\HomeDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class ShopUnregister
{
    public function __construct (
        private RedirectHandler $redirectHandler,
        private TemplateRenderer $templateRenderer,
        private LoggerInterface $logger,
        private SessionManagerInterface $sessionManager,
        private SessionInterface $session,
        private Connection $connection,
        private HomeDatabaseService $db,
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
            if (!$loggedUser->user_id) {
                throw new GenericException(__("No user with id %d.", $loggedUserId));
            } elseif (!$shopUser->user_id) {
                throw new GenericException(__("No user with id %d.", $shopUserId));
            }

            $this->connection->begin();
            if ($this->db->UnregisterShopFor($loggedUser, $shopUser)) {
                throw new GenericException(
                    __("Unable to unregister to shop for %s", $shopUser->fullname),
                );
            }
            $this->connection->commit();
            $msg = __("You didn't shop anymore for user %s", $shopUser->fullname);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);

            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            "home-page",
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
                "home/home.html.twig",
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
