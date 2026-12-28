<?php

// Membangun PDF manual book: docs/manual/panduan-*.md → HTML bergaya cetak → PDF (Chrome headless).
// Pemakaian: php docs/manual/tools/build.php

use Carbon\Carbon;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\MarkdownConverter;

$root = dirname(__DIR__, 3);
$manualDir = $root.'/docs/manual';
$distDir = $manualDir.'/dist';
$chrome = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

require $root.'/vendor/autoload.php';

$environment = new Environment([
    'heading_permalink' => ['symbol' => '', 'insert' => 'before', 'min_heading_level' => 2, 'max_heading_level' => 3],
    'table_of_contents' => ['position' => 'placeholder', 'placeholder' => '[TOC]', 'min_heading_level' => 2, 'max_heading_level' => 3],
]);
$environment->addExtension(new CommonMarkCoreExtension);
$environment->addExtension(new GithubFlavoredMarkdownExtension);
$environment->addExtension(new HeadingPermalinkExtension);
$environment->addExtension(new TableOfContentsExtension);
$converter = new MarkdownConverter($environment);

$template = file_get_contents(__DIR__.'/template.html');
$css = file_get_contents(__DIR__.'/style.css');
$date = Carbon::now()->locale('id')->translatedFormat('F Y');

@mkdir($distDir, 0777, true);

foreach (glob($manualDir.'/panduan-*.md') as $mdFile) {
    $name = basename($mdFile, '.md');

    // Front matter sederhana: baris "kunci: nilai" di antara dua baris "---".
    $source = file_get_contents($mdFile);
    $meta = [];
    if (preg_match('/\A---\n(.*?)\n---\n/s', $source, $m)) {
        $source = substr($source, strlen($m[0]));
        foreach (explode("\n", $m[1]) as $line) {
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $meta[trim($key)] = trim($value);
            }
        }
    }

    $body = (string) $converter->convert($source);

    // Gagal bila ada gambar yang filenya tidak ada, supaya PDF tidak terbit dengan gambar rusak.
    preg_match_all('/<img[^>]+src="([^"]+)"/', $body, $images);
    $missing = array_filter($images[1], fn (string $src) => ! is_file($manualDir.'/'.rawurldecode($src)));
    if ($missing !== []) {
        fwrite(STDERR, "{$name}.md: gambar tidak ditemukan:\n  ".implode("\n  ", $missing)."\n");
        exit(1);
    }

    $html = strtr($template, [
        '{{base}}' => 'file://'.$manualDir.'/',
        '{{css}}' => $css,
        '{{logo}}' => 'file://'.$root.'/public/assets/img/logo/pmmbn.png',
        '{{title}}' => htmlspecialchars($meta['title'] ?? $name),
        '{{subtitle}}' => htmlspecialchars($meta['subtitle'] ?? ''),
        '{{date}}' => $date,
        '{{body}}' => $body,
    ]);

    $htmlFile = $distDir.'/'.$name.'.html';
    $pdfFile = $distDir.'/'.$name.'.pdf';
    file_put_contents($htmlFile, $html);

    $cmd = escapeshellarg($chrome).' --headless --disable-gpu --no-pdf-header-footer'
        .' --print-to-pdf='.escapeshellarg($pdfFile).' '.escapeshellarg('file://'.$htmlFile).' 2>&1';
    exec($cmd, $output, $code);
    if ($code !== 0 || ! is_file($pdfFile)) {
        fwrite(STDERR, "{$name}: Chrome gagal mencetak PDF:\n".implode("\n", $output)."\n");
        exit(1);
    }
    unlink($htmlFile);

    echo "OK  {$pdfFile}\n";
}
