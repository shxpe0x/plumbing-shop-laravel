<?php

declare(strict_types=1);

namespace Database\Seeders\Helpers;

/**
 * SeedImageGenerator — детерминированный генератор плейсхолдеров для сидов.
 *
 * Используется как fallback, когда живое фото скачать не удалось.
 * Создаёт читаемую заглушку: градиент по категории + крупная иконка
 * сантехники из векторных примитивов GD + краткая подпись (только ASCII,
 * чтобы избежать «крокозябр» от шрифта Latin-1).
 */
final class SeedImageGenerator
{
    /**
     * Палитра по категориям + ключевая надпись (всё в ASCII, потому что
     * встроенный GD-шрифт не умеет UTF-8).
     *
     * @var array<string, array{bg: array{int,int,int}, fg: array{int,int,int}, accent: array{int,int,int}, label: string, icon: string}>
     */
    private const PALETTE = [
        'смесители'  => ['bg' => [0xE8, 0xF1, 0xF7], 'fg' => [0x1F, 0x4E, 0x79], 'accent' => [0xC7, 0xDC, 0xEB], 'label' => 'FAUCET',     'icon' => 'faucet'],
        'раковины'   => ['bg' => [0xF5, 0xF5, 0xF0], 'fg' => [0x4F, 0x4F, 0x4F], 'accent' => [0xD9, 0xD9, 0xD3], 'label' => 'SINK',       'icon' => 'sink'],
        'унитазы'    => ['bg' => [0xFA, 0xFA, 0xFA], 'fg' => [0x33, 0x33, 0x33], 'accent' => [0xDD, 0xDD, 0xDD], 'label' => 'TOILET',     'icon' => 'toilet'],
        'душевые'    => ['bg' => [0xE0, 0xEE, 0xF7], 'fg' => [0x10, 0x4E, 0x8B], 'accent' => [0xBE, 0xD9, 0xEB], 'label' => 'SHOWER',     'icon' => 'shower'],
        'ванны'      => ['bg' => [0xFF, 0xF8, 0xF0], 'fg' => [0x8B, 0x57, 0x1B], 'accent' => [0xEC, 0xDC, 0xC2], 'label' => 'BATHTUB',    'icon' => 'bathtub'],
        'сифоны'     => ['bg' => [0xEA, 0xEA, 0xEA], 'fg' => [0x44, 0x44, 0x44], 'accent' => [0xCF, 0xCF, 0xCF], 'label' => 'SIPHON',     'icon' => 'pipe'],
        'подводки'   => ['bg' => [0xF0, 0xE6, 0xD2], 'fg' => [0x6B, 0x47, 0x26], 'accent' => [0xDD, 0xC9, 0xA6], 'label' => 'HOSE',       'icon' => 'pipe'],
        'аксессуары' => ['bg' => [0xF0, 0xF8, 0xE6], 'fg' => [0x46, 0x6B, 0x26], 'accent' => [0xCF, 0xE3, 0xA8], 'label' => 'ACCESSORY',  'icon' => 'ring'],
        'banner'     => ['bg' => [0x1F, 0x29, 0x37], 'fg' => [0xFF, 0xC1, 0x07], 'accent' => [0x39, 0x4B, 0x5E], 'label' => 'PLUMBING SHOP', 'icon' => 'faucet'],
        'blog'       => ['bg' => [0xF7, 0xF1, 0xE8], 'fg' => [0x2E, 0x2E, 0x2E], 'accent' => [0xDF, 0xD3, 0xC1], 'label' => 'BLOG',       'icon' => 'pen'],
    ];

    /**
     * Алиасы для slug-ов категорий, которые приходят в snake-кейсе или
     * на латинице (после cocur/slugify).
     *
     * @var array<string, string>
     */
    private const SLUG_ALIASES = [
        'dushevye-sistemy' => 'душевые',
        'душевые-sistemy'  => 'душевые',
        'душевые-системы'  => 'душевые',
        'для-кухни'        => 'смесители',
        'для-ванны'        => 'смесители',
        'для-душа'         => 'смесители',
    ];

    public function generateProduct(string $absolutePath, string $categoryKey, string $title, int $seed): void
    {
        $palette = $this->resolvePalette($categoryKey);
        $this->ensureDir(\dirname($absolutePath));
        $this->writeImage($absolutePath, 800, 800, $palette, $seed);
    }

