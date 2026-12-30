<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust reverse proxy headers (Cloudflare Tunnel / hosting SSL)
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Gracefully handle HTTP 419 (Page Expired / CSRF token mismatch)
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Token keamanan diperbarui, silakan ulangi tindakan Anda.',
                    'code' => 419,
                    'csrf_token' => csrf_token(),
                ], 419);
            }
            $request->session()->regenerateToken();
            return redirect('/login')->with('status', 'Sesi halaman sebelumnya sudah kedaluwarsa dan telah diperbarui otomatis. Silakan login kembali.');
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'message' => 'Token keamanan diperbarui, silakan ulangi tindakan Anda.',
                        'code' => 419,
                        'csrf_token' => csrf_token(),
                    ], 419);
                }
                return redirect('/login')->with('status', 'Sesi halaman sebelumnya sudah kedaluwarsa dan telah diperbarui otomatis. Silakan login kembali.');
            }
            return null;
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }
            return redirect('/login');
        });
    })->create();
