@php $tag = $p->url ? 'a' : 'div'; @endphp
<{{ $tag }} class="press-row" @if ($p->url) href="{{ $p->url }}" target="_blank" rel="noopener" @endif>
    <span class="date">{{ $p->published_on?->translatedFormat('M Y') }}</span>
    <div>
        <span class="label label-gold">{{ $p->outlet }} · {{ $p->typeLabel() }}</span>
        <h3>{{ $p->t('title') }}</h3>
        @if ($q = $p->t('quote'))
            <blockquote>“{{ $q }}”</blockquote>
        @endif
    </div>
    <span class="label">{{ $p->author }}</span>
    <span class="arrow" aria-hidden="true">@if ($p->url) <x-arrow style="width:26px" /> @endif</span>
</{{ $tag }}>
