@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.writings')" :label="__('site.writings')" />

    @if ($ownBooks->isNotEmpty())
        <section class="section">
            <div class="wrap">
                <div class="book-grid" style="grid-template-columns:repeat(auto-fill,minmax(230px,1fr))">
                    @foreach ($ownBooks as $book)
                        <x-book-card :book="$book" :meta="collect([$book->imprint?->name, $book->published_on?->year])->filter()->join(' · ')" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section tight" @if ($ownBooks->isEmpty()) style="padding-top:80px" @endif>
        <div class="wrap-narrow">
            <div class="essay-list">
                @forelse ($posts as $post)
                    <a href="{{ lroute('writings.show', $post->slug) }}" class="fade">
                        <span class="label">{{ collect([$post->category, $post->published_at?->translatedFormat('j F Y'), __('site.min_read', ['count' => $post->readingMinutes()])])->filter()->join(' · ') }}</span>
                        <h3 style="font-size:clamp(28px,3vw,40px)">{{ $post->t('title') }}</h3>
                        @if ($post->t('excerpt'))
                            <p class="serif" style="font-style:italic;color:var(--ink-soft);font-size:20px;margin-top:8px">{{ $post->t('excerpt') }}</p>
                        @endif
                    </a>
                @empty
                    <p class="label" style="padding:30px 0">{{ __('site.empty') }}</p>
                @endforelse
            </div>
            <x-pager :paginator="$posts" />
        </div>
    </section>
@endsection
