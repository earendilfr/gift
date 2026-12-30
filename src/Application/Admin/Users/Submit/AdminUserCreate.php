<?php

namespace App\Application\Admin\Users\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Admin\Users\UserValidation;
use App\Database\Entity\User;
use App\Database\Service\AdminUsersDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminUserCreate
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
    ): ResponseInterface {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        try {
            $this->userValidation->validateUserForm($submitValues);
            if ($this->db->findUserByName($submitValues["username"])?->user_id) {
                throw new GenericException(__("User %s already exist", $submitValues["username"]));
            }

            $this->connection->begin();
            $user = new User($submitValues);
            $user->reinitPassword();
            $this->db->createUser($user);
            $this->connection->commit();

            $msg = __("Account %s has been created and approved", $user->username);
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
                $ve,
                [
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
                "admin/user.html.twig",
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
