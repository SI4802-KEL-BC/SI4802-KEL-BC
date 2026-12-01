<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Alat bantu demo/pengujian (mis. simulator tong): di APP_ENV=production halamannya dianggap tidak ada (404). */
class HanyaSelainProduksi
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(app()->isProduction(), 404);

        return $next($request);
    }
}
