<?php

namespace App\Application\Admin\Categories\Submit;

use Cake\Database\Connection;
use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

use App\Application\Admin\Categories\CategoryValidation;
use App\Database\Entity\Category;
use App\Database\Service\AdminCategoriesDatabaseService;
use App\Module\Exception\GenericException;
use App\Module\Exception\ValidationException;
use App\Module\Responder\RedirectHandler;
use App\Module\Responder\TemplateRenderer;

final readonly class AdminCategoryUpdate
{
    public function __construct (
        private RedirectHandler $redirectHandler,
        private TemplateRenderer $templateRenderer,
        private LoggerInterface $logger,
        private SessionManagerInterface $sessionManager,
        private SessionInterface $session,
        private Connection $connection,
        private CategoryValidation $categoryValidation,
        private AdminCategoriesDatabaseService $db,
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
            $this->categoryValidation->ValidateCategoryForm($submitValues);
            $category = $this->db->findCategoryById($categoryId);
            if (!$category->category_id) {
                throw new GenericException(__("No category with id %d", $categoryId));
            }

            $this->connection->begin();
            $category->patch($submitValues);
            $this->db->updateCategory($category);
            $this->connection->commit();

            $msg = __("Category %s has been updated", $category->categoryname);
            $this->logger->notice($msg);
            $this->session->setValues([
                "formLevel" => "info",
                "formMessage" => $msg,
            ]);

            return $this->redirectHandler
                        ->redirectToRouteName($response, "admin-categories-page");
        } catch (ValidationException $ve) {
            $this->connection->rollback();
            return $this->templateRenderer
                        ->renderOnValidationError(
                            $response,
                            "admin/category.html.twig",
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
                            "admin/category.html.twig",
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
