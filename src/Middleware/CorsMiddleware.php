<?php
declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * CORS for the WordPress shell. Browsers send the Origin header on
 * cross-site fetch/XHR; we echo it back if it's in the allowlist and
 * grant credentials. Preflight (OPTIONS) gets a short-circuit 204.
 */
class CorsMiddleware implements MiddlewareInterface
{
    private const ALLOWED_ORIGINS = [
        'https://staging.hearandsee.com.au',
        'https://hearandsee.com.au',
        // Add prod / additional WP origins here once known.
    ];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $origin = $request->getHeaderLine('Origin');
        $allow  = in_array($origin, self::ALLOWED_ORIGINS, true);

        // Preflight: respond before the handler runs.
        if ($request->getMethod() === 'OPTIONS') {
            $response = new \Cake\Http\Response(['status' => 204]);
            return $this->withCorsHeaders($response, $origin, $allow);
        }

        $response = $handler->handle($request);
        return $this->withCorsHeaders($response, $origin, $allow);
    }

    private function withCorsHeaders(ResponseInterface $response, string $origin, bool $allow): ResponseInterface
    {
        if (!$allow) {
            return $response;
        }
        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Credentials', 'true')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With')
            ->withHeader('Access-Control-Max-Age', '600')
            ->withHeader('Vary', 'Origin');
    }
}
