{{-- Middle-section artwork only; the hero and shared icons remain unchanged. --}}
<svg class="home-middle-icon" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
    <g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        @switch($name)
            @case('consultation')
                <path d="M9 30V15l22-9 22 9v10M14 28V18l17-7 17 7v7M9 30h24M14 30v25h19M22 55V37h10"/>
                <path d="M39 28h14a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5h-5l-9 8v-8a5 5 0 0 1-5-5V33a5 5 0 0 1 5-5Z"/>
                <path d="M41 35h10M41 41h7"/>
                @break
            @case('reception')
                <rect x="13" y="10" width="38" height="48" rx="4"/>
                <path d="M24 10V6h16v9H24zM19 23h3M28 23h16M19 32h3M28 32h16M19 41h3M28 41h16M19 50h3M28 50h10"/>
                @break
            @case('appraisal')
                <circle cx="27" cy="27" r="20"/><path d="m41 41 16 16M44 40l14 14"/>
                <path d="m16 24 5-7h12l5 7-11 14zM16 24h22M21 17l6 21 6-21M22 24l5-7 5 7"/>
                @break
            @case('quote')
                <path d="M37 6H12v52h37V31M37 6v12h12L37 6ZM20 25h12M20 33h8M20 43h8M20 50h20"/>
                <path d="m36 37 15-15 6 6-15 15-9 3zM48 25l6 6M36 37l6 6"/>
                @break
            @case('identity')
                <rect x="6" y="13" width="52" height="38" rx="4"/>
                <path d="M6 20h52M11 46h22M39 29h12M39 36h12M39 43h7"/>
                <circle cx="22" cy="30" r="5"/><path d="M13 43v-2c0-4 4-7 9-7s9 3 9 7v2"/>
                @break
            @case('payment')
                <path d="M6 13h45v29H6zM11 19c3 0 5-1 5-3h25c0 2 2 3 5 3v16c-3 0-5 1-5 3H16c0-2-2-3-5-3zM10 47h28"/>
                <ellipse cx="28" cy="27" rx="6" ry="8"/>
                <ellipse cx="49" cy="43" rx="9" ry="4"/><path d="M40 43v6c0 2 4 4 9 4s9-2 9-4v-6M40 49v5c0 2 4 4 9 4s9-2 9-4v-5"/>
                @break
            @case('market')
                <path d="M7 6v51h51M14 48V34h8v14M29 48V26h8v22M44 48V15h8v33M13 25l16-12 9 4L56 6M46 6h10v10"/>
                @break
            @case('chat')
                <path d="M11 8h37a6 6 0 0 1 6 6v25a6 6 0 0 1-6 6H28L15 56V45h-4a5 5 0 0 1-5-5V13a5 5 0 0 1 5-5Z"/>
                <path d="M16 20h27M16 29h27M16 37h17"/>
                @break
        @endswitch
    </g>
</svg>
