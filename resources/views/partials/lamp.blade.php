{{-- Ayaklı abajur: ışığı söze düşer. Konum/açı JS ile hesaplanır (app.js → "Abajur"). --}}
<div class="lamp-room" aria-hidden="true"></div>
<div class="lamp-spot" aria-hidden="true"></div>
<div class="lamp-beam" aria-hidden="true"></div>
<div class="lamp-dust" aria-hidden="true">
    @for ($i = 0; $i < 16; $i++)
        <i style="--x: {{ (37 * $i + 11) % 90 + 5 }}%; --y: {{ (53 * $i + 23) % 80 + 12 }}%; --s: {{ 1.4 + ($i % 4) * .7 }}px; --d: {{ 9 + ($i * 7) % 11 }}s; --dl: -{{ ($i * 13) % 17 }}s"></i>
    @endfor
</div>
<div class="lamp">
    <svg viewBox="0 0 300 800" preserveAspectRatio="xMidYMax meet" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="lmp-brass" x1="0" x2="1">
                <stop offset="0" stop-color="#5E4419"/><stop offset=".42" stop-color="#D9B46A"/><stop offset=".55" stop-color="#F6E1AC"/><stop offset="1" stop-color="#7A5B26"/>
            </linearGradient>
            <linearGradient id="lmp-brass-v" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#F1D79C"/><stop offset=".5" stop-color="#B8924D"/><stop offset="1" stop-color="#5E4419"/>
            </linearGradient>
            <linearGradient id="lmp-fabric" x1="0" x2="1">
                <stop offset="0" stop-color="#B9A27A"/><stop offset=".38" stop-color="#EEDDB8"/><stop offset=".62" stop-color="#FBEFD3"/><stop offset="1" stop-color="#B49B70"/>
            </linearGradient>
            <radialGradient id="lmp-bulb" cx=".5" cy=".5" r=".5">
                <stop offset="0" stop-color="#FFFBEF"/><stop offset=".35" stop-color="#FFE3A6"/><stop offset="1" stop-color="#FFC56E" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="lmp-halo" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#FFD08A" stop-opacity=".75"/><stop offset=".45" stop-color="#FFC778" stop-opacity=".3"/><stop offset="1" stop-color="#FFC070" stop-opacity="0"/></radialGradient>
            <filter id="lmp-shadow" x="-30%" y="-300%" width="160%" height="700%"><feGaussianBlur stdDeviation="6"/></filter>
        </defs>

        {{-- yer gölgesi --}}
        <ellipse cx="100" cy="789" rx="92" ry="7" fill="#000" opacity=".45" filter="url(#lmp-shadow)"/>
        {{-- taban --}}
        <path d="M44 788 C46 772 70 766 100 765 C130 766 154 772 156 788 Z" fill="url(#lmp-brass)"/>
        <ellipse cx="100" cy="788" rx="56" ry="4.5" fill="#4A3512"/>
        <ellipse cx="100" cy="766" rx="13" ry="3" fill="#F3DCA4" opacity=".7"/>
        {{-- gövde ve halkalar --}}
        <rect x="96.5" y="176" width="7" height="592" rx="3" fill="url(#lmp-brass)"/>
        <rect x="92.5" y="468" width="15" height="9" rx="2.5" fill="url(#lmp-brass)"/>
        <rect x="93.5" y="742" width="13" height="8" rx="2.5" fill="url(#lmp-brass)"/>
        {{-- mafsal ve kol --}}
        <circle cx="100" cy="172" r="8.5" fill="url(#lmp-brass-v)"/>
        <path d="M100 172 C108 120 150 104 190 121" fill="none" stroke="url(#lmp-brass-v)" stroke-width="5" stroke-linecap="round"/>

        {{-- başlık (pileli kumaş); JS söze doğru çevirir --}}
        <g class="lamp-head" transform="translate(190 122) rotate(-50)">
            <ellipse class="lamp-halo" cx="0" cy="98" rx="120" ry="58" fill="url(#lmp-halo)"/>
            <ellipse cx="0" cy="88" rx="58" ry="10" fill="#3A2A12" opacity=".55"/>
            <path class="lamp-fabric" d="M-26 0 L26 0 L58 88 L-58 88 Z" fill="url(#lmp-fabric)"/>
            <g stroke="#7A6038" stroke-opacity=".28" stroke-width=".9">
                @for ($p = 1; $p < 9; $p++)
                    <line x1="{{ -26 + $p * 52 / 9 }}" y1="1" x2="{{ -58 + $p * 116 / 9 }}" y2="87"/>
                @endfor
            </g>
            <path class="lamp-shade-dark" d="M-26 0 L26 0 L58 88 L-58 88 Z" fill="#140E06"/>
            <line x1="-26" y1="0" x2="26" y2="0" stroke="url(#lmp-brass)" stroke-width="2.4" stroke-linecap="round"/>
            <ellipse class="lamp-bulb" cx="0" cy="89" rx="57" ry="9.5" fill="url(#lmp-bulb)"/>
            <path d="M-58 88 L58 88" stroke="url(#lmp-brass)" stroke-width="2.6" stroke-linecap="round"/>
        </g>

        {{-- çekme ipi --}}
        <g class="lamp-pull">
            <line class="lamp-string" x1="228" y1="210" x2="228" y2="284" stroke="#C9A867" stroke-width="1.3"/>
            <circle class="lamp-bead" cx="228" cy="289" r="5.5" fill="url(#lmp-brass-v)"/>
        </g>
    </svg>
   <button type="button" class="lamp-cord" aria-pressed="true" aria-label="{{ __('site.lamp_toggle') }}" title="{{ __('site.lamp_toggle') }}"></button>
</div>
