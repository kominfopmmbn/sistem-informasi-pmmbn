<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Program;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RichTextRenderingTest extends TestCase
{
    use RefreshDatabase;

    private const string HTML = '<p><strong>Aman</strong><img src="x" onerror="curi()"></p><script>curi()</script>';

    public function test_article_page_does_not_render_injected_script(): void
    {
        $this->seed(CategorySeeder::class);
        Article::query()->create([
            'title' => 'Uji', 'slug' => 'uji', 'content' => self::HTML, 'category_id' => Category::BERITA,
            'is_draft' => false, 'published_at' => now()->subDay(),
        ]);

        $this->get(route('article.show', 'uji'))->assertOk()
            ->assertSee('<strong>Aman</strong>', false)->assertDontSee('curi()', false);
    }

    public function test_program_page_does_not_render_injected_script(): void
    {
        $program = Program::query()->create([
            'title' => 'Uji', 'slug' => 'uji', 'excerpt' => 'Ringkas', 'about_content' => self::HTML, 'is_active' => true, 'sort_order' => 1,
        ]);
        $program->update(['about_content' => self::HTML]);

        $this->get(route('program-unggulan.show', 'uji'))->assertOk()
            ->assertSee('<strong>Aman</strong>', false)->assertDontSee('curi()', false);
    }
}
