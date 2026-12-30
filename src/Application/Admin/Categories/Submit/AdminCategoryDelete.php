<?php

namespace App\Application\Admin\Categories\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Database\Service\AdminCategoriesDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminCategoryDelete
{
    public function __construct (
        private readonly RedirectHandler $redirectHandler,
        private readonly TemplateRenderer $templateRenderer,
        private readonly LoggerInterface $logger,
        private readonly SessionManagerInterface $sessionManager,
        private readonly SessionInterface $session,
        private readonly Connection $connection,
        private readonly AdminCategoriesDatabaseService $db,
    ) {
    }

    public function __invoke (
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = [],
    ): ResponseInterface {
        $submitValues = array_map("trim_recursive", (array)$request->getParsedBody());
        $queryParams = array_map("trim_recursive",$request->getQueryParams());
        $categoryId = $args["cid"];

        try {
            $category = $this->db->findCategoryById($categoryId);
            if (!$category->category_id) {
                throw new GenericException(__("No category with id %d", $categoryId));
            }

            $this->connection->begin();
            $this->db->deleteCategory($category);
            $this->connection->commit();

            $msg = __("Category %s has been deleted", $category->categoryname);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);

            return $this->redirectHandler
                        ->redirectToRouteName(
                            $response,
                            "admin-categories-page",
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
                            "admin/categories.html.twig",
                            [
                                "queryParams" => $queryParams,
                            ],
                        );
        } finally {
            $this->connection->rollback();
        }
    }
}
