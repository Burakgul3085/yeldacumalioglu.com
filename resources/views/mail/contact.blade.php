<x-mail::message>
# Siteden yeni mesaj

**Gönderen:** {{ $m->name }} ({{ $m->email }})
@if ($m->phone)
**Telefon:** {{ $m->phone }}
@endif
@if ($m->organization)
**Kurum:** {{ $m->organization }}
@endif
@if ($m->topic)
**Konu:** {{ $m->topic }}
@endif

<x-mail::panel>
{{ $m->body }}
</x-mail::panel>

<x-mail::button :url="url('/yonetim/mesajlar')">
Yönetim panelinde aç
</x-mail::button>

Bu e-postayı yanıtladığınızda yanıt doğrudan gönderene gider.
</x-mail::message>
