<?php

namespace App\Application\Admin\Users\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Admin\Users\UserValidation;
use App\Database\Service\AdminUsersDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminUserUpdate
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly Connection $connection,
        private readonly UserValidation $userValidation,
        private readonly AdminUsersDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ): ResponseInterface {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());
        $userId = $args["uid"];

        try {
            $this->userValidation->validateUserForm($submitValues);
            $user = $this->db->findUserById($userId);
            if (!$user->user_id) {
                throw new GenericException(__("No user with id %d.", $userId));
            }

            $this->connection->begin();
            $user->patch($submitValues);
            $this->db->updateUser($user);
            $this->connection->commit();

            $msg = __("Account %s has been updated", $user->username);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);
            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            "admin-users-page",
                        );
        } catch (ValidationException $ve) {
            $this->connection->rollback();
            return $this->templateRenderer->renderOnValidationError(
                $response,
                "admin/user.html.twig",
                $ve,[
                    "queryParams" => $queryParams,
                    "preloadValues" => $submitValues,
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
                "admin/users.html.twig",
                [
                    "queryParams" => $queryParams,
                    "preloadValues" => array_filter($submitValues),
                ],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
