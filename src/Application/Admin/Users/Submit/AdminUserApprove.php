<?php

namespace App\Application\Admin\Users\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

use App\Database\Entity\User;
use App\Database\Service\AdminUsersDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Mail\Mailer;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminUserApprove
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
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
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());
        $userId = $args["uid"];

        try {
            $user = $this->db->findUserById($userId);
            if (!$user) {
                throw new GenericException(__("No user with id %d.", $userId));
            } elseif ($user->approved) {
                throw new GenericException(
                    __("User %s is already approved.", $user->username),
                );
            }

            $this->connection->begin();
            $user->approved = true;
            $newPassword = $user->reinitPassword();
            if (!$this->db->updateUser($user)) {
                throw new GenericException(
                    __("Unable to approve user %s. Check with your admin.", $user->username),
                );
            }
            $this->connection->commit();

            # We validate if the user has an email and, in this case,
            # we send an email with the new password to the user
            $email = new Email()
                ->subject(__("Gift Registry account approved"))
                ->text($this->mailer->getMessageFromTemplate(
                    "email/approve-account.email",
                    [ "username" => $user->username, "password" => $newPassword ],
                ))
                ->to(new Address($user->email, $user->fullname));
            if (!$this->mailer->send($email)) {
                throw new GenericException(
                    __("Unable to send the new password to %s(%s).", $user->username, $user->email),
                );
            }

            $msg = __("User %s has been approved and password sent to user", $user->username);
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
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
