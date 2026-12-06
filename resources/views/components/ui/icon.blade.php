@props(['name', 'class' => 'size-4'])
{{-- Minimal stroke icon set (1.75 px), drawn for this product: one visual language everywhere. --}}
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('arrow')<path d="M5 12h14M13 6l6 6-6 6"/>@break
        @case('arrow-left')<path d="M19 12H5M11 6l-6 6 6 6"/>@break
        @case('arrow-up-right')<path d="M7 17 17 7M8 7h9v9"/>@break
        @case('menu')<path d="M4 7h16M4 12h16M4 17h10"/>@break
        @case('close')<path d="M6 6l12 12M18 6 6 18"/>@break
        @case('home')<path d="M4 11.5 12 5l8 6.5V20a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>@break
        @case('brief')<path d="M8 4h8M9 4v2h6V4M6 6h12v14H6zM9 11h6M9 15h4"/>@break
        @case('wallet')<path d="M4 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a1 1 0 0 1-1-1zM4 7l11-3v3M16 13.5h.01"/>@break
        @case('chat')<path d="M5 5h14v10H9l-4 4z"/>@break
        @case('user')<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20c1.5-3.5 4.5-5 8-5s6.5 1.5 8 5"/>@break
        @case('check')<path d="m5 12.5 4.5 4.5L19 7.5"/>@break
        @case('alert')<path d="M12 8v5M12 16.5v.01M10.3 4.3 3 17a2 2 0 0 0 1.7 3h14.6a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0z"/>@break
        @case('download')<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>@break
        @case('mail')<path d="M4 6h16v12H4zM4 7l8 6 8-6"/>@break
        @case('phone')<path d="M6 4h3l1.5 4-2 1.5a11 11 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2 2A16 16 0 0 1 4 6a2 2 0 0 1 2-2z"/>@break
        @case('logout')<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>@break
        @case('layers')<path d="m12 4 8 4-8 4-8-4zM4 12l8 4 8-4M4 16l8 4 8-4"/>@break
        @case('link')<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>@break
        @case('heart')<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>@break
        @case('expand')<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>@break
        @case('trash')<path d="M5 7h14M10 7V5h4v2M7 7l1 13h8l1-13M10 11v5M14 11v5"/>@break
        @case('whatsapp')<path fill="currentColor" stroke="none" d="M12 2.2a9.8 9.8 0 0 0-8.4 14.8L2.2 21.8l4.9-1.3A9.8 9.8 0 1 0 12 2.2zm0 17.9a8.1 8.1 0 0 1-4.1-1.1l-.3-.2-2.9.8.8-2.8-.2-.3A8.1 8.1 0 1 1 12 20.1zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.3.8 3.2.7a2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.2-.2-.5-.3z"/>@break
        @case('share')<path d="M12 15V4M8 8l4-4 4 4M5 13v6a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-6"/>@break
        @case('bell')<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15zM10 20.5a2 2 0 0 0 4 0"/>@break
        @case('clock')<path d="M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z"/>@break
    @endswitch
</svg>
