{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($staticUrls as $url)
    <url><loc>{{ $url }}</loc></url>
@endforeach
@foreach ($categories as $category)
    <url><loc>{{ route('article.index', $category->slug) }}</loc></url>
@endforeach
@foreach ($articles as $article)
    <url>
        <loc>{{ route('article.show', $article->slug) }}</loc>
        <lastmod>{{ $article->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
@foreach ($programs as $program)
    <url>
        <loc>{{ route('program-unggulan.show', $program->slug) }}</loc>
        <lastmod>{{ $program->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
