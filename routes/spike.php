<?php

// SPIKE ONLY (not part of the published repository): shows how Railway's edge and the
// web server pass the forwarding headers on to PHP, to decide the trusted-proxy setup.
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/__spike/headers', function (Request $request) {
    return response()->json([
        'sapi' => PHP_SAPI,
        'secure' => $request->isSecure(),
        'ip' => $request->ip(),
        'url' => url('/'),
        'asset' => asset('favicon.ico'),
        'server' => array_filter([
            'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? null,
            'HTTPS' => $_SERVER['HTTPS'] ?? null,
            'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? null,
            'SERVER_PORT' => $_SERVER['SERVER_PORT'] ?? null,
            'HTTP_X_FORWARDED_PROTO' => $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null,
            'HTTP_X_FORWARDED_FOR' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
            'HTTP_X_FORWARDED_HOST' => $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
            'SERVER_SOFTWARE' => $_SERVER['SERVER_SOFTWARE'] ?? null,
        ]),
    ]);
});
