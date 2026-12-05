{{--
    XBot — The System Companion (Original XProject Mascot System)
    Soft-3D layered SVG with 14 unique contextual expressions & lightweight GPU animations.
--}}
@php
    $expression = $error['mascot'] ?? 'explorer';
    $status = (int) ($error['status'] ?? 500);
    $uid = 'xbot-' . $status . '-' . preg_replace('/[^a-z0-9]/i', '', $expression);
    $accentFrom = $error['theme']['grad_from'] ?? '#4f46e5';
    $accentTo = $error['theme']['grad_to'] ?? '#7c3aed';
    $visorGlow = $error['theme']['visor_glow'] ?? '#818cf8';
    $beacon = $error['theme']['beacon'] ?? '#6366f1';
@endphp

<div class="xp-mascot-stage" data-mascot-expression="{{ $expression }}" aria-hidden="true">
    <div class="xp-mascot-halo"></div>

    <svg class="xp-mascot-svg"
         viewBox="0 0 280 240"
         width="280"
         height="240"
         fill="none"
         xmlns="http://www.w3.org/2000/svg"
         focusable="false"
         role="presentation">
        <defs>
            {{-- Soft 3D Ceramic Shell Gradients --}}
            <linearGradient id="{{ $uid }}-shell" x1="76" y1="44" x2="204" y2="196" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#ffffff" />
                <stop offset="52%" stop-color="#eef2ff" />
                <stop offset="100%" stop-color="#cbd5e1" />
            </linearGradient>
            <linearGradient id="{{ $uid }}-shell-rim" x1="76" y1="48" x2="204" y2="194" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#ffffff" stop-opacity="0.95" />
                <stop offset="100%" stop-color="#94a3b8" stop-opacity="0.45" />
            </linearGradient>
            <linearGradient id="{{ $uid }}-body" x1="94" y1="138" x2="186" y2="210" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#f8fafc" />
                <stop offset="65%" stop-color="#e2e8f0" />
                <stop offset="100%" stop-color="#cbd5e1" />
            </linearGradient>
            <linearGradient id="{{ $uid }}-visor" x1="88" y1="68" x2="192" y2="132" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#0f172a" />
                <stop offset="60%" stop-color="#1e293b" />
                <stop offset="100%" stop-color="#020617" />
            </linearGradient>
            <linearGradient id="{{ $uid }}-accent" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="{{ $accentFrom }}" />
                <stop offset="100%" stop-color="{{ $accentTo }}" />
            </linearGradient>
            <radialGradient id="{{ $uid }}-glow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="{{ $visorGlow }}" stop-opacity="0.55" />
                <stop offset="100%" stop-color="{{ $visorGlow }}" stop-opacity="0" />
            </radialGradient>
            <filter id="{{ $uid }}-soft-glow" x="-30%" y="-30%" width="160%" height="160%">
                <feGaussianBlur stdDeviation="3.2" result="blur" />
                <feMerge>
                    <feMergeNode in="blur" />
                    <feMergeNode in="SourceGraphic" />
                </feMerge>
            </filter>
        </defs>

        {{-- Orbiting Accent Rings & Ambient Particles --}}
        <g class="xp-xbot-orbit">
            <ellipse cx="140" cy="122" rx="108" ry="38" stroke="{{ $visorGlow }}" stroke-opacity="0.22" stroke-width="1.2" stroke-dasharray="5 7" transform="rotate(-11 140 122)" />
            <circle cx="44" cy="88" r="3.5" fill="{{ $visorGlow }}" fill-opacity="0.65" />
            <circle cx="236" cy="150" r="4" fill="{{ $beacon }}" fill-opacity="0.55" />
            <circle cx="222" cy="64" r="2.5" fill="{{ $visorGlow }}" fill-opacity="0.7" />
        </g>

        {{-- Grounded Floating Shadow --}}
        <ellipse class="xp-xbot-shadow" cx="140" cy="218" rx="54" ry="10" fill="#0f172a" fill-opacity="0.16" />

        {{-- Main Floating XBot Chassis --}}
        <g class="xp-xbot-float">
            {{-- Antenna & Beacon Orb --}}
            <g class="xp-xbot-antenna">
                <path d="M140 46V27" stroke="#94a3b8" stroke-width="4" stroke-linecap="round" />
                <circle cx="140" cy="22" r="13" fill="url(#{{ $uid }}-glow)" class="xp-xbot-beacon-pulse" />
                <circle cx="140" cy="22" r="6.5" fill="url(#{{ $uid }}-accent)" stroke="#ffffff" stroke-width="1.5" />
                <circle cx="138" cy="20" r="1.8" fill="#ffffff" fill-opacity="0.85" />
            </g>

            {{-- Floating Torso / Lower Capsule --}}
            <g class="xp-xbot-torso">
                <path d="M104 146C104 139.373 109.373 134 116 134H164C170.627 134 176 139.373 176 146V168C176 184.569 162.569 198 146 198H134C117.431 198 104 184.569 104 168V146Z"
                      fill="url(#{{ $uid }}-body)"
                      stroke="url(#{{ $uid }}-shell-rim)"
                      stroke-width="2" />
                {{-- Chest Core Emblem --}}
                <rect x="125" y="153" width="30" height="22" rx="11" fill="#0f172a" fill-opacity="0.88" />
                <circle cx="140" cy="164" r="5.5" fill="{{ $visorGlow }}" filter="url(#{{ $uid }}-soft-glow)" />
                <circle cx="140" cy="164" r="2.2" fill="#ffffff" />
                {{-- Floating Side Arms / Stabilizer Pods --}}
                <rect x="84" y="148" width="13" height="28" rx="6.5" fill="url(#{{ $uid }}-body)" stroke="url(#{{ $uid }}-shell-rim)" stroke-width="1.6" transform="rotate(10 90 162)" />
                <rect x="183" y="148" width="13" height="28" rx="6.5" fill="url(#{{ $uid }}-body)" stroke="url(#{{ $uid }}-shell-rim)" stroke-width="1.6" transform="rotate(-10 190 162)" />
            </g>

            {{-- XBot Head Assembly (Gentle Tilt) --}}
            <g class="xp-xbot-head">
                {{-- Side Ear Acoustic Pods --}}
                <rect x="66" y="79" width="14" height="36" rx="7" fill="url(#{{ $uid }}-accent)" />
                <rect x="69" y="87" width="4" height="20" rx="2" fill="#ffffff" fill-opacity="0.55" />
                <rect x="200" y="79" width="14" height="36" rx="7" fill="url(#{{ $uid }}-accent)" />
                <rect x="207" y="87" width="4" height="20" rx="2" fill="#ffffff" fill-opacity="0.55" />

                {{-- Ceramic Rounded Head Shell --}}
                <rect x="76" y="45" width="128" height="96" rx="38"
                      fill="url(#{{ $uid }}-shell)"
                      stroke="url(#{{ $uid }}-shell-rim)"
                      stroke-width="2.2" />

                {{-- Top Specular Highlight --}}
                <path d="M104 54C116 49 164 49 176 54" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round" stroke-opacity="0.85" />

                {{-- Recessed Obsidian OLED Visor --}}
                <rect x="89" y="62" width="102" height="62" rx="24" fill="url(#{{ $uid }}-visor)" stroke="#334155" stroke-width="1.5" />
                {{-- Subtle Visor Glass Sheen --}}
                <path d="M104 68H154C144 74 126 78 100 80C100 73 101.5 70 104 68Z" fill="#ffffff" fill-opacity="0.08" />

                {{-- ============================================================
                     EXPRESSIVE OLED EYES & MOUTH (14 DISTINCT EXPRESSIONS)
                     ============================================================ --}}
                @switch($expression)
                    @case('confused')
                        {{-- 400: Asymmetric puzzled eyes + wavy mouth --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <circle cx="121" cy="91" r="8.5" stroke="{{ $visorGlow }}" stroke-width="3.2" />
                            <circle cx="122" cy="90" r="2.6" fill="#ffffff" />
                            <circle cx="159" cy="89" r="5.5" fill="{{ $visorGlow }}" />
                            <path d="M113 78L128 81" stroke="{{ $visorGlow }}" stroke-width="2.4" stroke-linecap="round" />
                            <path d="M151 79L167 76" stroke="{{ $visorGlow }}" stroke-width="2.4" stroke-linecap="round" />
                            <path d="M132 108C135 105 139 111 142 108C145 105 148 109 150 107" stroke="{{ $visorGlow }}" stroke-width="2.5" stroke-linecap="round" />
                        </g>
                        @break

                    @case('identity')
                        {{-- 401 / 402: Focused friendly alert eyes --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <rect x="113" y="83" width="14" height="17" rx="7" fill="{{ $visorGlow }}" />
                            <rect x="153" y="83" width="14" height="17" rx="7" fill="{{ $visorGlow }}" />
                            <circle cx="118" cy="88" r="2.3" fill="#ffffff" />
                            <circle cx="158" cy="88" r="2.3" fill="#ffffff" />
                            <path d="M133 108H147" stroke="{{ $visorGlow }}" stroke-width="2.6" stroke-linecap="round" />
                        </g>
                        @break

                    @case('guardian')
                        {{-- 403: Determined shielded guardian visor --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <path d="M111 86L129 90V96C129 98.5 126.5 100 123 100H116C113 100 111 98 111 95V86Z" fill="{{ $visorGlow }}" />
                            <path d="M169 86L151 90V96C151 98.5 153.5 100 157 100H164C167 100 169 98 169 95V86Z" fill="{{ $visorGlow }}" />
                            <path d="M132 109C137 107 143 107 148 109" stroke="{{ $visorGlow }}" stroke-width="2.6" stroke-linecap="round" />
                        </g>
                        @break

                    @case('explorer')
                        {{-- 404: Wide curious searching eyes looking slightly right-up --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <ellipse cx="121" cy="91" rx="8.5" ry="10.5" fill="{{ $visorGlow }}" />
                            <ellipse cx="159" cy="91" rx="8.5" ry="10.5" fill="{{ $visorGlow }}" />
                            <circle cx="124" cy="87" r="3" fill="#ffffff" />
                            <circle cx="162" cy="87" r="3" fill="#ffffff" />
                            <circle cx="140" cy="108" r="3" stroke="{{ $visorGlow }}" stroke-width="2.2" />
                        </g>
                        @break

                    @case('method')
                        {{-- 405: Raised eyebrow analytical eyes --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <rect x="113" y="86" width="15" height="12" rx="6" fill="{{ $visorGlow }}" />
                            <rect x="152" y="83" width="15" height="15" rx="7.5" fill="{{ $visorGlow }}" />
                            <path d="M112 80H129" stroke="{{ $visorGlow }}" stroke-width="2.4" stroke-linecap="round" />
                            <path d="M151 77C156 74 163 74 168 77" stroke="{{ $visorGlow }}" stroke-width="2.4" stroke-linecap="round" />
                            <path d="M134 108L146 106" stroke="{{ $visorGlow }}" stroke-width="2.5" stroke-linecap="round" />
                        </g>
                        @break

                    @case('timeout-client')
                    @case('gateway-timeout')
                        {{-- 408 / 504: Patient waiting half-lidded eyes --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <path d="M112 91C112 86.5 115.8 84 120.5 84C125.2 84 129 86.5 129 91" stroke="{{ $visorGlow }}" stroke-width="3.6" stroke-linecap="round" />
                            <circle cx="120.5" cy="94" r="3.2" fill="{{ $visorGlow }}" />
                            <path d="M151 91C151 86.5 154.8 84 159.5 84C164.2 84 168 86.5 168 91" stroke="{{ $visorGlow }}" stroke-width="3.6" stroke-linecap="round" />
                            <circle cx="159.5" cy="94" r="3.2" fill="{{ $visorGlow }}" />
                            <circle cx="134" cy="108" r="1.8" fill="{{ $visorGlow }}" />
                            <circle cx="140" cy="108" r="1.8" fill="{{ $visorGlow }}" />
                            <circle cx="146" cy="108" r="1.8" fill="{{ $visorGlow }}" />
                        </g>
                        @break

                    @case('expired')
                        {{-- 419: Surprised glance toward digital clock --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <circle cx="121" cy="90" r="8.5" fill="{{ $visorGlow }}" />
                            <circle cx="159" cy="90" r="8.5" fill="{{ $visorGlow }}" />
                            <circle cx="124" cy="87" r="2.8" fill="#ffffff" />
                            <circle cx="162" cy="87" r="2.8" fill="#ffffff" />
                            <ellipse cx="140" cy="108" rx="4.5" ry="3.2" stroke="{{ $visorGlow }}" stroke-width="2.3" />
                        </g>
                        @break

                    @case('validation')
                        {{-- 422: Analytical eyes checking form lines --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <rect x="112" y="85" width="16" height="14" rx="5" fill="{{ $visorGlow }}" />
                            <rect x="152" y="85" width="16" height="14" rx="5" fill="{{ $visorGlow }}" />
                            <rect x="116" y="89" width="5" height="5" rx="2" fill="#ffffff" />
                            <rect x="156" y="89" width="5" height="5" rx="2" fill="#ffffff" />
                            <path d="M133 108C136 110 144 110 147 108" stroke="{{ $visorGlow }}" stroke-width="2.4" stroke-linecap="round" />
                        </g>
                        @break

                    @case('cooldown')
                        {{-- 429: Calm peaceful zen curved eyes --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <path d="M111 92C114.5 97.5 125.5 97.5 129 92" stroke="{{ $visorGlow }}" stroke-width="3.6" stroke-linecap="round" />
                            <path d="M151 92C154.5 97.5 165.5 97.5 169 92" stroke="{{ $visorGlow }}" stroke-width="3.6" stroke-linecap="round" />
                            <path d="M134 107C137 110 143 110 146 107" stroke="{{ $visorGlow }}" stroke-width="2.5" stroke-linecap="round" />
                        </g>
                        @break

                    @case('repair')
                        {{-- 500: Focused diagnostic eyes with gentle concern --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <path d="M114 85L126 97M126 85L114 97" stroke="{{ $visorGlow }}" stroke-width="3.6" stroke-linecap="round" />
                            <circle cx="159" cy="91" r="8" fill="{{ $visorGlow }}" />
                            <circle cx="161" cy="88" r="2.6" fill="#ffffff" />
                            <path d="M132 110C136 106.5 144 106.5 148 110" stroke="{{ $visorGlow }}" stroke-width="2.6" stroke-linecap="round" />
                        </g>
                        @break

                    @case('gateway')
                        {{-- 502: Syncing eyes linking nodes --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <circle cx="120" cy="91" r="7.5" stroke="{{ $visorGlow }}" stroke-width="3.2" />
                            <circle cx="120" cy="91" r="2.5" fill="#ffffff" />
                            <circle cx="160" cy="91" r="7.5" stroke="{{ $visorGlow }}" stroke-width="3.2" />
                            <circle cx="160" cy="91" r="2.5" fill="#ffffff" />
                            <path d="M133 108H137M143 108H147" stroke="{{ $visorGlow }}" stroke-width="2.6" stroke-linecap="round" />
                        </g>
                        @break

                    @case('maintenance')
                        {{-- 503: Cheerful smiling eyes during planned maintenance --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <path d="M111 94C114.5 87 125.5 87 129 94" stroke="{{ $visorGlow }}" stroke-width="3.8" stroke-linecap="round" />
                            <path d="M151 94C154.5 87 165.5 87 169 94" stroke="{{ $visorGlow }}" stroke-width="3.8" stroke-linecap="round" />
                            <path d="M132 106C136 111 144 111 148 106" stroke="{{ $visorGlow }}" stroke-width="2.8" stroke-linecap="round" />
                        </g>
                        @break

                    @default
                        {{-- 501 / Blueprint: Thoughtful bright OLED eyes --}}
                        <g class="xp-xbot-eyes" filter="url(#{{ $uid }}-soft-glow)">
                            <rect x="113" y="83" width="14" height="16" rx="7" fill="{{ $visorGlow }}" />
                            <rect x="153" y="83" width="14" height="16" rx="7" fill="{{ $visorGlow }}" />
                            <circle cx="118" cy="87" r="2.5" fill="#ffffff" />
                            <circle cx="158" cy="87" r="2.5" fill="#ffffff" />
                            <path d="M133 107C137 110 143 110 147 107" stroke="{{ $visorGlow }}" stroke-width="2.5" stroke-linecap="round" />
                        </g>
                @endswitch
            </g>

            {{-- ============================================================
                 CONTEXTUAL FLOATING HOLOGRAPHIC PROP PER ERROR STATUS
                 ============================================================ --}}
            <g class="xp-xbot-prop">
                @switch($expression)
                    @case('explorer')
                        {{-- 404: Magnifying Glass + Floating Digital Portal Chip --}}
                        <g transform="translate(192 98) rotate(12)">
                            <circle cx="20" cy="20" r="18" fill="{{ $visorGlow }}" fill-opacity="0.16" stroke="url(#{{ $uid }}-accent)" stroke-width="4" />
                            <path d="M13 14C15 11 19 10 23 11" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round" stroke-opacity="0.8" />
                            <path d="M33 33L45 45" stroke="url(#{{ $uid }}-accent)" stroke-width="5.5" stroke-linecap="round" />
                        </g>
                        <g transform="translate(26 112) rotate(-14)">
                            <rect width="34" height="24" rx="7" fill="#0f172a" fill-opacity="0.86" stroke="{{ $visorGlow }}" stroke-width="1.5" />
                            <text x="17" y="16" text-anchor="middle" fill="{{ $visorGlow }}" font-size="11" font-weight="800" font-family="ui-monospace, monospace">404</text>
                        </g>
                        @break

                    @case('guardian')
                        {{-- 403: Holographic Access Shield --}}
                        <g transform="translate(194 114)">
                            <path d="M24 4L44 12V27C44 40 35.5 50 24 54C12.5 50 4 40 4 27V12L24 4Z"
                                  fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="3" />
                            <rect x="17" y="25" width="14" height="11" rx="3" fill="{{ $visorGlow }}" />
                            <path d="M20 25V21C20 18.8 21.8 17 24 17C26.2 17 28 18.8 28 21V25" stroke="{{ $visorGlow }}" stroke-width="2.6" stroke-linecap="round" />
                        </g>
                        @break

                    @case('identity')
                        {{-- 401/402: Floating Digital Identity Keycard --}}
                        <g transform="translate(192 116) rotate(8)">
                            <rect width="50" height="34" rx="8" fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="2.4" />
                            <circle cx="14" cy="15" r="5" fill="{{ $visorGlow }}" />
                            <path d="M8 26C9.5 22.5 18.5 22.5 20 26" stroke="{{ $visorGlow }}" stroke-width="2" stroke-linecap="round" />
                            <rect x="25" y="11" width="17" height="3.5" rx="1.75" fill="#e2e8f0" fill-opacity="0.85" />
                            <rect x="25" y="18" width="12" height="3.5" rx="1.75" fill="{{ $visorGlow }}" fill-opacity="0.7" />
                        </g>
                        @break

                    @case('confused')
                        {{-- 400: Question Hologram Badge + Tilted Packet --}}
                        <g transform="translate(200 72) rotate(10)">
                            <circle cx="18" cy="18" r="16" fill="#0f172a" fill-opacity="0.88" stroke="url(#{{ $uid }}-accent)" stroke-width="2.4" />
                            <text x="18" y="24" text-anchor="middle" fill="{{ $visorGlow }}" font-size="19" font-weight="800" font-family="ui-sans-serif, system-ui">?</text>
                        </g>
                        <g transform="translate(26 122) rotate(-12)">
                            <rect width="36" height="28" rx="7" fill="#0f172a" fill-opacity="0.85" stroke="{{ $visorGlow }}" stroke-width="1.6" />
                            <path d="M9 10H27M9 17H21" stroke="{{ $visorGlow }}" stroke-width="2.2" stroke-linecap="round" />
                        </g>
                        @break

                    @case('method')
                        {{-- 405: Crossed Method Pathway Symbol --}}
                        <g transform="translate(196 112)">
                            <circle cx="22" cy="22" r="20" fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="2.6" />
                            <path d="M13 17H31M27 13L31 17L27 21" stroke="{{ $visorGlow }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M15 29L29 15" stroke="#fb7185" stroke-width="2.8" stroke-linecap="round" />
                        </g>
                        @break

                    @case('expired')
                        {{-- 419: Digital Clock Dial with Refresh Arc --}}
                        <g transform="translate(194 110)">
                            <circle cx="22" cy="22" r="20" fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="2.8" />
                            <path d="M22 12V22L29 26" stroke="{{ $visorGlow }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            <circle cx="22" cy="22" r="2.2" fill="#ffffff" />
                        </g>
                        @break

                    @case('validation')
                        {{-- 422: Floating Form Checklist Card --}}
                        <g transform="translate(194 108) rotate(6)">
                            <rect width="46" height="52" rx="9" fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="2.4" />
                            <path d="M11 16L14 19L19 13" stroke="#34d399" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                            <rect x="24" y="15" width="14" height="3" rx="1.5" fill="#cbd5e1" />
                            <circle cx="14.5" cy="28" r="2.5" fill="#fbbf24" />
                            <rect x="24" y="26.5" width="14" height="3" rx="1.5" fill="{{ $visorGlow }}" />
                            <path d="M12 38L17 43M17 38L12 43" stroke="#fb7185" stroke-width="2.2" stroke-linecap="round" />
                            <rect x="24" y="39" width="11" height="3" rx="1.5" fill="#cbd5e1" fill-opacity="0.7" />
                        </g>
                        @break

                    @case('cooldown')
                        {{-- 429: Floating Zzz & Cooldown Wave --}}
                        <g transform="translate(198 62)">
                            <text x="4" y="20" fill="{{ $visorGlow }}" font-size="14" font-weight="800" font-family="ui-sans-serif, system-ui">z</text>
                            <text x="16" y="12" fill="{{ $visorGlow }}" font-size="18" font-weight="800" font-family="ui-sans-serif, system-ui" opacity="0.85">Z</text>
                            <text x="31" y="4" fill="{{ $visorGlow }}" font-size="13" font-weight="800" font-family="ui-sans-serif, system-ui" opacity="0.65">z</text>
                        </g>
                        <g transform="translate(26 118)">
                            <circle cx="18" cy="18" r="15" fill="#0f172a" fill-opacity="0.85" stroke="url(#{{ $uid }}-accent)" stroke-width="2.2" stroke-dasharray="4 4" />
                            <path d="M14 18H22" stroke="{{ $visorGlow }}" stroke-width="2.6" stroke-linecap="round" />
                        </g>
                        @break

                    @case('repair')
                        {{-- 500: Precision Gear & Diagnostic Spark --}}
                        <g transform="translate(196 112)">
                            <circle cx="22" cy="22" r="20" fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="2.6" />
                            <path d="M27.5 14.5C25.2 12.6 21.8 12.8 19.7 14.9L14.2 20.4L16.8 23L13.5 26.3C12.7 27.1 12.7 28.4 13.5 29.2C14.3 30 15.6 30 16.4 29.2L19.7 25.9L22.3 28.5L27.8 23C29.9 20.9 30.1 17.5 28.2 15.2"
                                  stroke="{{ $visorGlow }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                        </g>
                        <g transform="translate(28 90)">
                            <path d="M14 2L16.5 9.5L24 12L16.5 14.5L14 22L11.5 14.5L4 12L11.5 9.5L14 2Z" fill="{{ $visorGlow }}" fill-opacity="0.8" />
                        </g>
                        @break

                    @case('gateway')
                        {{-- 502: Two Disconnected Server Nodes with Signal Gap --}}
                        <g transform="translate(190 118)">
                            <rect x="0" y="6" width="22" height="28" rx="6" fill="#0f172a" stroke="{{ $visorGlow }}" stroke-width="2" />
                            <circle cx="11" cy="14" r="2" fill="#34d399" />
                            <rect x="34" y="6" width="22" height="28" rx="6" fill="#0f172a" stroke="{{ $visorGlow }}" stroke-width="2" />
                            <circle cx="45" cy="14" r="2" fill="#fb7185" />
                            <path d="M25 20H31" stroke="#fbbf24" stroke-width="2.6" stroke-linecap="round" stroke-dasharray="2 3" />
                        </g>
                        @break

                    @case('maintenance')
                        {{-- 503: Calibration Gear in Serene Cyan --}}
                        <g transform="translate(194 110)">
                            <circle cx="22" cy="22" r="20" fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="2.6" />
                            <circle cx="22" cy="22" r="8" stroke="{{ $visorGlow }}" stroke-width="3" stroke-dasharray="4 3" class="xp-xbot-gear" />
                            <circle cx="22" cy="22" r="3" fill="#ffffff" />
                        </g>
                        @break

                    @case('timeout-client')
                    @case('gateway-timeout')
                        {{-- 408 / 504: Hourglass Timer Module --}}
                        <g transform="translate(196 110)">
                            <circle cx="22" cy="22" r="20" fill="#0f172a" fill-opacity="0.9" stroke="url(#{{ $uid }}-accent)" stroke-width="2.6" />
                            <path d="M15 13H29M15 31H29M17 13C17 18.5 22 20 22 22C22 24 17 25.5 17 31M27 13C27 18.5 22 20 22 22C22 24 27 25.5 27 31"
                                  stroke="{{ $visorGlow }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                        </g>
                        @break

                    @default
                        {{-- 501: Wireframe Blueprint Cube --}}
                        <g transform="translate(194 110)">
                            <polygon points="22,6 38,15 38,33 22,42 6,33 6,15" fill="#0f172a" fill-opacity="0.88" stroke="{{ $visorGlow }}" stroke-width="2.2" stroke-linejoin="round" />
                            <path d="M6 15L22 24L38 15M22 24V42" stroke="{{ $visorGlow }}" stroke-width="1.8" stroke-dasharray="3 2" />
                        </g>
                @endswitch
            </g>
        </g>
    </svg>
</div>
