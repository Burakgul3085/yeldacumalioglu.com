@php $people = \App\Models\Person::active()->where('is_discovery', true)->with('media')->orderBy('sort')->limit(8)->get(); @endphp
@if ($people->isNotEmpty())
    <section class="section tight" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            @if ($intro = tr($data['intro'] ?? null))
                <p class="lede serif fade" style="font-size:24px;font-style:italic;max-width:640px;margin:-30px 0 50px;color:var(--ink-soft)">{{ $intro }}</p>
            @endif
            <div class="people-grid">
                @foreach ($people as $person)
                    @include('partials.person-card', ['person' => $person])
                @endforeach
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('people.index') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
