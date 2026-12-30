<?php

namespace App\Application\Admin\GlobalEvents\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Admin\GlobalEvents\GlobalEventValidation;
use App\Database\Entity\Event;
use App\Database\Service\AdminGlobalEventsDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminGlobalEventCreate
{
    public function __construct (
        private RedirectHandler $redirectHandler,
        private TemplateRenderer $templateRenderer,
        private LoggerInterface $logger,
        private SessionManagerInterface $sessionManager,
        private SessionInterface $session,
        private Connection $connection,
        private GlobalEventValidation $globalEventValidation,
        private AdminGlobalEventsDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        try {
            $this->globalEventValidation->ValidateGlobalEventForm($submitValues);
            $event = $this->db->findGlobalEventByDescr($submitValues["description"]);
            if ($event->event_id) {
                throw new GenericException(__("Global Event %s already exist", $submitValues["description"]));
            }
            $this->connection->begin();
            $event = new Event($submitValues);
            $this->db->createEvent($event);
            $this->connection->commit();

            $msg = __("Global Event %s has been created", $event->description);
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
        } catch (ValidationException $ve) {
            $this->connection->rollback();
            return $this->templateRenderer
                        ->renderOnValidationError(
                            $response,
                            "admin/globalEvent.html.twig",
                            $ve,
                            [
                                "queryParams" => $queryParams,
                                "preloadValues" => $submitValues,
                            ],
                        );
        } catch (GenericException $ex) {
            $this->connection->rollback();
            $this->logger->error($ex->getMessage());
            $this->session->setValues([
                "formLevel" => "error",
                "formMessage" => $ex->getMessage(),
            ]);

            if (count($submitValues)) {
                $this->templateRenderer->addAttribute(
                    "preloadValues",
                    array_filter($submitValues),
                );
            }

            return $this->templateRenderer->render(
                $response->withStatus(417),
                "admin/globalEvent.html.twig",
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
