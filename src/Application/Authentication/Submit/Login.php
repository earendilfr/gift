<?php

namespace App\Application\Authentication\Submit;

use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Authentication\LoginValidation;
use App\Database\Service\LoginDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class Login
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly LoginValidation $loginValidation,
        private readonly LoginDatabaseService $db,
    ) {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $submitValues = array_map("trim",(array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        try {
            $this->loginValidation->validateLogin($submitValues);
            $user = $this->db
                         ->authenticate(
                             $submitValues["username"],
                             $submitValues["password"],
                         );
            $this->sessionManager->destroy();
            $this->sessionManager->start();
            $this->sessionManager->regenerateId();
            $this->logger->debug(sprintf("[Login] %d | %s | %s", $user->user_id, $user->username, $user->need_password_change));
            $this->session->set("userId", $user->user_id);
            if (isset($queryParams["redirect"])) {
                return $this->redirectHandler
                            ->redirectToUrl(
                                $response,
                                $queryParams["redirect"],
                                [],
                            );
            }
            return $this->redirectHandler
                        ->redirectToRouteName($response, "home-page", $queryParams);
        } catch (ValidationException $ve) {
            return $this->templateRenderer->renderOnValidationError(
                $response,
                "authentication/login.html.twig",
                $ve,
                [
                    "queryParams" => $queryParams,
                    "preloadValues" => [ "username" => $submitValues["username"] ],
                ],
            );
        } catch (GenericException $ex) {
            $this->logger->warning($ex->getMessage());
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage" => $ex->getMessage(),
            ]);
            return $this->templateRenderer->render(
                $response->withStatus(401),
                "authentication/login.html.twig",
                [
                    "queryParams" => $queryParams,
                    "preloadValues" => ["username" => $submitValues["username"] ?? null],
                ],
            );
        }
    }
}