    public function generateBanner(string $absolutePath, string $title, int $seed): void
    {
        $palette = self::PALETTE['banner'];
        $this->ensureDir(\dirname($absolutePath));
        $this->writeImage($absolutePath, 1600, 600, $palette, $seed);
    }

    public function generateBlog(string $absolutePath, string $title, int $seed): void
    {
        $palette = self::PALETTE['blog'];
        $this->ensureDir(\dirname($absolutePath));
        $this->writeImage($absolutePath, 1280, 720, $palette, $seed);
    }

    public function generateCategory(string $absolutePath, string $categoryKey, string $title, int $seed): void
    {
        $palette = $this->resolvePalette($categoryKey);
        $this->ensureDir(\dirname($absolutePath));
        $this->writeImage($absolutePath, 1024, 768, $palette, $seed);
    }

    public function generate(string $absoluteDir, string $key, string $title, int $seed): string
    {
        $filename = \sprintf('seed-%s-%d.jpg', $key, $seed);
        $absolutePath = $absoluteDir.\DIRECTORY_SEPARATOR.$filename;
        $this->generateProduct($absolutePath, $key, $title, $seed);

        return $filename;
    }

    /**
     * @param  array{bg: array{int,int,int}, fg: array{int,int,int}, accent: array{int,int,int}, label: string, icon: string}  $palette
     */
    private function writeImage(string $path, int $width, int $height, array $palette, int $seed): void
    {
        if (\extension_loaded('gd') && \function_exists('imagecreatetruecolor')) {
            $this->writeJpeg($path, $width, $height, $palette, $seed);

            return;
        }

        \file_put_contents($path, $this->buildSvg($width, $height, $palette));
    }

    /**
     * @param  array{bg: array{int,int,int}, fg: array{int,int,int}, accent: array{int,int,int}, label: string, icon: string}  $palette
     */
    private function writeJpeg(string $path, int $width, int $height, array $palette, int $seed): void
    {
        $img = \imagecreatetruecolor($width, $height);

        // Простой вертикальный градиент: от bg сверху чуть к bg-1.5*shade снизу.
        for ($y = 0; $y < $height; $y++) {
            $t = $y / \max(1, $height - 1);
            $r = (int) ($palette['bg'][0] + ($palette['accent'][0] - $palette['bg'][0]) * $t * 0.55);
            $g = (int) ($palette['bg'][1] + ($palette['accent'][1] - $palette['bg'][1]) * $t * 0.55);
            $b = (int) ($palette['bg'][2] + ($palette['accent'][2] - $palette['bg'][2]) * $t * 0.55);
            $line = \imagecolorallocate($img, $this->clamp($r), $this->clamp($g), $this->clamp($b));
            \imageline($img, 0, $y, $width, $y, $line);
        }

        $fg = \imagecolorallocate($img, $palette['fg'][0], $palette['fg'][1], $palette['fg'][2]);
        $white = \imagecolorallocate($img, 255, 255, 255);
        $shadow = \imagecolorallocatealpha($img, 0, 0, 0, 110);

        // Большая монохромная плашка-карта (центральная), чтобы иконка читалась.
        $cardW = (int) ($width * 0.62);
        $cardH = (int) ($height * 0.62);
        $cardX = (int) (($width - $cardW) / 2);
        $cardY = (int) (($height - $cardH) / 2 - $height * 0.04);
        $this->drawRoundedRect($img, $cardX + 4, $cardY + 6, $cardX + $cardW + 4, $cardY + $cardH + 6, 32, $shadow);
        $this->drawRoundedRect($img, $cardX, $cardY, $cardX + $cardW, $cardY + $cardH, 32, $white);

        // Сама иконка по центру плашки.
        $iconCx = (int) ($cardX + $cardW / 2);
        $iconCy = (int) ($cardY + $cardH / 2);
        $iconSize = (int) (\min($cardW, $cardH) * 0.62);
        $this->drawIcon($img, $palette['icon'], $iconCx, $iconCy, $iconSize, $fg);

        // Подпись внизу: PLUMBING SHOP * LABEL — только ASCII, без cyrillic.
        $label = $palette['label'];
        $tag = 'PLUMBING SHOP * '.$label;
        $fontSize = $width >= 1200 ? 5 : 4;
        $textWidth = \imagefontwidth($fontSize) * \strlen($tag);
        $textHeight = \imagefontheight($fontSize);
        $padX = 18;
        $padY = 10;
        $plateX = (int) (($width - $textWidth - $padX * 2) / 2);
        $plateY = $cardY + $cardH + (int) ($height * 0.04);

        if ($plateY + $textHeight + $padY * 2 > $height - 20) {
            $plateY = $height - 20 - $textHeight - $padY * 2;
        }

        $plate = \imagecolorallocate($img, $palette['fg'][0], $palette['fg'][1], $palette['fg'][2]);
        $this->drawRoundedRect(
            $img,
            \max(0, $plateX),
            $plateY,
            \min($width, $plateX + $textWidth + $padX * 2),
            $plateY + $textHeight + $padY * 2,
            14,
            $plate,
        );
        \imagestring(
            $img,
            $fontSize,
            (int) (($width - $textWidth) / 2),
            $plateY + $padY,
            $tag,
            $white,
        );

        \imagejpeg($img, $path, 86);
        \imagedestroy($img);
    }

