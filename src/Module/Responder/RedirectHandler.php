<?php

namespace App\Module\Responder;

use Psr\Http\Message\ResponseInterface;
use Slim\Interfaces\RouteParserInterface;

final readonly class RedirectHandler
{
    public function __construct(
        private RouteParserInterface $routeParser,
    ) {
    }

    public function redirectToUrl(
        ResponseInterface $response,
        string $destination,
        array $queryParams = [],
    ): ResponseInterface {
        if ($queryParams) {
            $destination = sprintf("%s?%s", $destination, http_build_query($queryParams));
        }

        return $response->withStatus(302)
                        ->withHeader("Location", $destination);
    }

    public function redirectToRouteName(
        ResponseInterface $response,
        string $routeName,
        array $data = [],
        array $queryParams = [],
    ): ResponseInterface {
        return $this->redirectToUrl(
            $response,
            $this->routeParser->urlFor($routeName, $data, $queryParams),
            $queryParams,
        );
    }
}
