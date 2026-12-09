<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    /**
     * Menambahkan header anti-cache pada respons halaman HTML (GET/HEAD)
     * agar flash notifikasi sekali pakai dan form create tidak dipulihkan dari bfcache browser.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        $isHtmlResponse = $response instanceof HttpResponse
            && ! $response->isRedirection()
            && ($contentType === '' || str_contains($contentType, 'text/html'));

        if ($isHtmlResponse) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
