<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Allowlist cleaner for rich text from the admin editor. Anything not listed is unwrapped
 * (its text kept) or, for dangerous containers, dropped with its contents.
 */
class HtmlSanitizer
{
    /**
     * Allowed tags and the attributes each may keep.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href', 'title'],
        'img' => ['src', 'alt'],
        'blockquote' => [], 'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'iframe' => ['src', 'width', 'height', 'title', 'allowfullscreen'],
    ];

    /**
     * Removed together with everything inside them.
     *
     * @var list<string>
     */
    private const DROPPED = [
        'script', 'style', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select',
        'option', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link', 'base', 'frame', 'frameset',
    ];

    private const YOUTUBE_EMBED = '#^https://(www\.)?(youtube\.com|youtube-nocookie\.com)/embed/[A-Za-z0-9_-]+(\?[A-Za-z0-9_=&;%.-]*)?$#';

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        // The XML prefix makes libxml read the input as UTF-8, otherwise Bangla turns into mojibake.
        $document->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);

        if (! $body) {
            return '';
        }

        self::cleanChildren($body);

        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMText) {
                continue;
            }

            if (! $node instanceof DOMElement) {
                $parent->removeChild($node);

                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROPPED, true)) {
                $parent->removeChild($node);

                continue;
            }

            if (! array_key_exists($tag, self::ALLOWED)) {
                self::cleanChildren($node);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            if (! self::cleanAttributes($node, $tag)) {
                $parent->removeChild($node);

                continue;
            }

            self::cleanChildren($node);
        }
    }

    /**
     * Returns false when the element has to go because its required URL is unsafe.
     */
    private static function cleanAttributes(DOMElement $element, string $tag): bool
    {
        $allowed = self::ALLOWED[$tag];

        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! in_array(strtolower($attribute->name), $allowed, true)) {
                $element->removeAttributeNode($attribute);
            }
        }

        foreach (['colspan', 'rowspan', 'width', 'height'] as $numeric) {
            if ($element->hasAttribute($numeric) && ! ctype_digit($element->getAttribute($numeric))) {
                $element->removeAttribute($numeric);
            }
        }

        return match ($tag) {
            'a' => self::cleanLink($element),
            'img' => self::isSafeImage($element->getAttribute('src')),
            'iframe' => (bool) preg_match(self::YOUTUBE_EMBED, trim($element->getAttribute('src'))),
            default => true,
        };
    }

    private static function cleanLink(DOMElement $link): bool
    {
        if ($link->hasAttribute('href') && ! self::isSafeHref($link->getAttribute('href'))) {
            $link->removeAttribute('href');
        }

        $link->setAttribute('rel', 'noopener');

        return true;
    }

    private static function isSafeHref(string $href): bool
    {
        // Browsers ignore whitespace and control characters inside a scheme, so "java\tscript:" must not slip through.
        $compact = preg_replace('/[\x00-\x20]+/', '', $href);

        if ($compact === '') {
            return false;
        }

        if (! preg_match('/^([a-z][a-z0-9+.\-]*):/i', $compact, $match)) {
            return true;
        }

        return in_array(strtolower($match[1]), ['http', 'https', 'mailto', 'tel'], true);
    }

    private static function isSafeImage(string $src): bool
    {
        $src = trim($src);

        return (bool) preg_match('#^https?://#i', $src) || str_starts_with($src, '/storage/');
    }
}
