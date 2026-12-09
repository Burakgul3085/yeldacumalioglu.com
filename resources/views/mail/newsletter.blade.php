<x-mail::message>
<x-slot:preheader>{{ $preheader }}</x-slot:preheader>
<p class="eyebrow">{{ __('mail.newsletter.eyebrow') }} · {{ $date }}</p>
<h1>{{ $title }}</h1>
{{-- editör HTML'i tek satırda: e-posta Markdown işlemcisi içine dokunmaz --}}
<div class="rich">{!! str_replace(["\r", "\n"], ' ', $html) !!}</div>
@include('mail.partials.signature', ['signoff' => ''])
<x-mail::button :url="$web">
{{ __('mail.newsletter.web') }}
</x-mail::button>
<x-slot:footer>
{{ __('mail.newsletter.footer', ['site' => $site]) }}
@if ($unsubscribe)
<a href="{{ $unsubscribe }}" style="color:#847969;">{{ __('mail.newsletter.unsubscribe') }}</a>
@endif
</x-slot:footer>
</x-mail::message>
