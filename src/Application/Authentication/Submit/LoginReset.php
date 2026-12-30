<?php

namespace App\Application\Authentication\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

use App\Application\Authentication\LoginValidation;
use App\Database\Service\LoginDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Mail\Mailer;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class LoginReset
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly Connection $connection,
        private readonly Mailer $mailer,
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
            if (($user = $this->db->findUserByName($submitValues["inputreset"]))->user_id) {
                $newPassword = $user->reinitPassword();
                $this->connection->begin();
                if (!$this->db->updateUser($user)) {
                    throw new GenericException(
                        __("Unable to reset the password for user %s", $user->username),
                    );
                }
                $this->connection->commit();

                $email = new Email()
                    ->subject(__("Gift Registry account approved"))
                    ->text($this->mailer->getMessageFromTemplate(
                        "email/resset-password.email",
                        [ "username" => $user->username, "password" => $newPassword ],
                    ))
                    ->to(new Address($user->email, $user->fullname));
                if (!$this->mailer->send($email)) {
                    throw new GenericException(
                        __("Unable to send the new password to %s(%s).", $user->username, $user->email),
                    );
                }
                $this->logger->notice(
                    __("User %s has reset this password", $user->username),
                );
            }
        } catch (GenericException $ex) {
            $this->logger->error($ex->getMessage()); 
        } finally {
            $this->connection->rollback();
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => __(
                    "The password reset has been sent for the user %s if an account exist for this username", 
                    $submitValues["inputreset"]
                ),
            ]);
            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            "login-page",
                        );
        }
    }
}
