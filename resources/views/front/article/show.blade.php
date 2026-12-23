@extends('front.layouts.app', ['bodyClass' => 'page-news-detail'])

@php
    $metaDescription = \Illuminate\Support\Str::limit(
        \Illuminate\Support\Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', (string) ($article->subtitle ?: $article->content))))),
        160,
    );
@endphp

@section('title', $article->title)
@section('meta_description', $metaDescription)
@section('og_type', 'article')
@section('og_image', $article->getFirstMediaUrl(\App\Models\Article::COVER_COLLECTION))

@php
    $articleSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => $article->title,
        'description' => $metaDescription,
        'image' => [$article->getFirstMediaUrl(\App\Models\Article::COVER_COLLECTION)],
        'datePublished' => $article->published_at->toAtomString(),
        'dateModified' => $article->updated_at->toAtomString(),
        'author' => filled($article->author) ? ['@type' => 'Person', 'name' => $article->author] : null,
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'PMMBN',
            'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/img/logo/pmmbn.png')],
        ],
        'mainEntityOfPage' => route('article.show', $article->slug),
    ]);
@endphp
@push('meta')
    <script type="application/ld+json">@json($articleSchema)</script>
@endpush

@section('content')
    <main class="container my-5">
        @if ($article->hasMedia(\App\Models\Article::COVER_COLLECTION))
            <div class="row justify-content-center mb-4" data-aos="fade-down" data-aos-duration="800">
                <div class="col-lg-10">
                    <img src="{{ $article->getFirstMediaUrl(\App\Models\Article::COVER_COLLECTION) }}"
                        alt="{{ $article->title }}" class="hero-img shadow-sm">
                </div>
            </div>
        @endif

        <div class="row justify-content-center text-center mb-5" data-aos="fade-up" data-aos-duration="600" data-aos-delay="200">
            <div class="col-lg-8">
                <h1 class="article-title">{{ $article->title }}</h1>
                <p class="article-meta">
                    @if (filled($article->author))
                        <span class="article-author">Oleh {{ $article->author }}</span>
                        <span class="article-meta-sep">•</span>
                    @endif
                    <span class="article-date">{{ $article->published_at->translatedFormat('d F Y') }}</span>
                </p>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="row">
                    <div class="col-md-9 pe-lg-5" data-aos="fade-up" data-aos-duration="600" data-aos-delay="400">
                        <div class="article-content">
                            {!! $article->content !!}
                        </div>

                        <div class="share-sidebar">
                            <span class="fw-bold d-block mb-3" style="font-size: 0.9rem;">Share</span>
                            @php
                                $shareUrl = urlencode(route('article.show', $article->slug));
                                $shareText = urlencode($article->title);
                            @endphp
                            <div class="share-icons">
                                <button type="button" id="shareArticle" data-url="{{ route('article.show', $article->slug) }}"
                                    data-title="{{ $article->title }}" aria-label="Salin link" title="Salin link"><i class="bi bi-link-45deg"></i></button>
                                <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareText }}"
                                    target="_blank" rel="noopener" aria-label="Bagikan ke X"><i class="bi bi-twitter-x"></i></a>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}"
                                    target="_blank" rel="noopener" aria-label="Bagikan ke Facebook"><i class="bi bi-facebook"></i></a>
                                <a href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}"
                                    target="_blank" rel="noopener" aria-label="Bagikan ke WhatsApp"><i class="bi bi-whatsapp"></i></a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3 col-lg-3 mt-5 mt-md-0" data-aos="fade-left" data-aos-duration="600" data-aos-delay="300">
                        <span class="sidebar-title">{{ $article->category->title }} Lainnya</span>
                        @foreach ($relatedArticles as $relatedArticle)
                            <a href="{{ route('article.show', $relatedArticle->slug) }}" class="sidebar-item">
                                <img loading="lazy" src="{{ $relatedArticle->getFirstMediaUrl(\App\Models\Article::COVER_COLLECTION) }}"
                                     alt="{{ $relatedArticle->title }}">
                                <span class="sidebar-item-title">{{ \Illuminate\Support\Str::limit($relatedArticle->title, 60) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        (function () {
            const button = document.getElementById('shareArticle');
            if (!button) return;

            // Web Share API (umumnya di HP): buka menu share sistem (Instagram DM, Telegram, dst).
            // Tanpa dukungan (umumnya desktop): tetap salin link.
            const canShare = typeof navigator.share === 'function';
            if (canShare) {
                button.innerHTML = '<i class="bi bi-share"></i>';
                button.setAttribute('aria-label', 'Bagikan');
                button.setAttribute('title', 'Bagikan');
            }

            button.addEventListener('click', function () {
                if (canShare) {
                    navigator.share({ title: button.dataset.title, url: button.dataset.url }).catch(function () {});
                    return;
                }
                const copied = function () {
                    button.innerHTML = '<i class="bi bi-check2"></i>';
                    setTimeout(function () { button.innerHTML = '<i class="bi bi-link-45deg"></i>'; }, 2000);
                };
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(button.dataset.url).then(copied);
                    return;
                }
                // navigator.clipboard hanya ada di HTTPS/localhost; di HTTP pakai cara lama.
                const field = document.createElement('textarea');
                field.value = button.dataset.url;
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();
                if (document.execCommand('copy')) copied();
                field.remove();
            });
        })();
    </script>
@endpush
