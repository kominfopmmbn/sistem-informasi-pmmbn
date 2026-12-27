<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Sanitasi HTML dari editor Quill. Validasi di browser bukan kontrol: body request bisa diisi langsung. */
class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        self::$sanitizer ??= new HtmlSanitizer(self::config());

        return self::$sanitizer->sanitize($html);
    }

    private static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(-1) // gambar tempel tersimpan sebagai base64
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https', 'data'])
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new QuillAttributeSanitizer);

        $blocks = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'ol', 'ul', 'li', 'div', 'span'];
        $inlines = ['br', 'strong', 'b', 'em', 'i', 'u', 's', 'code', 'sub', 'sup'];

        foreach ([...$blocks, ...$inlines] as $element) {
            $config = $config->allowElement($element, ['class', 'style']);
        }

        return $config
            ->allowElement('a', ['href', 'target', 'class', 'style'])
            ->allowElement('img', ['src', 'alt', 'width', 'height', 'class'])
            ->allowElement('iframe', ['src', 'class', 'frameborder', 'allowfullscreen', 'width', 'height'])
            ->allowAttribute('data-list', ['li'])
            ->allowAttribute('data-value', ['span']) // rumus
            ->forceAttribute('a', 'rel', 'noopener noreferrer');
    }
}
