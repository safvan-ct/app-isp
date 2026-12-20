<?php
namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Keeps the layout of a text (headings, lists, tables, links) and removes everything that could run in a browser. */
class CleanHtml
{
    private const TAGS = [
        'h2', 'h3', 'h4', 'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote',
        'figure', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span',
    ];

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        return trim(self::sanitizer()->sanitize($html));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig())
            ->withMaxInputLength(500000)
            ->allowLinkSchemes(['http', 'https'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->allowElement('a', ['href', 'target']);

        foreach (self::TAGS as $tag) {
            $config = $config->allowElement($tag, in_array($tag, ['th', 'td'], true) ? ['dir', 'lang', 'colspan', 'rowspan'] : ['dir', 'lang']);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
