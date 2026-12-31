<?php

namespace App\Application\Middleware;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;

use App\Database\Service\MiddlewareDatabaseService;

final class TwigCustomMiddleware implements MiddlewareInterface
{
    public function __construct (
        private readonly Twig $twig,
        private readonly SessionInterface $session,
        private readonly MiddlewareDatabaseService $db,
    ) {
    }

    public function process (
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {

        $attributes = [
            "uri" => $request->getUri(),
            "currentRouteName" => RouteContext::fromRequest($request)->getRoute()?->getName(),
        ];
        $loggedUserId = $this->session->get("userId");
        if ($loggedUserId) {
            $user = $this->db->findUserById($loggedUserId);
            if ($user->approved) {
                $attributes = array_merge(
                    $attributes,
                    [
                        "loggedUserId" => (int)$loggedUserId,
                        "loggedUsername" => $user->username,
                        "isAdmin" => $user->admin,
                    ],
                );
            }
        }
        
        foreach($attributes as $key => $value) {
            $this->twig->offsetSet($key, $value);
        }
        return $handler->handle($request);
    }
}
