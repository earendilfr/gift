<?php

namespace App\Application\Admin\GlobalEvents\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Database\Service\AdminGlobalEventsDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminGlobalEventDelete
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly Connection $connection,
        private readonly AdminGlobalEventsDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ): ResponseInterface {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());
        $eventId = $args["eid"];

        try {
            $event = $this->db->findGlobalEventById($eventId);
            if (!$event->event_id) {
                throw new GenericException(__("No event with id %d.", $eventId));
            }

            $this->connection->begin();
            $this->db->deleteEvent($event);
            $this->connection->commit();

            $msg = __("Global event %s has been deleted", $event->description);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);

            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            "admin-global-events-page",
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
                "admin/globalEvents.html.twig",
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
