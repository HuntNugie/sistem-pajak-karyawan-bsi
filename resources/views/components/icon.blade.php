@props(['name'])
<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard') <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/> @break
        @case('users') <circle cx="9" cy="7" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M17 4a3 3 0 0 1 0 6m2 4a5 5 0 0 1 2 4v2"/> @break
        @case('briefcase') <rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V4h8v3M3 13h18m-11 0v2h4v-2"/> @break
        @case('settings') <path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="2" fill="currentColor"/><circle cx="16" cy="12" r="2" fill="currentColor"/><circle cx="10" cy="17" r="2" fill="currentColor"/> @break
        @case('wallet') <path d="M20 9V6a2 2 0 0 0-2-2H6a3 3 0 0 0 0 6h15v10H6a3 3 0 0 1-3-3V7m14 8h1"/> @break
        @case('calculator') <rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8m-8 4h1m6 0h1m-8 4h1m6 0h1m-8 3h1m6 0h1"/> @break
        @case('report') <path d="M5 3h10l4 4v14H5zm9 0v5h5M8 12h8m-8 4h8"/> @break
        @case('panel-left-open') <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m5-11 3 3-3 3"/> @break
        @case('panel-left-close') <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m8-11-3 3 3 3"/> @break
        @case('chevron-down') <path d="m6 9 6 6 6-6"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @default <path d="M3 6h18M3 12h18M3 18h18"/>
    @endswitch
</svg>
