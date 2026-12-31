<?php

namespace App\Application\Authentication\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Authentication\PasswordValidation;
use App\Database\Service\PersoDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class PasswordChangeSubmit
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
          private readonly TemplateRenderer $templateRenderer,
          private readonly LoggerInterface $logger,
          private readonly SessionInterface $session,
          private readonly Connection $connection,
          private readonly PasswordValidation $validation,
          private readonly PersoDatabaseService $db,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $submitValues = array_map("trim",(array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());
        $userId = $submitValues["user_id"];

        try {
            $this->validation->validateNewPassword($submitValues);
            $user = $this->db->findUserById($userId);
            if (!$user->user_id) {
                throw new GenericException(__("No user with id %d.", $userId));
            }
            $this->connection->begin();
            $user->password = $submitValues["newpassword"];
            $user->need_password_change = false;
            $this->db->updateUser($user);
            $this->connection->commit();

            $msg = __("Password has been updated for user %s", $user->username);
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
        } catch (ValidationException $ve) {
            $this->connection?->rollback();
            return $this->templateRenderer
                        ->renderOnValidationError(
                            $response,
                            "authentication/password-change.html.twig",
                            $ve,
                            [
                                "userId" => $submitValues->user_id,
                                "queryParams" => $queryParams,
                                "preloadValues" => $submitValues,
                            ],
                        );
        } catch (GenericException $ex) {
            $this->connection?->rollback();
            $this->logger->warning($ex->getMessage());
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage", $ex->getMessage(),
            ]);
            return $this->templateRenderer->render(
                $response->withStatus(417),
                "authentication/password-change.html.twig",
                [
                    "queryParams" => $queryParams,
                ],
            );
        } finally {
            $this->connection?->rollback();
        } 
    }
}
