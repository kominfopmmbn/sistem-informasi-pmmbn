<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    /** @return array<string, array{string, list<string>}> */
    public static function dangerousHtml(): array
    {
        return [
            'script' => ['<p>a</p><script>alert(1)</script>', ['script', 'alert']],
            'event handler' => ['<img src="https://x.test/a.png" onerror="alert(1)">', ['onerror', 'alert']],
            'javascript link' => ['<a href="javascript:alert(1)">x</a>', ['javascript']],
            'obfuscated javascript link' => ["<a href=\"java\tscript:alert(1)\">x</a>", ['href']],
            'svg' => ['<svg onload="alert(1)"><circle/></svg>', ['svg', 'onload']],
            'data html image' => ['<img src="data:text/html;base64,PHN2Zz4=">', ['data:']],
            'data svg image' => ['<img src="data:image/svg+xml;base64,PHN2Zz4=">', ['data:']],
            'foreign iframe' => ['<iframe src="https://evil.test/embed"></iframe>', ['evil.test']],
            'lookalike iframe host' => ['<iframe src="https://www.youtube.com.evil.test/embed/a"></iframe>', ['evil.test']],
            'data iframe' => ['<iframe src="data:text/html,<b>x</b>"></iframe>', ['data:']],
            'iframe srcdoc' => ['<iframe srcdoc="<script>alert(1)</script>"></iframe>', ['srcdoc', 'alert']],
            'overlay style' => ['<p style="position:fixed;inset:0;color:red">x</p>', ['position', 'inset']],
            'style url' => ['<p style="background-color:url(https://evil.test)">x</p>', ['evil.test']],
            'site class' => ['<div class="modal show ql-align-center">x</div>', ['modal']],
            'form' => ['<form action="https://evil.test"><input name="password"></form>', ['form', 'input', 'evil.test']],
        ];
    }

    /** @param list<string> $forbidden */
    #[DataProvider('dangerousHtml')]
    public function test_removes_dangerous_html(string $html, array $forbidden): void
    {
        $clean = (string) RichText::sanitize($html);

        foreach ($forbidden as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean);
        }
    }

    public function test_keeps_quill_formatting(): void
    {
        $image = 'data:image/png;base64,iVBORw0KGgo';
        $clean = (string) RichText::sanitize(
            '<h2 class="ql-align-center">Judul</h2>'
            .'<p><strong>tebal</strong> <em>miring</em> <u>garis</u> <s>coret</s><br></p>'
            .'<p><span style="color: rgb(230, 0, 0); background-color: #ffff00;">warna</span></p>'
            .'<ol><li data-list="bullet" class="ql-indent-1">butir</li></ol>'
            .'<blockquote>kutipan</blockquote>'
            .'<p><a href="https://pmmbn.test/a?b=1" target="_blank">tautan</a></p>'
            .'<p><img src="'.$image.'"></p>'
            .'<iframe class="ql-video" frameborder="0" allowfullscreen="true" src="https://www.youtube.com/embed/abc?showinfo=0"></iframe>',
        );
        $decoded = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5);

        foreach ([
            '<h2 class="ql-align-center">Judul</h2>', '<strong>tebal</strong>', '<em>miring</em>', '<u>garis</u>', '<s>coret</s>',
            'color: rgb(230, 0, 0); background-color: #ffff00', 'data-list="bullet"', 'ql-indent-1', '<blockquote>kutipan</blockquote>',
            'href="https://pmmbn.test/a?b=1"', 'rel="noopener noreferrer"', $image, 'https://www.youtube.com/embed/abc?showinfo=0', 'ql-video',
        ] as $expected) {
            $this->assertStringContainsString($expected, $decoded);
        }
    }

    public function test_is_idempotent_and_does_not_truncate_long_content(): void
    {
        $html = '<p>Tom &amp; Jerry "kutip" 1 &lt; 2</p><p>'.str_repeat('panjang ', 20000).'AKHIR</p>';
        $once = RichText::sanitize($html);

        $this->assertSame($once, RichText::sanitize($once));
        $this->assertStringContainsString('AKHIR', $once);
        $this->assertNull(RichText::sanitize(null));
        $this->assertSame('', RichText::sanitize(''));
    }
}
