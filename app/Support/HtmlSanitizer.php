<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'a', 'img',
        'code', 'pre', 'span', 'div', 'hr', 'sub', 'sup', 'table',
        'thead', 'tbody', 'tr', 'th', 'td', 'figure', 'figcaption',
    ];

    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    private const DANGEROUS_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'form', 'input', 'button', 'textarea', 'select', 'option', 'link',
        'meta', 'base', 'noscript', 'template',
    ];

    /**
     * Sanitize untrusted HTML using a strict tag/attribute/URL allowlist.
     */
    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="__sanitizer_root__">'
            . $html
            . '</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $root = $xpath->query('//*[@id="__sanitizer_root__"]')->item(0);

        if (! $root instanceof DOMElement) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        self::sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);
                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DANGEROUS_TAGS, true)) {
                $parent->removeChild($child);
                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap unknown formatting tags while preserving safe text content
                self::sanitizeChildren($child);
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            $allowedAttrs = self::ALLOWED_ATTRS[$tag] ?? [];
            $toRemove = [];
            foreach ($child->attributes as $attr) {
                if (! in_array(strtolower($attr->name), $allowedAttrs, true)) {
                    $toRemove[] = $attr->name;
                }
            }
            foreach ($toRemove as $attrName) {
                $child->removeAttribute($attrName);
            }

            if ($tag === 'a') {
                $href = $child->getAttribute('href');
                if ($href !== '' && ! self::isSafeUrl($href)) {
                    $child->removeAttribute('href');
                }
                if ($child->hasAttribute('target')) {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }

            if ($tag === 'img') {
                $src = $child->getAttribute('src');
                if ($src !== '' && ! self::isSafeUrl($src, true)) {
                    $parent->removeChild($child);
                    continue;
                }
            }

            self::sanitizeChildren($child);
        }
    }

    private static function isSafeUrl(string $url, bool $allowDataImage = false): bool
    {
        $trimmed = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $lower = strtolower($trimmed);

        if ($lower === '' || str_starts_with($lower, '#')) {
            return true;
        }

        if (preg_match('/^\s*(javascript|vbscript|file)\s*:/i', $lower)) {
            return false;
        }

        if (preg_match('/^\s*data\s*:/i', $lower)) {
            return $allowDataImage && (bool) preg_match('/^data:image\/(png|jpe?g|gif|webp);base64,[a-z0-9+\/=]+$/i', $trimmed);
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, './') || str_starts_with($trimmed, '../')) {
            return true;
        }

        if (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $trimmed)) {
            return (bool) preg_match('/^(https?:|mailto:|tel:)/i', $trimmed);
        }

        return true;
    }
}
