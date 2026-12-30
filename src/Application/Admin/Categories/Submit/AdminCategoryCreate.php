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

final readonly class AdminCategoryCreate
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
    ): ResponseInterface {
        $submitValues = array_map("trim", (array)$request->getParsedBody());
        $queryParams = array_map("trim",$request->getQueryParams());

        try {
            $this->categoryValidation->ValidateCategoryForm($submitValues);
            $category = $this->db->findCategoryByName($submitValues["categoryname"]);
            if ($category->category_id) {
                throw new GenericException(__("Category %s already exist", $submitValues["categoryname"]));
            }
            $this->connection->begin();
            $category = new Category($submitValues);
            $this->db->createCategory($category);
            $this->connection->commit();

            $msg = __("Category %s has been created", $category->categoryname);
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

            if (count($submitValues)) {
                $this->templateRenderer->addAttribute(
                    "preloadValues",
                    array_filter($submitValues),
                );
            }
            return $this->templateRenderer
                        ->render(
                            $response->withStatus(417),
                            "admin/category.html.twig",
                            [
                                "queryParams" => $queryParams,
                            ],
                        );
        } finally {
            $this->connection->rollback();
        }
    }
}
