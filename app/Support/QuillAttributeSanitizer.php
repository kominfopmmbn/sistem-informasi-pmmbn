<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/** Membatasi atribut yang diizinkan RichText pada nilai yang memang dihasilkan editor Quill. */
class QuillAttributeSanitizer implements AttributeSanitizerInterface
{
    private const array VIDEO_HOSTS = [
        'www.youtube.com',
        'www.youtube-nocookie.com',
        'player.vimeo.com',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['class', 'style', 'src'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return match ($attribute) {
            'class' => $this->quillClasses($value),
            'style' => $this->colorStyles($value),
            default => $this->source($element, $value),
        };
    }

    private function quillClasses(string $value): ?string
    {
        $classes = array_filter(
            preg_split('/\s+/', $value) ?: [],
            fn (string $class) => preg_match('/\Aql-[a-z0-9-]+\z/', $class) === 1,
        );

        return $classes === [] ? null : implode(' ', $classes);
    }

    /** Hanya warna teks/latar; properti lain (position, url(), dst.) bisa dipakai menutupi halaman. */
    private function colorStyles(string $value): ?string
    {
        $styles = [];
        foreach (explode(';', $value) as $declaration) {
            if (preg_match('/\A\s*(color|background-color)\s*:\s*(#[0-9a-f]{3,8}|[a-z]+|rgba?\([0-9.,%\s]+\))\s*\z/i', $declaration, $m) === 1) {
                $styles[] = strtolower($m[1]).': '.$m[2];
            }
        }

        return $styles === [] ? null : implode('; ', $styles);
    }

    private function source(string $element, string $value): ?string
    {
        if ($element === 'iframe') {
            return parse_url($value, PHP_URL_SCHEME) === 'https'
                && in_array(parse_url($value, PHP_URL_HOST), self::VIDEO_HOSTS, true) ? $value : null;
        }

        // Gambar tempel dari Quill berupa data URI; SVG tidak diizinkan.
        if (stripos($value, 'data:') === 0) {
            return preg_match('~\Adata:image/(?:png|jpe?g|gif|webp);base64,~i', $value) === 1 ? $value : null;
        }

        return $value;
    }
}
