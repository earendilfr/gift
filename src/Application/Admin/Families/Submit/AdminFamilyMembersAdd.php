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

final readonly class AdminFamilyMembersAdd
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
        $submitValues = trim_recursive((array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());
        $familyId = $args["fid"];

        try {
            $members = [];
            $family = $this->db->findFamilyById($familyId);
            if (!$family->family_id) {
                throw new GenericException(__("No family with this id %d", $familyId));
            }
            foreach ($submitValues["members"] as $memberId) {
                $user = $this->db->findUserbyId($memberId);
                if (!$user->user_id) {
                    throw new GenericException(__("No User with this id %d", $userId));
                }
                $members[] = $user;
            }

            $this->connection->begin();
            $this->db->addUsersInFamily($members, $family, true);
            $this->connection->commit();
            $msg = __("Users have been added and approved in family %s", $family->familyname);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);

            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            "admin-family-members-page",
                            ["id" => $familyId],
                        );
        } catch (ValidationException $ve) {
            $this->connection->rollback();
            return $this->templateRenderer->renderOnValidationError(
                $response,
                "admin/family.members.html.twig",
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
            return $this->templateRenderer->render(
                $response->withStatus(417),
                "admin/family.members.html.twig",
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
