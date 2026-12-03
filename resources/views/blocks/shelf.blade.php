@php $imprints = \App\Models\Imprint::active()->withCount(['books' => fn ($q) => $q->published()])->get(); @endphp
@if ($imprints->isNotEmpty())
    <section class="section tight" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="shelf-wrap" data-shelf>
                <div class="shelf fade" role="tablist" aria-label="{{ __('site.imprints') }}">
                    @foreach ($imprints as $i => $m)
                        <button type="button" class="spine" role="tab" id="spine-{{ $m->id }}" aria-controls="panel-{{ $m->id }}"
                                style="background:{{ $m->color }};color:{{ $m->text_color }};height:{{ round(($m->spine_height ?: 130) * 2.6) }}px">
                            <small>{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</small>
                            <span>{{ $m->spineLabel() }}</span>
                            <small aria-hidden="true">✦</small>
                        </button>
                    @endforeach
                </div>
                <div class="imprint-card">
                    @foreach ($imprints as $i => $m)
                        <div data-panel id="panel-{{ $m->id }}" role="tabpanel" aria-labelledby="spine-{{ $m->id }}">
                            <span class="label label-gold">No. {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} @if ($m->t('tagline')) · {{ $m->t('tagline') }} @endif</span>
                            <h3>{{ $m->name }}</h3>
                            <div class="desc">{!! $m->t('description') !!}</div>
                            <div class="meta-row">
                                @if ($m->founded_year)
                                    <div><span class="label">{{ __('site.founded') }}</span><b>{{ $m->founded_year }}</b></div>
                                @endif
                                @if ($m->editor)
                                    <div><span class="label">{{ __('site.editor') }}</span><b>{{ $m->editor }}</b></div>
                                @endif
                                @if ($m->books_count)
                                    <div><span class="label">{{ __('site.shelf') }}</span><b>{{ __('site.books_count', ['count' => $m->books_count]) }}</b></div>
                                @endif
                            </div>
                            <a href="{{ lroute('imprints.show', $m->slug) }}" class="btn">{{ tr($data['button'] ?? null) ?: __('site.visit_imprint') }} <x-arrow /></a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
