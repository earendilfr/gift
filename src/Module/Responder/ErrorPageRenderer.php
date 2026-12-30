<?php

namespace App\Module\Responder;

use Slim\Views\Twig;
use SlimErrorRenderer\Interfaces\ProdErrorPageRendererInterface;

final readonly class ErrorPageRenderer implements ProdErrorPageRendererInterface
{
    public function __construct (
        private Twig $twig,
    ) {
    }

    public function renderHtmlProdErrorPage(
        int $statusCode,
        ?string $safeExceptionMessage,
        ?string $errorReportEmailAddress = "",
    ) {
        return $this->twig->fetch(
            "error/error-page.html.twig",
            [
                "statusCode" => $statusCode,
                "exceptionMessage" => $safeExceptionMessage,
                "errorReportEmailAddress" => $errorReportEmailAddress,
            ],
        );
    }
}
