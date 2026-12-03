@extends('layouts.site')

@section('content')
    @php
        $roles = $book->people->groupBy('pivot.role');
        $cover = $book->imageUrl('cover', 'large');
    @endphp
    <div class="wrap">
        <article class="book-detail">
            <div class="fade">
                <div class="cover" style="background:{{ $book->coverColor() }};color:{{ $book->imprint?->text_color ?? '#F1E3CC' }}">
                    @if ($cover)
                        <img src="{{ $cover }}" alt="{{ $book->title }}">
                    @else
                        <div class="face"><small>{{ $book->imprint?->name }}</small><h5>{{ $book->title }}</h5><small>{{ $book->authorNames() }}</small></div>
                    @endif
                </div>
            </div>
            <div>
                <div class="crumb fade" style="display:flex;gap:10px;margin-bottom:24px">
                    <a class="label" href="{{ lroute('books.index') }}">{{ __('site.books') }}</a>
                    @if ($book->imprint) <span class="label">/</span><a class="label label-gold" href="{{ lroute('imprints.show', $book->imprint->slug) }}">{{ $book->imprint->name }}</a> @endif
                </div>
                <h1 class="fade">{{ $book->title }}</h1>
                @if ($book->subtitle) <p class="sub fade">{{ $book->subtitle }}</p> @endif

                <dl class="dl fade" style="margin-top:40px">
                    @foreach (['author' => 'authors', 'translator' => 'translators', 'illustrator' => 'illustrators', 'editor' => 'editors'] as $role => $key)
                        @if ($roles->has($role))
                            <div><dt>{{ __('site.book.'.$key) }}</dt><dd>
                                @foreach ($roles[$role] as $p)
                                    <a href="{{ lroute('people.show', $p->slug) }}">{{ $p->name }}</a>@if (! $loop->last), @endif
                                @endforeach
                            </dd></div>
                        @endif
                    @endforeach
                    @if ($book->original_title) <div><dt>{{ __('site.book.original') }}</dt><dd><em>{{ $book->original_title }}</em></dd></div> @endif
                    @if ($book->imprint) <div><dt>{{ __('site.book.imprint') }}</dt><dd>{{ $book->imprint->name }}</dd></div> @endif
                    @if ($book->published_on) <div><dt>{{ __('site.book.published') }}</dt><dd>{{ $book->published_on->translatedFormat('F Y') }}</dd></div> @endif
                    @if ($book->edition) <div><dt>{{ __('site.book.edition') }}</dt><dd>{{ $book->edition }}</dd></div> @endif
                    @if ($book->page_count) <div><dt>{{ __('site.book.pages') }}</dt><dd>{{ $book->page_count }}</dd></div> @endif
                    @if ($book->format) <div><dt>{{ __('site.book.format') }}</dt><dd>{{ $book->format }}</dd></div> @endif
                    @if ($book->isbn) <div><dt>{{ __('site.book.isbn') }}</dt><dd>{{ $book->isbn }}</dd></div> @endif
                </dl>

                @if ($d = $book->t('description'))
                    <div class="prose fade" style="margin-top:50px">{!! $d !!}</div>
                @endif

                @if ($x = $book->t('excerpt'))
                    <blockquote class="excerpt fade">{{ $x }}</blockquote>
                @endif

                @if (! empty($book->purchase_links))
                    <div class="fade" style="margin-top:50px">
                        <span class="label">{{ __('site.book.buy') }}</span>
                        <div class="buy">
                            @foreach ($book->purchase_links as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </article>
    </div>

    @if ($related->isNotEmpty())
        <section class="section">
            <div class="wrap">
                <x-sec-head :heading="__('site.book.related')" />
                <div class="book-grid">
                    @foreach ($related as $b)
                        <x-book-card :book="$b" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