    /**
     * Векторные иконки сантехники для GD: крупно, читаемо.
     */
    private function drawIcon(\GdImage $img, string $icon, int $cx, int $cy, int $size, int $color): void
    {
        $half = (int) ($size / 2);

        switch ($icon) {
            case 'faucet':
                // Корпус + излив + ручка.
                $bodyT = $cy - (int) ($half * 0.5);
                $bodyB = $cy + (int) ($half * 0.6);
                \imagefilledrectangle($img, $cx - 16, $bodyT, $cx + 16, $bodyB, $color);
                \imagefilledrectangle($img, $cx - $half, $bodyT - 12, $cx - 16, $bodyT, $color);
                \imagefilledrectangle($img, $cx - $half - 6, $bodyT - 30, $cx - $half + 6, $bodyT - 8, $color);
                \imagefilledellipse($img, $cx - $half, $bodyT - 32, 22, 22, $color);
                \imagefilledrectangle($img, $cx + 16, $cy - 8, $cx + (int) ($half * 0.85), $cy + 8, $color);
                \imagefilledrectangle($img, $cx + (int) ($half * 0.7), $cy + 8, $cx + (int) ($half * 0.85), $bodyB, $color);
                \imagefilledrectangle($img, $cx - 24, $bodyB, $cx + 24, $bodyB + 14, $color);
                break;

            case 'sink':
                // Раковина-овал с краном.
                \imagefilledellipse($img, $cx, $cy + 20, $size, (int) ($size * 0.55), $color);
                \imagefilledellipse($img, $cx, $cy + 18, $size - 30, (int) (($size - 30) * 0.55), 0xFFFFFF);
                \imagefilledrectangle($img, $cx - 6, $cy - $half + 30, $cx + 6, $cy + 8, $color);
                \imagefilledrectangle($img, $cx - 26, $cy - $half + 20, $cx + 26, $cy - $half + 36, $color);
                break;

            case 'toilet':
                // Прямоугольная чаша + бачок.
                \imagefilledrectangle($img, $cx - $half + 30, $cy - $half + 8, $cx + $half - 30, $cy - 8, $color); // бачок
                \imagefilledellipse($img, $cx, $cy + 20, $size, (int) ($size * 0.6), $color);                     // чаша
                \imagefilledellipse($img, $cx, $cy + 18, $size - 28, (int) (($size - 28) * 0.6), 0xFFFFFF);       // вода
                \imagefilledrectangle($img, $cx - 30, $cy + $half - 6, $cx + 30, $cy + $half + 8, $color);        // основание
                break;

            case 'shower':
                // Лейка + струи + штанга.
                \imagefilledellipse($img, $cx, $cy - 20, (int) ($size * 0.85), 30, $color);
                \imagefilledrectangle($img, $cx + (int) ($half * 0.55), $cy - $half - 10, $cx + (int) ($half * 0.55) + 10, $cy - 20, $color);
                \imagefilledrectangle($img, $cx + (int) ($half * 0.55) + 10, $cy - $half - 18, $cx + $half - 10, $cy - $half - 10, $color);
                for ($i = -3; $i <= 3; $i++) {
                    $x = $cx + $i * 22;
                    \imagefilledrectangle($img, $x - 3, $cy - 4, $x + 3, $cy + 60, $color);
                }
                break;

            case 'bathtub':
                // Ванна-овал с ножками.
                \imagefilledrectangle($img, $cx - $half, $cy, $cx + $half, $cy + 50, $color);
                \imagefilledellipse($img, $cx - $half, $cy + 25, 50, 50, $color);
                \imagefilledellipse($img, $cx + $half, $cy + 25, 50, 50, $color);
                \imagefilledrectangle($img, $cx - $half + 8, $cy + 8, $cx + $half - 8, $cy + 42, 0xFFFFFF);
                \imagefilledrectangle($img, $cx - $half + 6, $cy + 50, $cx - $half + 16, $cy + 64, $color);
                \imagefilledrectangle($img, $cx + $half - 16, $cy + 50, $cx + $half - 6, $cy + 64, $color);
                break;

            case 'pipe':
                // Изогнутая труба.
                \imagesetthickness($img, 18);
                \imagearc($img, $cx, $cy, $size, $size, 180, 360, $color);
                \imagefilledrectangle($img, $cx - $half - 9, $cy, $cx - $half + 9, $cy + 70, $color);
                \imagefilledrectangle($img, $cx + $half - 9, $cy, $cx + $half + 9, $cy + 70, $color);
                \imagesetthickness($img, 1);
                break;

            case 'ring':
                \imagesetthickness($img, 24);
                \imageellipse($img, $cx, $cy, $size, $size, $color);
                \imagesetthickness($img, 1);
                break;

            case 'pen':
                // Перо/блог.
                \imagefilledpolygon($img, [
                    $cx - $half + 20, $cy + $half - 20,
                    $cx + $half - 60, $cy - $half + 40,
                    $cx + $half - 20, $cy - $half + 80,
                    $cx - $half + 60, $cy + $half + 20,
                ], $color);
                \imagefilledrectangle($img, $cx - $half - 10, $cy + $half + 18, $cx + $half - 10, $cy + $half + 32, $color);
                break;

            default:
                \imagefilledellipse($img, $cx, $cy, $size, $size, $color);
        }
    }

