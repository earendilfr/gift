<?php

namespace App\Application\Admin\Users\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

use App\Database\Service\AdminUsersDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Mail\Mailer;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminUserResetPassword
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionInterface $session,
        private readonly Connection $connection,
        private readonly Mailer $mailer,
        private readonly AdminUsersDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ): ResponseInterface {
        $queryParams = array_map("trim",$request->getQueryParams());
        $userId = $args["uid"];

        try {
            $user = $this->db->findUserById($userId);
            if (!$user) {
                throw new GenericException(__("No user with id %d.", $userId));
            } elseif(!$user->approved) {
                throw new GenericException(
                    __("User %s(%d) is not approved.", $user->username, $user->id),
                );
            }

            $this->connection->begin();
            $newPassword = $user->reinitPassword();
            if ($this->db->updateUser($user)) {
                throw new GenericException(__(
                    "Unable to reset the password for user %s",
                    $user->username,
                ));
            }

            $email = new Email()
                ->subject(__("Gift - Password reset required"))
                ->text($this->mailer->getMessageFromTemplate(
                    "email/password-reset.email",
                    [ "password" => $newPassword ],
                ))
                ->to(new Address($user->email, $user->fullname));            

            if (!$this->mailer->send($email)) {
                throw new GenericException(
                    __("Unable to send the new password to user(%s)", $user->username, $user->email),
                );
            }
            $this->connection->commit();

            $msg = __("Password of user %s has been reset and sent by email", $user->username);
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
        } catch (GenericException | TransportExceptionInterface $ex) {
            $this->connection->rollback();
            $this->logger->error($ex->getMessage());
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage" => $ex->getMessage(),
            ]);
            return $this->templateRenderer->render(
                $response->withStatus(417),
                "admin/users.html.twig",
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
