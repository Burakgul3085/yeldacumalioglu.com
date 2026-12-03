@props(['platform' => 'web'])
{{-- İnce çizgili, tasarımla uyumlu sosyal medya simgeleri (currentColor) --}}
<svg {{ $attributes->merge(['class' => 'social-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($platform)
        @case('instagram')
            <rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r=".6" fill="currentColor"/>
            @break
        @case('linkedin')
            <rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M7.5 10.5v6M7.5 7.4v.1M11.2 16.5v-6M11.2 13.2c0-1.6 1-2.7 2.5-2.7s2.3 1 2.3 2.7v3.3"/>
            @break
        @case('x')
            <path d="M4 4l16 16M20 4L4 20" stroke-width="1.4"/>
            @break
        @case('facebook')
            <path d="M14.5 21v-7.5H17l.4-3h-2.9V8.7c0-.9.3-1.5 1.5-1.5h1.5V4.6c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8v2.2H9v3h2.6V21"/>
            @break
        @case('youtube')
            <rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/><path d="M10.2 9.4l4.6 2.6-4.6 2.6z"/>
            @break
        @case('tiktok')
            <path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.4 2.6 2.1 4.3 5 4.6"/>
            @break
        @case('spotify')
            <circle cx="12" cy="12" r="9"/><path d="M7.5 9.6c3-.9 6.5-.6 9 .9M8 12.6c2.5-.7 5.3-.4 7.3.8M8.6 15.4c2-.5 3.9-.3 5.5.6"/>
            @break
        @default
            <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.6 3.8 5.6 3.8 9s-1.2 6.4-3.8 9c-2.6-2.6-3.8-5.6-3.8-9S9.4 5.6 12 3z"/>
    @endswitch
</svg>
