{{-- Sistem bildirimleri (ör. şifre sıfırlama) da sitenin ortak e-posta şablonuyla gider --}}
<x-mail::message>
<p class="eyebrow">{{ $level === 'error' ? 'Uyarı' : 'Yönetim paneli' }}</p>
<h1>{{ $greeting ?? __('mail.common.hello') }}</h1>
@foreach ($introLines as $line)
<p>{{ $line }}</p>
@endforeach
@isset($actionText)
<x-mail::button :url="$actionUrl" :color="$level === 'error' ? 'error' : 'primary'">
{{ $actionText }}
</x-mail::button>
@endisset
@foreach ($outroLines as $line)
<p>{{ $line }}</p>
@endforeach
@include('mail.partials.signature', ['signoff' => $salutation ?? __('mail.common.regards')])
@isset($actionText)
<x-slot:subcopy>
{{ __('mail.common.button_trouble', ['action' => $actionText]) }} <span class="break-all"><a href="{{ $actionUrl }}">{{ $displayableActionUrl }}</a></span>
</x-slot:subcopy>
@endisset
</x-mail::message>
