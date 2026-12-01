<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Membersihkan HTML dari editor (berita, pengumuman) sebelum disimpan dan ditampilkan.
 *
 * Hanya tag dan atribut format teks yang diizinkan; script, event handler (onclick, onerror, ...),
 * style, iframe, dan URL berbahaya (javascript:, data:) dibuang supaya tidak bisa dipakai untuk XSS.
 */
class HtmlSanitizer
{
    /** @var array<string, array<int, string>> tag => atribut yang diizinkan */
    private const ALLOWED = [
        'p' => ['class'], 'br' => [], 'div' => [], 'span' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'del' => [], 's' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'pre' => [], 'code' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'figure' => [], 'figcaption' => [],
        'img' => ['src', 'alt', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    /** Tag yang dibuang beserta seluruh isinya. */
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'form', 'textarea', 'select', 'button', 'input'];

    public static function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('__root');
        if (! $root) {
            return e(strip_tags($html));
        }

        self::cleanChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE) {
                $parent->removeChild($node);

                continue;
            }
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($node);

                continue;
            }

            self::cleanChildren($node);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Tag tidak dikenal: pertahankan isinya, buang pembungkusnya.
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            self::cleanAttributes($node, self::ALLOWED[$tag]);
        }
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private static function cleanAttributes(DOMElement $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->name);

                continue;
            }
            if (in_array($name, ['href', 'src'], true) && ! self::isSafeUrl($attribute->value, $name === 'href')) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($element->tagName === 'a' && $element->getAttribute('target') !== '') {
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /** URL aman untuk href/src: relatif, #anchor, http(s), atau (untuk tautan) mailto/tel. */
    public static function isSafeUrl(string $url, bool $allowContactSchemes = true): bool
    {
        $url = trim(preg_replace('/[\x00-\x20]+/', '', $url));
        if ($url === '' || str_starts_with($url, '#') || (str_starts_with($url, '/') && ! str_starts_with($url, '//'))) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $allowed = $allowContactSchemes ? ['http', 'https', 'mailto', 'tel'] : ['http', 'https'];

        return $scheme === '' ? ! str_contains($url, ':') : in_array($scheme, $allowed, true);
    }
}
