<x-mail::message>
{{-- editör HTML'i tek satırda: e-posta Markdown işlemcisi içine dokunmaz --}}
<div class="newsletter-body">{!! str_replace(["\r", "\n"], ' ', $html) !!}</div>

<x-slot:footer>
{{ __('mail.newsletter.footer', ['site' => $site]) }}
@if ($unsubscribe)
<br><a href="{{ $unsubscribe }}">{{ __('mail.newsletter.unsubscribe') }}</a>
@endif
</x-slot:footer>
</x-mail::message>
