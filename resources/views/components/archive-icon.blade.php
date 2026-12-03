@props(['type' => 'photo'])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
    @switch($type)
        @case('document') @case('letter')
            <path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 15h6M9 18h4"/>
            @break
        @case('clipping')
            <path d="M4 5h13v14H4zM17 8h3v9a2 2 0 0 1-2 2"/><path d="M7 8h7M7 11h7M7 14h4"/>
            @break
        @case('video')
            <rect x="3" y="6" width="13" height="12"/><path d="m16 10 5-3v10l-5-3"/>
            @break
        @case('audio')
            <path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>
            @break
        @case('award')
            <circle cx="12" cy="9" r="5"/><path d="M8.5 13 7 21l5-3 5 3-1.5-8"/>
            @break
        @default
            <rect x="3" y="5" width="18" height="14"/><circle cx="9" cy="10" r="1.8"/><path d="m3 17 5-5 4 4 3-3 6 6"/>
    @endswitch
</svg>
