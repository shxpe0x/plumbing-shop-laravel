<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Лёгкий white-list санитайзер HTML на DOMDocument.
 *
 * Используется для очистки `pages.body` и `blog_posts.body` перед рендером
 * через `{!! ... !!}` (см. Req 17 / 20.3): хотя контент пишет роль
 * Content_Manager (доверенная), компрометация одной такой учётки не должна
 * превращаться в stored XSS на витрине.
 *
 * Whitelist намеренно минимальный — только теги форматирования и ссылки
 * с проверенным атрибутом `href`. Любые `<script>`, `<iframe>`, `on*`-атрибуты,
 * `style`, `javascript:`-схемы вырезаются.
 *
 * Подключать как сервис: `app(HtmlSanitizer::class)->clean($html)`.
 */
final class HtmlSanitizer
{
    /**
     * Разрешённые теги. Ключ — имя тега в нижнем регистре, значение — список
     * атрибутов, которые остаются. Атрибуты, не входящие в список, удаляются.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'p'          => [],
        'br'         => [],
        'strong'     => [],
        'em'         => [],
        'b'          => [],
        'i'          => [],
        'u'          => [],
        's'          => [],
        'h1'         => [],
        'h2'         => [],
        'h3'         => [],
        'h4'         => [],
        'h5'         => [],
        'h6'         => [],
        'blockquote' => [],
        'ul'         => [],
        'ol'         => [],
        'li'         => [],
        'a'          => ['href', 'title', 'rel', 'target'],
        'img'        => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'figure'     => [],
        'figcaption' => [],
        'pre'        => [],
        'code'       => [],
        'span'       => [],
        'div'        => [],
        'hr'         => [],
        'table'      => [],
        'thead'      => [],
        'tbody'      => [],
        'tr'         => [],
        'th'         => [],
        'td'         => [],
    ];

    /**
     * Допустимые URL-схемы для `href`/`src`. Всё остальное (включая
     * `javascript:`, `data:`, `vbscript:`) вырезается.
     *
     * @var list<string>
     */
    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public function clean(?string $html): string
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }

        // libxml не любит utf-8 без явного указания + не любит фрагменты HTML.
        // Заворачиваем в служебный <body>, парсим, забираем innerHTML.
        $wrapped = '<?xml encoding="UTF-8"?><div id="__sanitize_root__">'.$html.'</div>';

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__sanitize_root__');
        if ($root === null) {
            return '';
        }

        $this->sanitizeChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private function sanitizeChildren(DOMNode $node): void
    {
        // Используем snapshot, потому что childNodes — live NodeList.
        $children = iterator_to_array($node->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                // Текст и комментарии: текстовые узлы оставляем, комментарии режем.
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $node->removeChild($child);
                }
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Тег не в whitelist — удаляем целиком, включая содержимое.
                // Это безопаснее, чем «развернуть» — например, для <script>.
                $node->removeChild($child);
                continue;
            }

            // Чистим атрибуты.
            $allowedAttrs = self::ALLOWED[$tag];
            $toRemove = [];
            foreach (iterator_to_array($child->attributes ?? []) as $attr) {
                $name = strtolower($attr->nodeName);
                if (! in_array($name, $allowedAttrs, true)) {
                    $toRemove[] = $attr->nodeName;
                    continue;
                }
                if ($name === 'href' || $name === 'src') {
                    if (! $this->isSafeUrl((string) $attr->nodeValue)) {
                        $toRemove[] = $attr->nodeName;
                        continue;
                    }
                }
                if ($name === 'target') {
                    // target=_blank без rel=noopener создаёт reverse tabnabbing.
                    // Нормализуем: если target внешний → проставляем rel.
                    $rel = $child->getAttribute('rel');
                    if (! str_contains($rel, 'noopener')) {
                        $rel = trim($rel.' noopener noreferrer');
                        $child->setAttribute('rel', $rel);
                    }
                }
            }
            foreach ($toRemove as $attrName) {
                $child->removeAttribute($attrName);
            }

            // Рекурсивно проходим вложенные элементы.
            $this->sanitizeChildren($child);
        }
    }

    private function isSafeUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }

        // Относительные пути (начинаются с / или # или ?) считаем безопасными.
        if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, '?')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (! is_string($scheme) || $scheme === '') {
            return false;
        }

        return in_array(strtolower($scheme), self::ALLOWED_SCHEMES, true);
    }
}
