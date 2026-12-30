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

final readonly class AdminFamilyCreate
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
    ): ResponseInterface {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        try {
            $this->familyValidation->ValidateFamilyForm($submitValues);
            $family = $this->db->findFamilyByName($submitValues["familyname"]);
            if ($family->family_id) {
                throw new GenericException(__("Family %s already exist", $submitValues["familyname"]));
            }
            $this->connection->begin();
            $family = new Family($submitValues);
            $this->db->createFamily($family);
            $this->connection->commit();

            $msg = __("Family %s has been created.", $family->familyname);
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

            if (count($submitValues)) {
                $this->templateRenderer->addAttribute(
                    "preloadValues",
                    array_filter($submitValues),
                );
            }
            return $this->templateRenderer->render(
                $response->withStatus(417),
                "admin/family.html.twig",
                ["queryParams" => $queryParams],
            );
        } finally {
            $this->connection->rollback();
        }
    }
}
