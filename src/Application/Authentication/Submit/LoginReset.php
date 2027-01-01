<?php

namespace App\Application\Authentication\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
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

        try {
            $user = $this->db->findUserByName($submitValues["inputreset"]);
            if ($user->user_id) {
                $newPassword = $user->reinitPassword();
                $this->connection->begin();
                if (!$this->db->updateUser($user)) {
                    throw new GenericException(
                        __("Unable to reset the password for user %s", $user->username),
                    );
                }

                $email = new Email()
                    ->subject(__("Gift - Password reset required"))
                    ->text($this->mailer->getMessageFromTemplate(
                        "email/password-reset.email",
                        [
                            "username" => $user->username,
                            "password" => $newPassword,
                        ],
                    ))
                    ->to(new Address($user->email, $user->fullname));
                if (!$this->mailer->send($email)) {
                    throw new GenericException(__(
                        "Unable to send the new password to %s(%s).",
                        $user->username,
                        $user->email,
                    ));
                }
                $this->connection->commit();
                $this->logger->notice(
                    __("User %s has reset this password", $user->username),
                );
            }
        } catch (GenericException | TransportExceptionInterface $ex) {
            $this->connection->rollback();
            $this->logger->error($ex->getMessage());
        } finally {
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
