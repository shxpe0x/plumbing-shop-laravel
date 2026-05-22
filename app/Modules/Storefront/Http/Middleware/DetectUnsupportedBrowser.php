<?php

declare(strict_types=1);

namespace App\Modules\Storefront\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * DetectUnsupportedBrowser — проверяет User-Agent и при необходимости подмешивает
 * флаг во view (Req 19.4, 19.5).
 *
 * Реализация прагматичная: парсим UA-строку через простые регулярки.
 * Поддерживаемые браузеры: Chrome, Firefox, Edge, Safari, YaBrowser
 * (две последние стабильные мажорные версии каждого).
 */
final class DetectUnsupportedBrowser
{
    /**
     * Минимальные поддерживаемые версии (две последние стабильные на 2026-Q2).
     * Когда понадобится — обновить значения.
     *
     * @var array<string, int>
     */
    private const MIN_VERSIONS = [
        'Chrome'    => 130,
        'Firefox'   => 130,
        'Edge'      => 130,
        'Safari'    => 17,
        'YaBrowser' => 24,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $ua = (string) $request->header('User-Agent', '');
        $unsupported = $this->isUnsupported($ua);

        view()->share('browserUnsupported', $unsupported);

        return $next($request);
    }

    /**
     * @return bool true → браузер вне списка поддерживаемых.
     */
    private function isUnsupported(string $ua): bool
    {
        if ($ua === '') {
            return false; // CLI/health-check не считаем «неподдерживаемым»
        }

        foreach (self::MIN_VERSIONS as $name => $minVersion) {
            $regex = '/'.preg_quote($name, '/').'\/(\d+)/';
            if (preg_match($regex, $ua, $m) === 1) {
                return ((int) $m[1]) < $minVersion;
            }
        }

        // Если ни один поддерживаемый браузер не распознан — считаем UA неизвестным.
        return true;
    }
}
