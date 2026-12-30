<?php

namespace App\Application\Perso\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Perso\PersoValidation;
use App\Database\Service\PersoDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;


final readonly class PasswordChange
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly Connection $connection,
        private readonly PersoValidation $persoValidation,
        private readonly PersoDatabaseService $db,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $submitValues = array_map("trim",(array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        try {
            $this->persoValidation->validatePasswordChange($submitValues);
            $user = $this->db->findUserById($loggedUserId = $this->session->get("userId"));
            if (!$user->user_id) {
                throw new GenericException(
                    __("No user with id %d.", $loggedUserId),
                );
            }
            $this->connection->begin();
            $this->setPassword($submitValues["newPassword"]);
            $this->connection->commit();
            $msg = __("Password of user %s has been updated", $user->username);
            $this->connection->notice($msg);
            if (isset($queryParams["redirect"])) {
                return $this->redirectHandler
                            ->redirectToUrl($response, $queryParams["redirect"], []);
            }
            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            "home-page",
                            $queryParams,
                        );
        } catch (ValidationException $ve) {
            $this->connection-rollback();
            return $this->templateRenderer->renderOnValidationError(
                $response,
                "perso/password-change.html.twig",
                $ve,
                [
                    "queryParams" => $queryParams,
                    "preloadValues" => [],
                ],
            );
        } catch (GenericException $ex) {
            $this->connection-rollback();
            $this->logger->warning($ex->getMessage());
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage" => $ex->getMessage(),
            ]);
            return $this->templateRenderer->render(
                $response->withStatus(417),
                "perso/password-change.html.twig",
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection-rollback();
        }
    }
}
