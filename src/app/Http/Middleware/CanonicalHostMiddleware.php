<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CanonicalHostMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower((string) $request->getHost());
        $localHosts = ['localhost', '127.0.0.1', '[::1]'];
        $canonicalHost = 'topictrail.me';

        if (! in_array($host, $localHosts, true)
            && ($host === 'www.topictrail.me'
                || $host === $canonicalHost
                || str_ends_with($host, '.topictrail.me'))
        ) {
            $isHttp = ! $request->isSecure()
                && strcasecmp((string) $request->headers->get('X-Forwarded-Proto', ''), 'https') !== 0;
            $needsCanonicalHost = $host !== $canonicalHost;

            if ($needsCanonicalHost || $isHttp) {
                $query = $request->getQueryString();

                return redirect(
                    'https://'.$canonicalHost.$request->getPathInfo().($query ? '?'.$query : ''),
                    301,
                );
            }
        }

        return $next($request);
    }
}
