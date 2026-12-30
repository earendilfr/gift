<?php

namespace App\Module\Responder;

use Odan\Session\SessionInterface;
use Odan\Session\SessionManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\Views\Twig;

use Psr\Log\LoggerInterface;

use App\Module\Exception\ValidationException;

final readonly class TemplateRenderer
{
    public function __construct (
        private readonly Twig $twig,
        private readonly SessionInterface $session,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function addAttribute(
        string $key,
        mixed $value,
    ): void {
        $this->twig->offsetSet($key, $value);
    }

    public function render (
        ResponseInterface $response,
        string $template,
        array $data = [],
    ): ResponseInterface {
        if ($this->session->has("formMessage")) {
            $this->addAttribute("formMessage", $this->session->get("formMessage"));
            $this->session->delete("formMessage");
        }
        if ($this->session->has("formLevel")) {
            $this->addAttribute("formLevel", $this->session->get("formLevel"));
            $this->session->delete("formLevel");
        }

        return $this->twig->render($response, $template, $data);
    }

    public function renderOnValidationError (
        ResponseInterface $response,
        string $template,
        ValidationException $validationException,
        array $data = [],
        #array $queryParams = [],
        #?array $preloadValues = null,
        #?array $data = null,
    ) {

        #$this->twig->offsetSet("preloadValues", $preloadValues);
        $this->addAttribute("validation", $validationException->validationErrors);
        $this->addAttribute("formLevel", "error");
        #$this->twig->offsetSet("queryParams", $queryParams);

        return $this->render(
            $response->withStatus(422),
            $template,
            $data,
        );
    }
}
