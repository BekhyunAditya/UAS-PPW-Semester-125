<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware ForceJsonResponse (Layer Middleware dalam arsitektur MVC).
 *
 * Memaksa seluruh request pada grup route /api/* memiliki header
 * Accept: application/json agar Laravel selalu mengembalikan respons JSON
 * (termasuk saat error validasi 422, autentikasi 401, dan akses 403)
 * sehingga konsisten dan mudah diuji di Postman maupun Fetch API.
 */
class ForceJsonResponse
{
    /**
     * Menambahkan header Accept: application/json sebelum request diteruskan ke Controller.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
