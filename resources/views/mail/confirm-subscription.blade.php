<x-mail::message>
<x-slot:preheader>{{ __('mail.confirm.preheader') }}</x-slot:preheader>
<p class="eyebrow">{{ __('mail.confirm.eyebrow') }}</p>
<h1>{{ emphasis(__('mail.confirm.title')) }}</h1>
<p>{{ __('mail.confirm.greeting') }}</p>
<p>{{ __('mail.confirm.line', ['site' => $site]) }}</p>
<x-mail::button :url="$url">
{{ __('mail.confirm.button') }}
</x-mail::button>
<x-slot:subcopy>
{{ __('mail.confirm.note') }}<br><br>{{ __('mail.common.button_trouble', ['action' => __('mail.confirm.button')]) }} <span class="break-all"><a href="{{ $url }}">{{ $url }}</a></span>
</x-slot:subcopy>
</x-mail::message>
