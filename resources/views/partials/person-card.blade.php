<a href="{{ lroute('people.show', $person->slug) }}" class="person-card fade">
    <div class="photo">
        @if ($photo = $person->imageUrl('photo', 'medium'))
            <img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy">
        @else
            <span class="initials">{{ mb_substr($person->name, 0, 1) }}</span>
        @endif
    </div>
    <h3>{{ $person->name }}</h3>
    @isset($person->books_count)
        <span class="label">{{ trans_choice('site.books_count', $person->books_count, ['count' => $person->books_count]) }}</span>
    @endisset
</a>
