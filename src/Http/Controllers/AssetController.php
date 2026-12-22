<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Serves the CSS, script and fonts from the package: nothing to publish, never out of date. */
class AssetController
{
    private const FILES = [
        'style' => ['app.css', 'text/css; charset=utf-8'],
        'script' => ['app.js', 'text/javascript; charset=utf-8'],
        'font-sans' => ['geist-latin-var.woff2', 'font/woff2'],
        'font-mono' => ['geist-mono-latin-var.woff2', 'font/woff2'],
        'icon' => ['icon.svg', 'image/svg+xml'],
    ];

    public function __invoke(string $asset): BinaryFileResponse
    {
        abort_unless(isset(self::FILES[$asset]), 404);
        [$file, $type] = self::FILES[$asset];

        return response()->file(self::path($file), [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public static function url(string $asset): string
    {
        return route('pushimo-dashboard.asset', ['asset' => $asset, 'v' => substr((string) md5_file(self::path(self::FILES[$asset][0])), 0, 10)]);
    }

    private static function path(string $file): string
    {
        return \dirname(__DIR__, 3) . '/resources/assets/' . $file;
    }
}
