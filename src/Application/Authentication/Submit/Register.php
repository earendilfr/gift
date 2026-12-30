<?php

namespace App\Application\Authentication\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Authentication\RegisterValidation;
use App\Database\Entity\User;
use App\Database\Service\RegisterDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class Register
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly RegisterValidation $validation,
        private readonly Connection $connection,
        private readonly RegisterDatabaseService $db,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $submitValues = array_map("trim_recursive",(array)$request->getParsedBody());
        $queryParams = array_map("trim_recursive",$request->getQueryParams());

        try {
            $this->validation->validateRegisterForm($submitValues);
            if ($this->db->findUserByName($submitValues["username"])?->user_id) {
                throw new GenericException(__("User %s already exist", $submitValues["username"]));
            }
            $this->connection->begin();
            $user = New User($submitValues);
            $user->reinitPassword();
            $user->approved = false;
            $user->user_id = $this->db->createUser($user);
            $families = $this->db->findFamiliesByIds(
                $submitValues["families"],
            );
            $this->db->addUserInFamilies($user, $families);
            $this->connection->commit();

            $msg = __("Account %s has been created", $user->username);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);
            return $this->redirectHandler
                        ->redirectToRouteName($response, "login-page");

        } catch (ValidationException $ve) {
            $this->connection->rollback();
            return $this->templateRenderer->renderOnValidationError(
                $response,
                "authentication/register.html.twig",
                $ve,
                [
                    "queryParams" => $queryParams,
                    "preloadValues" => $submitValues,
                    "families" => $this->db->findAllFamilies(),
                ],
            );
        } catch (GenericException $ex) {
            $this->connection->rollback();
            $this->logger->warning($ex->getMessage());
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage", $ex->getMessage(),
            ]);
            return $this->templateRenderer->render(
                $response->withStatus(417),
                "authentication/register.html.twig",
                [
                    "queryParams" => $queryParams,
                    "families" => $this->db->findAllFamilies(),
                ],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
