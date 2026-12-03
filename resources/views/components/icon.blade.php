@props(['name', 'class' => 'h-5 w-5'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
    @switch($name)
        @case('dashboard')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75A1.75 1.75 0 0 1 5.5 5h4A1.75 1.75 0 0 1 11.25 6.75v2.5A1.75 1.75 0 0 1 9.5 11h-4A1.75 1.75 0 0 1 3.75 9.25v-2.5Zm0 9A1.75 1.75 0 0 1 5.5 14h4a1.75 1.75 0 0 1 1.75 1.75v2.5A1.75 1.75 0 0 1 9.5 20h-4a1.75 1.75 0 0 1-1.75-1.75v-2.5Zm9-9A1.75 1.75 0 0 1 14.5 5h4A1.75 1.75 0 0 1 20.25 6.75v2.5A1.75 1.75 0 0 1 18.5 11h-4a1.75 1.75 0 0 1-1.75-1.75v-2.5Zm0 9A1.75 1.75 0 0 1 14.5 14h4a1.75 1.75 0 0 1 1.75 1.75v2.5A1.75 1.75 0 0 1 18.5 20h-4a1.75 1.75 0 0 1-1.75-1.75v-2.5Z" />
            @break
        @case('vessel')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75v12m0 0c-2.2 1.6-4.2 1.8-6.6.9a.75.75 0 0 1-.49-.74l.7-6.16a.75.75 0 0 1 .74-.66h11.3a.75.75 0 0 1 .74.66l.7 6.16a.75.75 0 0 1-.49.74c-2.4.9-4.4.7-6.6-.9Zm-4-6.75h8M12 3v3.75" />
            @break
        @case('asset')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15.75a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12a7.5 7.5 0 0 0-.14-1.47l2.1-1.64-2.25-3.9-2.48 1a7.5 7.5 0 0 0-2.53-1.47L13.8 2h-4.5l-.4 2.52a7.5 7.5 0 0 0-2.53 1.47l-2.48-1-2.25 3.9 2.1 1.64a7.5 7.5 0 0 0 0 2.94l-2.1 1.64 2.25 3.9 2.48-1a7.5 7.5 0 0 0 2.53 1.47l.4 2.52h4.5l.4-2.52a7.5 7.5 0 0 0 2.53-1.47l2.48 1 2.25-3.9-2.1-1.64c.09-.48.14-.97.14-1.47Z" />
            @break
        @case('plan')
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3.75v3M17.25 3.75v3M4.5 9h15M5.25 5.25h13.5A1.75 1.75 0 0 1 20.5 7v11.25a1.75 1.75 0 0 1-1.75 1.75H5.25a1.75 1.75 0 0 1-1.75-1.75V7A1.75 1.75 0 0 1 5.25 5.25Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 13h3m-3 3.25h7.5M14.25 13h1.5" />
            @break
        @case('readings')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 18.75a7.5 7.5 0 1 1 15 0" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m12 14.25 3.75-3.75M12 18.75a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z" />
            @break
        @case('work-orders')
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5h6a1.5 1.5 0 0 1 1.5 1.5v.75h1.5A1.5 1.5 0 0 1 19.5 8.25v10.5a1.5 1.5 0 0 1-1.5 1.5H6a1.5 1.5 0 0 1-1.5-1.5V8.25A1.5 1.5 0 0 1 6 6.75h1.5V6A1.5 1.5 0 0 1 9 4.5Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75h6M8.25 11.25h7.5m-7.5 3h5.25" />
            @break
        @case('spares')
            <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8.25 4.5v9L12 21l-8.25-4.5v-9L12 3Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 7.5 8.25 4.5 8.25-4.5M12 12v9" />
            @break
        @case('reports')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5h15M6.75 16.5v-4.25m4.5 4.25V7.5m4.5 9V10.5m4.5 6V4.5" />
            @break
        @case('audit')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5.25 5.75v5.5c0 4.2 2.8 7.55 6.75 8.75 3.95-1.2 6.75-4.55 6.75-8.75v-5.5L12 3Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m9 11.75 2 2 4-4" />
            @break
        @case('users')
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.5v-1.75a3.75 3.75 0 0 0-3.75-3.75h-3A3.75 3.75 0 0 0 4.5 17.75v1.75m14.25 0v-1.75a3.75 3.75 0 0 0-2.81-3.63M14.25 4.58a3.75 3.75 0 0 1 0 7.34M13.5 7.5a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
            @break
        @case('menu')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            @break
        @case('close')
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
            @break
        @case('sun')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25M12 18.75V21M4.72 4.72l1.59 1.59m11.38 11.38 1.59 1.59M3 12h2.25m13.5 0H21M4.72 19.28l1.59-1.59M17.69 6.31l1.59-1.59M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
            @break
        @case('moon')
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.75A8.25 8.25 0 0 1 11.25 3a8.25 8.25 0 1 0 9.75 9.75Z" />
            @break
        @case('panel-left')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 5.25h15v13.5h-15V5.25Zm4.5 0v13.5" />
            @break
        @case('logout')
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V6.75A1.75 1.75 0 0 0 14 5H5.75A1.75 1.75 0 0 0 4 6.75v10.5A1.75 1.75 0 0 0 5.75 19H14a1.75 1.75 0 0 0 1.75-1.75V15M9 12h11.25m0 0-3-3m3 3-3 3" />
            @break
        @case('anchor')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Zm0 0V21m0 0c-4.14 0-7.5-3.36-7.5-7.5M12 21c4.14 0 7.5-3.36 7.5-7.5M4.5 13.5H7.5m9 0h3" />
            @break
        @case('chevron-right')
            <path stroke-linecap="round" stroke-linejoin="round" d="m9 5.25 6.75 6.75L9 18.75" />
            @break
        @default
            <circle cx="12" cy="12" r="8.25" />
    @endswitch
</svg>
