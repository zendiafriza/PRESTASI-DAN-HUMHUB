<?php

namespace App\Services;

use Illuminate\Http\Request;

class AppSite
{
    public static function current(Request $request): string
    {
        $port = (int) $request->getPort();
        if ($port === 8002) {
            return 'humhub';
        }
        if ($port === 8001) {
            return 'prestasi';
        }
        $mode = config('app.site_mode') ?: env('APP_MODE');
        if (in_array($mode, ['prestasi', 'humhub'], true)) {
            return $mode;
        }
        // Fallback when running on default 8000: honor path prefix or session
        if ($request->is('humhub*') || $request->is('api/humhub*')) {
            return 'humhub';
        }
        return 'prestasi';
    }

    public static function isPrestasi(Request $request): bool
    {
        return self::current($request) === 'prestasi';
    }

    public static function isHumhub(Request $request): bool
    {
        return self::current($request) === 'humhub';
    }
}
