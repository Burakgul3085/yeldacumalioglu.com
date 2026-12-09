<x-mail::message>
<x-slot:preheader>{{ __('mail.welcome.preheader') }}</x-slot:preheader>
<p class="eyebrow">{{ __('mail.welcome.eyebrow') }}</p>
<h1>{{ emphasis(__('mail.welcome.title')) }}</h1>
<p>{{ __('mail.welcome.line') }}</p>
<p class="lede">{{ __('mail.welcome.promise') }}</p>
<p class="muted" style="margin-top:28px;">{{ __('mail.welcome.explore') }}</p>
@include('mail.partials.explore')
@include('mail.partials.signature')
<x-slot:footer>
{{ __('mail.newsletter.footer', ['site' => $site]) }} <a href="{{ $unsubscribe }}" style="color:#847969;">{{ __('mail.newsletter.unsubscribe') }}</a>
</x-slot:footer>
</x-mail::message>
