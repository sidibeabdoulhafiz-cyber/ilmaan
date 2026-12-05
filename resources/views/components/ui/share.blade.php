@props(['url', 'title', 'text' => null, 'label' => 'Partager', 'tone' => 'light'])
@php
    // Share links are plain addresses: nothing is loaded from the networks until the visitor chooses one.
    $message = trim(($text ?: $title).' '.$url);
    $targets = [
        'WhatsApp' => 'https://wa.me/?text='.rawurlencode($message),
        'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url),
        'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($url),
        'X' => 'https://x.com/intent/post?text='.rawurlencode($text ?: $title).'&url='.rawurlencode($url),
        'Email' => 'mailto:?subject='.rawurlencode($title).'&body='.rawurlencode($message),
    ];
@endphp
{{-- On a phone the system share sheet opens; elsewhere (or without script) the list below. --}}
<details {{ $attributes->merge(['class' => 'share relative']) }} data-share data-url="{{ $url }}" data-title="{{ $title }}" data-text="{{ $text ?: $title }}">
    <summary @class(['btn cursor-pointer list-none', 'btn-outline' => $tone === 'light', 'btn-ghost-inverse' => $tone === 'dark'])>
        <x-ui.icon name="share" class="size-5" /><span>{{ $label }}</span>
    </summary>
    <div class="share-panel" role="group" aria-label="{{ $label }}">
        <ul class="grid">
            @foreach ($targets as $name => $href)
                <li><a href="{{ $href }}" class="menu-link" target="_blank" rel="noopener noreferrer">{{ $name }}</a></li>
            @endforeach
            <li><button type="button" class="menu-link w-full text-left" data-copy>Copier le lien</button></li>
        </ul>
        <p class="sr-only" role="status" data-copied></p>
    </div>
</details>
@once
    @push('scripts')
        <script>
            (() => {
                document.querySelectorAll('[data-share]').forEach((box) => {
                    const data = { title: box.dataset.title, text: box.dataset.text, url: box.dataset.url };
                    box.querySelector('summary').addEventListener('click', (e) => {
                        if (!navigator.share) return; // the list opens
                        e.preventDefault();
                        navigator.share(data).catch(() => {});
                    });
                    box.querySelector('[data-copy]').addEventListener('click', async (e) => {
                        try { await navigator.clipboard.writeText(data.url); } catch (err) { return; }
                        e.currentTarget.textContent = 'Lien copié';
                        box.querySelector('[data-copied]').textContent = 'Lien copié';
                    });
                });
                addEventListener('click', (e) => document.querySelectorAll('[data-share][open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; }));
            })();
        </script>
    @endpush
@endonce