    private function drawRoundedRect(\GdImage $img, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        \imagefilledrectangle($img, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        \imagefilledrectangle($img, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);
        \imagefilledellipse($img, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        \imagefilledellipse($img, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        \imagefilledellipse($img, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
        \imagefilledellipse($img, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
    }

    /**
     * @param  array{bg: array{int,int,int}, fg: array{int,int,int}, accent: array{int,int,int}, label: string, icon: string}  $palette
     */
    private function buildSvg(int $width, int $height, array $palette): string
    {
        $bg = \sprintf('#%02x%02x%02x', $palette['bg'][0], $palette['bg'][1], $palette['bg'][2]);
        $fg = \sprintf('#%02x%02x%02x', $palette['fg'][0], $palette['fg'][1], $palette['fg'][2]);
        $cx = (int) ($width / 2);
        $cy = (int) ($height / 2);
        $r = (int) (\min($width, $height) * 0.27);
        $label = $palette['label'];

        return <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}">
    <rect width="{$width}" height="{$height}" fill="{$bg}"/>
    <circle cx="{$cx}" cy="{$cy}" r="{$r}" fill="{$fg}"/>
    <text x="{$cx}" y="{$height}" dy="-32" text-anchor="middle" font-size="36"
          font-family="Arial, sans-serif" font-weight="700" fill="{$fg}">{$label}</text>
</svg>
SVG;
    }

    private function clamp(int $value): int
    {
        return \max(0, \min(255, $value));
    }

    /**
     * @return array{bg: array{int,int,int}, fg: array{int,int,int}, accent: array{int,int,int}, label: string, icon: string}
     */
    private function resolvePalette(string $key): array
    {
        $resolved = self::SLUG_ALIASES[$key] ?? $key;
        if (isset(self::PALETTE[$resolved])) {
            return self::PALETTE[$resolved];
        }
        foreach (self::PALETTE as $paletteKey => $palette) {
            if ($paletteKey !== 'banner' && $paletteKey !== 'blog'
                && (\str_contains($key, $paletteKey) || \str_contains($paletteKey, $key))) {
                return $palette;
            }
        }

        return self::PALETTE['аксессуары'];
    }

    private function ensureDir(string $dir): void
    {
        if (! \is_dir($dir)) {
            \mkdir($dir, 0o775, true);
        }
    }
}
