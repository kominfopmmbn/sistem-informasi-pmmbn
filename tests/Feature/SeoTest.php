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
        $article->update(['subtitle' => null, 'content' => '<p>Isi&nbsp;paragraf <strong>pertama</strong></p>']);

        $this->get(route('article.show', $article->slug))
            ->assertOk()
            ->assertSee('<meta name="description" content="Isi paragraf pertama">', false);
    }
}
