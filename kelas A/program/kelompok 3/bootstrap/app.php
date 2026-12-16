<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Memaksa seluruh request ke /api/* selalu menerima respons JSON
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);

        // Mendaftarkan alias middleware RBAC untuk digunakan di web.php & api.php
        $middleware->alias([
            'role' => CheckRole::class,
        ]);

        // Guest pada route Web diarahkan ke halaman login; untuk API biarkan 401 JSON
        $middleware->redirectGuestsTo(function (Request $request): ?string {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Seluruh exception pada /api/* wajib dirender sebagai JSON
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        // 422 Validation Error konsisten untuk REST API
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validasi data gagal. Periksa kembali input Anda.',
                    'errors' => $e->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        });

        // 401 Unauthenticated konsisten untuk REST API (token kosong / tidak valid)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthenticated. Silakan login dan sertakan Bearer Token yang valid.',
                    'errors' => null,
                ], Response::HTTP_UNAUTHORIZED);
            }
        });

        // 403 Forbidden konsisten untuk REST API
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage() ?: 'Akses ditolak.',
                    'errors' => null,
                ], Response::HTTP_FORBIDDEN);
            }
        });

        // 404 Not Found (termasuk ModelNotFoundException) konsisten untuk REST API
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data atau endpoint yang diminta tidak ditemukan.',
                    'errors' => null,
                ], Response::HTTP_NOT_FOUND);
            }
        });

        // 405 Method Not Allowed konsisten untuk REST API
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Metode HTTP tidak diizinkan untuk endpoint ini.',
                    'errors' => null,
                ], Response::HTTP_METHOD_NOT_ALLOWED);
            }
        });
    })->create();
