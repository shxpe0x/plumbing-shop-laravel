<?php

declare(strict_types=1);

namespace Database\Seeders\Helpers;

/**
 * SeedImageGenerator — детерминированный генератор плейсхолдеров для сидов.
 *
 * Создаёт JPEG-картинки из GD (если расширение доступно) или сохраняет SVG
 * с указанной палитрой. Это гарантирует, что сидинг не зависит от сети
 * (Unsplash или picsum могут быть недоступны при оффлайн-разработке).
 *
 * Используется в ProductSeeder, BannerSeeder, BlogPostSeeder.
 */
final class SeedImageGenerator
{
    /**
     * Палитра для сантехнических категорий: цвет фона + цвет акцента.
     *
     * @var array<string, array{bg: array{int,int,int}, fg: array{int,int,int}, label: string}>
     */
    private const PALETTE = [
        'смесители' => ['bg' => [0xE8, 0xF1, 0xF7], 'fg' => [0x1F, 0x4E, 0x79], 'label' => 'Смеситель'],
        'раковины'  => ['bg' => [0xF5, 0xF5, 0xF0], 'fg' => [0x55, 0x55, 0x55], 'label' => 'Раковина'],
        'унитазы'   => ['bg' => [0xFA, 0xFA, 0xFA], 'fg' => [0x33, 0x33, 0x33], 'label' => 'Унитаз'],
        'душевые'   => ['bg' => [0xE0, 0xEE, 0xF7], 'fg' => [0x10, 0x4E, 0x8B], 'label' => 'Душ'],
        'ванны'     => ['bg' => [0xFF, 0xF8, 0xF0], 'fg' => [0x8B, 0x57, 0x1B], 'label' => 'Ванна'],
        'сифоны'    => ['bg' => [0xEA, 0xEA, 0xEA], 'fg' => [0x44, 0x44, 0x44], 'label' => 'Сифон'],
        'подводки'  => ['bg' => [0xF0, 0xE6, 0xD2], 'fg' => [0x6B, 0x47, 0x26], 'label' => 'Подводка'],
        'аксессуары'=> ['bg' => [0xF0, 0xF8, 0xE6], 'fg' => [0x46, 0x6B, 0x26], 'label' => 'Аксессуар'],
        'banner'    => ['bg' => [0x1F, 0x29, 0x37], 'fg' => [0xFF, 0xC1, 0x07], 'label' => 'Скидки'],
        'blog'      => ['bg' => [0xF7, 0xF1, 0xE8], 'fg' => [0x2E, 0x2E, 0x2E], 'label' => 'Блог'],
    ];

    /**
     * Сохраняет JPEG-плейсхолдер размером 800×600 в указанную абсолютную
     * директорию. Возвращает имя сгенерированного файла.
     */
    public function generate(string $absoluteDir, string $key, string $title, int $seed): string
    {
        if (! is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0o775, true);
        }

        $palette = self::PALETTE[$key] ?? self::PALETTE['аксессуары'];
        $filename = sprintf('seed-%s-%d.jpg', $key, $seed);
        $path = $absoluteDir.DIRECTORY_SEPARATOR.$filename;

        if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
            $this->writeJpeg($path, $palette, $title, $seed);
        } else {
            // Без GD — пишем SVG (расширение всё равно .jpg, чтобы фронт мог
            // отдать его без дополнительной логики; mime в БД отметим как svg).
            $svg = $this->buildSvg($palette, $title);
            file_put_contents($path, $svg);
        }

        return $filename;
    }

    /**
     * @param  array{bg: array{int,int,int}, fg: array{int,int,int}, label: string}  $palette
     */
    private function writeJpeg(string $path, array $palette, string $title, int $seed): void
    {
        $width = 800;
        $height = 600;

        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, $palette['bg'][0], $palette['bg'][1], $palette['bg'][2]);
        $fg = imagecolorallocate($img, $palette['fg'][0], $palette['fg'][1], $palette['fg'][2]);
        $accent = imagecolorallocate($img, 0xE0, 0xC4, 0x80);
        imagefill($img, 0, 0, $bg);

        // Декоративные круги для разнообразия (зависит от seed).
        mt_srand($seed);
        for ($i = 0; $i < 8; $i++) {
            $cx = mt_rand(0, $width);
            $cy = mt_rand(0, $height);
            $r = mt_rand(40, 180);
            imagefilledellipse($img, $cx, $cy, $r, $r, $accent);
        }

        // Большой круг по центру — «силуэт» товара.
        imagefilledellipse($img, $width / 2, $height / 2 + 40, 360, 360, $fg);

        // Текст по центру (использует встроенный шрифт PHP).
        $text = $this->translit($title);
        $fontSize = 5;
        $textWidth = imagefontwidth($fontSize) * strlen($text);
        $textHeight = imagefontheight($fontSize);
        imagestring(
            $img,
            $fontSize,
            (int) (($width - $textWidth) / 2),
            (int) (($height - $textHeight) / 2),
            $text,
            $bg,
        );

        imagejpeg($img, $path, 78);
        imagedestroy($img);
    }

    /**
     * @param  array{bg: array{int,int,int}, fg: array{int,int,int}, label: string}  $palette
     */
    private function buildSvg(array $palette, string $title): string
    {
        $bg = sprintf('#%02x%02x%02x', $palette['bg'][0], $palette['bg'][1], $palette['bg'][2]);
        $fg = sprintf('#%02x%02x%02x', $palette['fg'][0], $palette['fg'][1], $palette['fg'][2]);
        $safeTitle = htmlspecialchars(mb_substr($title, 0, 40), ENT_XML1);

        return <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600">
    <rect width="800" height="600" fill="{$bg}"/>
    <circle cx="400" cy="320" r="180" fill="{$fg}"/>
    <text x="400" y="540" text-anchor="middle" font-size="28"
          font-family="Arial, sans-serif" fill="{$fg}">{$safeTitle}</text>
</svg>
SVG;
    }

    /**
     * Грубая транслитерация для GD-шрифта (Latin-1 only). Используется только
     * для отрисовки бейджа поверх плейсхолдера — ASCII-fallback.
     */
    private function translit(string $text): string
    {
        $map = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z',
            'и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r',
            'с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch',
            'ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
            'А'=>'A','Б'=>'B','В'=>'V','Г'=>'G','Д'=>'D','Е'=>'E','Ё'=>'E','Ж'=>'Zh','З'=>'Z',
            'И'=>'I','Й'=>'Y','К'=>'K','Л'=>'L','М'=>'M','Н'=>'N','О'=>'O','П'=>'P','Р'=>'R',
            'С'=>'S','Т'=>'T','У'=>'U','Ф'=>'F','Х'=>'H','Ц'=>'Ts','Ч'=>'Ch','Ш'=>'Sh','Щ'=>'Shch',
            'Ъ'=>'','Ы'=>'Y','Ь'=>'','Э'=>'E','Ю'=>'Yu','Я'=>'Ya',
        ];
        return strtr($text, $map);
    }
}
