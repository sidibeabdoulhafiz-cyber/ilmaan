@php
    $contacts = (array) $settings->get('contacts', []);
@endphp
<footer class="site-footer">
    <div class="container-page grid gap-8 py-10 md:grid-cols-4">
        <div class="md:col-span-2">
            <p class="font-display text-lg font-bold">{{ $settings->get('header.logo_text', $entity->name) }}</p>
            @if ($about = $settings->get('footer.about'))
                <p class="mt-2 max-w-prose text-sm opacity-90">{{ $about }}</p>
            @endif
            @if ($signature = $settings->get('signature'))
                <p class="mt-3 text-sm italic opacity-90">{{ $signature }}</p>
            @endif
        </div>

        @foreach ($settings->list('footer.columns') as $column)
            <nav aria-label="{{ $column['title'] ?? '' }}">
                <p class="font-semibold">{{ $column['title'] ?? '' }}</p>
                <ul class="mt-2 grid gap-1 text-sm">
                    @foreach ((array) ($column['links'] ?? []) as $link)
                        <li><a href="{{ $link['url'] ?? '#' }}" class="tap footer-link">{{ $link['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach

        @if (array_filter($contacts))
            <div>
                <p class="font-semibold">{{ $settings->get('labels.contact', 'Contact') }}</p>
                <ul class="mt-2 grid gap-1 text-sm">
                    @if (! empty($contacts['email']))
                        <li><a href="mailto:{{ $contacts['email'] }}" class="tap footer-link break-all">{{ $contacts['email'] }}</a></li>
                    @endif
                    @foreach ((array) ($contacts['phones'] ?? []) as $phone)
                        <li><a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}" class="tap footer-link">{{ $phone }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @if ($socials = $settings->list('socials'))
        <div class="container-page pb-6">
            <ul class="flex flex-wrap gap-2">
                @foreach ($socials as $social)
                    @if (filled($social['url'] ?? null))
                        <li><a href="{{ $social['url'] }}" class="btn btn-ghost-inverse" rel="noopener">{{ $social['label'] ?? '' }}</a></li>
                    @endif
                @endforeach
            </ul>
        </div>
    @endif

    <div class="border-t border-white/15">
        <div class="container-page grid gap-4 py-6 text-sm">
            <nav aria-label="{{ $settings->get('labels.our_entities', 'Nos entités') }}">
                <p class="font-semibold">{{ $settings->get('labels.our_entities', 'Nos entités') }}</p>
                <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                    @foreach ($entities as $other)
                        <li><a href="{{ url($other->publicPath()) }}" class="tap footer-link" @if ($other->is($entity)) aria-current="page" @endif>{{ $other->name }}</a></li>
                    @endforeach
                </ul>
            </nav>
            @unless ($entity->is_portal)
                <p><a href="{{ url('/') }}" class="tap footer-link">{{ $settings->get('labels.group_member', 'Une entité du groupe ILMAAN') }}</a></p>
            @endunless
            @if ($legal = $settings->list('footer.legal'))
                <ul class="flex flex-wrap gap-x-4 gap-y-1 opacity-90">
                    @foreach ($legal as $link)
                        <li><a href="{{ $link['url'] ?? '#' }}" class="tap footer-link">{{ $link['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</footer>
