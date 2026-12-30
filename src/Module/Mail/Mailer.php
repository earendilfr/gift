<?php

namespace App\Module\Mail;

use Psr\Log\LoggerInterface;
use Slim\Views\Twig;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

use App\Module\Setting\Settings;

final readonly class Mailer
{
    public function __construct (
        private Settings $settings,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private Twig $twig,
    ) {
    }

    public function getMessageFromTemplate(
        string $templatePath,
        array $templateData,
    ) {
        return $this->twig->fetch($templatePath, $templateData);
    }

    public function send(Email $email): bool {
        try {
            $smtpSettings = $this->settings->smtp;
            $email = $email->from($smtpSettings["from"])
                       ->replyTo($smtpSettings["reply_to"]);
            $this->mailer->send($email);
            $this->logger->notice(sprintf(
                "Email send to %s for \"%s\"",
                $email->getTo()[0]->getAddress(),
                $email->getSubject() ?? "",
            ));
            return true;
        } catch (TransportExceptionInterface $e) {
            $this->logger->warning(sprintf(
                "Error to send email: \"%s\"",
                $e
            ));
            return false;
        } 
    }
}
