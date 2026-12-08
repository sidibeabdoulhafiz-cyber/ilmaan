@php $contacts = (array) $settings->get('contacts', []); @endphp
<footer class="site-footer">
    <div class="container-page border-t border-white/10 pt-16 pb-10">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-5">
                @if ($darkLogo = $settings->get('header.logo_dark'))
                    <img src="{{ $darkLogo }}" alt="{{ $settings->get('header.logo_text', $entity->name) }}" class="h-10 w-auto" loading="lazy" decoding="async">
                @else
                    <p class="text-lg font-bold text-white">{{ $settings->get('header.logo_text', $entity->name) }}</p>
                @endif
                @if ($about = $settings->get('footer.about'))
                    <p class="mt-3 max-w-md text-sm leading-relaxed">{{ $about }}</p>
                @endif
                @if ($signature = $settings->get('signature'))
                    <p class="mt-4 max-w-md text-sm text-white/60">{{ $signature }}</p>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-7">
                @foreach ($settings->list('footer.columns') as $column)
                    <nav aria-label="{{ $column['title'] ?? '' }}">
                        <p class="text-xs font-semibold tracking-[0.14em] text-white/50 uppercase">{{ $column['title'] ?? '' }}</p>
                        <ul class="mt-3 grid gap-1 text-sm">
                            @foreach (\App\Support\MenuAudience::filter((array) ($column['links'] ?? []), auth('web')->user()) as $link)
                                <li><a href="{{ $link['url'] ?? '#' }}" class="tap">{{ $link['label'] ?? '' }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
                <nav aria-label="{{ $settings->get('labels.our_entities', 'Nos entités') }}">
                    <p class="text-xs font-semibold tracking-[0.14em] text-white/50 uppercase">{{ $settings->get('labels.our_entities', 'Nos entités') }}</p>
                    <ul class="mt-3 grid gap-1 text-sm">
                        @foreach ($entities as $other)
                            <li><a href="{{ url($other->publicPath()) }}" class="tap" @if ($other->is($entity)) aria-current="page" @endif>{{ $other->name }}</a></li>
                        @endforeach
                    </ul>
                </nav>
                @if (array_filter($contacts))
                    <div>
                        <p class="text-xs font-semibold tracking-[0.14em] text-white/50 uppercase">{{ $settings->get('labels.contact', 'Contact') }}</p>
                        <ul class="mt-3 grid gap-1 text-sm">
                            {{-- WhatsApp first: the channel clients use most (owner, 05/12/2026). Number set in the admin (Q19). --}}
                            @if (filled($contacts['whatsapp'] ?? null))
                                <li><a href="https://wa.me/{{ preg_replace('/\D/', '', (string) $contacts['whatsapp']) }}" target="_blank" rel="noopener noreferrer" class="tap inline-flex items-center gap-2 font-semibold text-white tabular-nums" aria-label="{{ $settings->get('labels.whatsapp', 'Écrire sur WhatsApp') }} : {{ $contacts['whatsapp'] }}"><x-ui.icon name="whatsapp" class="size-5 shrink-0" /><span class="whitespace-nowrap">{{ $contacts['whatsapp'] }}</span></a></li>
                            @endif
                            @if (! empty($contacts['email']))<li><a href="mailto:{{ $contacts['email'] }}" class="tap [overflow-wrap:anywhere]">{{ $contacts['email'] }}</a></li>@endif
                            @foreach ((array) ($contacts['phones'] ?? []) as $phone)
                                <li><a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}" class="tap tabular-nums">{{ $phone }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        @if ($socials = $settings->list('socials'))
            <ul class="mt-10 flex flex-wrap gap-2">
                @foreach ($socials as $social)
                    @if (filled($social['url'] ?? null))
                        <li><a href="{{ $social['url'] }}" class="btn btn-ghost-inverse btn-sm" rel="noopener">{{ $social['label'] ?? '' }}</a></li>
                    @endif
                @endforeach
            </ul>
        @endif

        <p class="wordmark mt-16 select-none" aria-hidden="true">{{ \Illuminate\Support\Str::before($settings->get('header.logo_text', $entity->name), ' ') ?: 'ILMAAN' }}</p>

        <div class="mt-8 flex flex-col gap-4 border-t border-white/10 pt-6 text-sm text-white/60 sm:flex-row sm:items-center sm:justify-between">
            @unless ($entity->is_portal)
                <a href="{{ url('/') }}" class="tap">{{ $settings->get('labels.group_member', 'Une entité du groupe ILMAAN') }}</a>
            @else
                <span>{{ $entity->name }}</span>
            @endunless
            {{-- CDC 6.1: fixed links to the six legal pages, on every site. --}}
            <ul class="flex flex-wrap gap-x-5 gap-y-1" aria-label="Informations légales">
                @foreach (\App\Enums\LegalPageKey::cases() as $legalKey)
                    <li><a href="{{ \App\Models\LegalPage::urlFor($legalKey, $entity) }}" class="tap">{{ $legalKey->shortLabel() }}</a></li>
                @endforeach
                <li><a href="{{ route('guide.show') }}" class="tap">{{ $settings->text('guide.footer_link') }}</a></li>
            </ul>
        </div>
    </div>
</footer>
