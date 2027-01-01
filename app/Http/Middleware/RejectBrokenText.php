<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** PostgreSQL can't store a null byte or a broken character, so a request that holds one gets a 400 instead of crashing a query. */
class RejectBrokenText
{
    public function handle(Request $request, Closure $next): Response
    {
        $texts = [rawurldecode($request->path()), ...$request->query->all(), ...$request->request->all()];

        array_walk_recursive($texts, fn ($text) => abort_if(
            is_string($text) && (str_contains($text, "\0") || ! mb_check_encoding($text, 'UTF-8')), 400,
        ));

        return $next($request);
    }
}
