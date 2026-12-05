<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Output-time sanitisation for legacy rich-text fields (M4).
 *
 * Admin-entered description fields are stored as HTML and rendered with
 * {!! !!} across the frontend. Instead of changing every field to plain
 * text (which would strip existing formatting), every such render passes
 * through here: safe markup is preserved, scripts, event handlers and
 * dangerous URL schemes are removed at render time — so stored payloads
 * in the database can never execute.
 */
class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function sanitize(?string $html): HtmlString
    {
        if ($html === null || $html === '') {
            return new HtmlString('');
        }

        return new HtmlString(self::gateOptionalEmbeds(self::sanitizer()->sanitize($html)));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                // Legacy content links to other pages with root-relative paths;
                // the default config would drop the href entirely.
                ->allowRelativeLinks()
                // Legacy page copy regularly exceeds the 20 kB default, which
                // would silently truncate the page mid-sentence.
                ->withMaxInputLength(-1)
                // Consent-gated third-party players (ISSUE 006 / 057). Only
                // iframe elements are re-allowed; live third-party src values
                // are rewritten to data-embed-src below so cookie consent can
                // block them until optional cookies are accepted.
                ->allowElement('iframe', [
                    'src',
                    'title',
                    'width',
                    'height',
                    'allow',
                    'allowfullscreen',
                    'frameborder',
                    'loading',
                    'referrerpolicy',
                    'class',
                    'style',
                    'data-optional-embed',
                    'data-embed-src',
                    'data-embed-title',
                    'data-src',
                    'data-title',
                ])
        );
    }

    /**
     * Move third-party embed sources off the live src attribute so the
     * cookie-consent script (ISSUE 057) controls loading: Accept All
     * auto-loads; without consent the embed never requests the provider.
     *
     * @param  string  $html  Sanitised HTML from the Symfony sanitizer.
     * @return string HTML with third-party iframes in the gated shape.
     */
    private static function gateOptionalEmbeds(string $html): string
    {
        if (! str_contains($html, '<iframe')) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/<iframe\b[^>]*>/i',
            static function (array $match): string {
                $tag = $match[0];

                if (str_contains($tag, 'data-optional-embed')) {
                    return $tag;
                }

                if (! preg_match('/\ssrc\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $tag, $srcMatch)) {
                    return $tag;
                }

                $src = $srcMatch[2] !== '' ? $srcMatch[2] : $srcMatch[3];
                $src = html_entity_decode($src, ENT_QUOTES | ENT_HTML5);

                if (! preg_match('#^(https?:)?//([a-z0-9-]+\.)*(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com|google\.com|google\.co\.[a-z.]+|maps\.google\.[a-z.]+)#i', $src)) {
                    return $tag;
                }

                $tag = (string) preg_replace('/\ssrc\s*=\s*("([^"]*)"|\'([^\']*)\')/i', '', $tag, 1);
                $safeSrc = htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $safeTitle = htmlspecialchars('Embedded video', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                return (string) preg_replace(
                    '/^<iframe/i',
                    '<iframe data-optional-embed data-embed-src="'.$safeSrc.'" data-embed-title="'.$safeTitle.'"',
                    $tag,
                    1
                );
            },
            $html
        );
    }
}
