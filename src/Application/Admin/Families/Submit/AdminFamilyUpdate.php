<?php

namespace App\Application\Admin\Families\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Admin\Families\FamilyValidation;
use App\Database\Entity\Family;
use App\Database\Service\AdminFamiliesDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminFamilyUpdate
{
    public function __construct (
        private RedirectHandler $redirectHandler,
        private TemplateRenderer $templateRenderer,
        private LoggerInterface $logger,
        private SessionManagerInterface $sessionManager,
        private SessionInterface $session,
        private Connection $connection,
        private FamilyValidation $familyValidation,
        private AdminFamiliesDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ): ResponseInterface {
        $submitValues = array_map("trim_recursive", (array)$request->getParsedBody());
        $queryParams = array_map("trim_recursive",$request->getQueryParams());
        $familyId = $args["fid"];

        try {
            $this->familyValidation->ValidateFamilyForm($submitValues);
            $family = $this->db->findFamilyById($familyId);
            if (!$family->family_id) {
                throw new GenericException(__("No family with id %d", $familyId));
            }
            $this->connection->begin();
            $family->patch($submitValues);
            $this->db->updateFamily($family);
            $this->connection->commit();
            
            $msg = __("Family %s has been updated.", $family->familyname);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);

            return $this->redirectHandler
                        ->redirectToRouteName($response, "admin-families-page");
        } catch (ValidationException $ve) {
            $this->connection->rollback();
            return $this->templateRenderer
                        ->renderOnValidationError(
                            $response,
                            "admin/family.html.twig",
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
            return $this->templateRenderer
                        ->render(
                            $response->withStatus(417),
                            "admin/family.html.twig",
                            [
                                "queryParams" => $queryParams,
                                "preloadValues" => array_filter($submitValues),
                            ],
                        );
        } finally {
            $this->connection->rollback();
        }
    }
}
