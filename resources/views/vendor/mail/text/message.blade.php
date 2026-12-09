<x-mail::layout>
{{ App\Support\MailBrand::siteName() }}

{{ $slot }}
@isset($subcopy)

<x-slot:subcopy>
{{ $subcopy }}
</x-slot:subcopy>
@endisset

<x-slot:footer>
@isset($footer)
{{ $footer }}

@endisset
{{ collect(App\Support\MailBrand::contacts())->pluck('text')->join("\n") }}
@foreach (App\Support\MailBrand::socials() as $s)
{{ $s['label'] }}: {{ $s['url'] }}
@endforeach
</x-slot:footer>
</x-mail::layout>
