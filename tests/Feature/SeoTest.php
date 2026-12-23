<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function publishedArticle(): Article
    {
        $category = Category::query()->create(['title' => 'Berita', 'slug' => 'berita']);

        return Article::query()->create([
            'category_id' => $category->id,
            'title' => 'Judul Uji',
            'slug' => 'judul-uji',
            'subtitle' => 'Ringkasan artikel uji',
            'content' => '<p>konten</p>',
            'published_at' => now()->subHour(),
            'is_draft' => false,
        ]);
    }

    public function test_home_has_default_meta_description(): void
    {
        $this->get(route('home.index'))
            ->assertOk()
            ->assertSee('<meta name="description" content="Pergerakan Mahasiswa', false);
    }

    public function test_article_meta_description_uses_subtitle(): void
    {
        $article = $this->publishedArticle();

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('<meta name="description" content="Ringkasan artikel uji">', false);
    }

    public function test_article_meta_description_falls_back_to_content_text(): void
    {
        $article = $this->publishedArticle();
        $article->update(['subtitle' => null, 'content' => '<p>Isi&nbsp;paragraf <strong>pertama</strong></p><p>Kedua</p>']);

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('<meta name="description" content="Isi paragraf pertama Kedua">', false);
    }

    public function test_article_has_open_graph_tags(): void
    {
        $article = $this->publishedArticle();

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:title" content="Judul Uji - PMMBN">', false)
            ->assertSee('<meta property="og:image" content="'.asset('assets-front-pages/img/placeholder-article.jpg').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_home_uses_default_open_graph_image(): void
    {
        $this->get(route('home.index'))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:image" content="'.asset('assets-front-pages/img/og-default.jpg').'">', false);
    }

    public function test_canonical_keeps_page_but_drops_filters(): void
    {
        $this->publishedArticle();

        $this->get('/article/berita?q=uji&year=2026&page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/article/berita').'?page=2">', false);

        $this->get('/article/berita?page=1&q=uji')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/article/berita').'">', false);
    }

    public function test_sitemap_lists_published_articles_only(): void
    {
        $article = $this->publishedArticle();
        Article::query()->create([
            'category_id' => $article->category_id,
            'title' => 'Draf',
            'slug' => 'artikel-draf',
            'content' => '<p>draf</p>',
            'published_at' => now(),
            'is_draft' => true,
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('<loc>'.route('article.show', 'judul-uji').'</loc>', false)
            ->assertSee('<loc>'.route('article.index', 'berita').'</loc>', false)
            ->assertDontSee('artikel-draf');
    }

    public function test_home_has_single_h1(): void
    {
        $html = $this->get(route('home.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_article_has_news_article_json_ld(): void
    {
        $article = $this->publishedArticle();

        $html = $this->get(route('article.show', $article->slug))->assertOk()->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
        $schema = json_decode($match[1] ?? '', true);

        $this->assertSame('NewsArticle', $schema['@type'] ?? null);
        $this->assertSame('Judul Uji', $schema['headline']);
        $this->assertArrayNotHasKey('author', $schema);
    }
}
