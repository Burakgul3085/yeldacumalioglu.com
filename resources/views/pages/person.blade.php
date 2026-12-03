@extends('layouts.site')

@section('content')
    <div class="wrap" style="padding-top:150px">
        <div class="item-layout" style="grid-template-columns:.7fr 1.3fr">
            <div class="person-card fade" style="pointer-events:none">
                <div class="photo">
                    @if ($photo = $person->imageUrl('photo', 'large'))
                        <img src="{{ $photo }}" alt="{{ $person->name }}" style="filter:none">
                    @else
                        <span class="initials" style="font-size:120px">{{ mb_substr($person->name, 0, 1) }}</span>
                    @endif
                </div>
            </div>
            <div>
                <a class="label fade" href="{{ lroute('people.index') }}">{{ __('site.people') }}</a>
                <h1 class="serif fade" style="font-weight:300;font-size:clamp(48px,6vw,96px);line-height:1;margin:20px 0 34px">{{ $person->name }}</h1>
                @if ($bio = $person->t('bio')) <div class="prose fade">{!! $bio !!}</div> @endif
                @if ($person->website) <a href="{{ $person->website }}" class="btn" target="_blank" rel="noopener">{{ __('site.visit_website') }} <x-arrow /></a> @endif
            </div>
        </div>
    </div>

    @if ($books->isNotEmpty())
        <section class="section">
            <div class="wrap">
                <x-sec-head :heading="__('site.books')" />
                <div class="book-grid">
                    @foreach ($books as $book)
                        <x-book-card :book="$book" :meta="collect([$book->imprint?->name, $book->published_on?->year])->filter()->join(' · ')" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
