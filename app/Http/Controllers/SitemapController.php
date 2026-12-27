<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Program;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $staticUrls = [
            route('home.index'),
            route('about.profil-organisasi'),
            route('about.member-activation.index'),
            route('program-unggulan.index'),
            route('download.index'),
            route('statistik.index'),
        ];

        $categories = Category::query()->orderBy('title')->get(['slug', 'updated_at']);

        $articles = Article::published()
            ->orderBy('published_at', 'desc')
            ->get(['slug', 'updated_at']);

        $programs = Program::active()
            ->orderBy('sort_order')
            ->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', compact('staticUrls', 'categories', 'articles', 'programs'))
            ->header('Content-Type', 'application/xml');
    }
}
