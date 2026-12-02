<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Demande aux moteurs de recherche de n'indexer, suivre ni archiver aucune page. */
class SansIndexation
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);
        $reponse->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet');

        return $reponse;
    }
}
