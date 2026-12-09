<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * set_time_limit() changes the ini value that FrankenPHP uses to arm every later
 * request in the same worker, so terminate() restores it once the response is sent.
 */
class ExtendExecutionTime
{
    public const SECONDS = 300;

    private const PREVIOUS_LIMIT_ATTRIBUTE = 'extend_execution_time.previous_limit';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::PREVIOUS_LIMIT_ATTRIBUTE, (int) ini_get('max_execution_time'));

        set_time_limit(self::SECONDS);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->attributes->has(self::PREVIOUS_LIMIT_ATTRIBUTE)) {
            return;
        }

        set_time_limit($request->attributes->get(self::PREVIOUS_LIMIT_ATTRIBUTE));
    }
}
