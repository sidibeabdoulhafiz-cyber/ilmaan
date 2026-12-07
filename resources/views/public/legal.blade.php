@php
    use App\Enums\LegalPageKey;
    use App\Models\LegalPage;

    $crumbs = [[$entity->name, url($entity->publicPath())], [$key->label(), LegalPage::urlFor($key, $entity)]];
    $date = fn ($at) => $at?->locale('fr')->isoFormat('D MMMM YYYY');
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$key->label().' — '.$entity->name" :description="$description" :canonical="$canonical"
    :robots="($isPreview ?? false) || ($version === null && $addition === null) ? 'noindex' : null" :breadcrumbs="$crumbs">
    <div class="container-page grid gap-12 pt-10 pb-20 md:pt-16 lg:grid-cols-12">
        <article class="lg:col-span-8">
            <nav aria-label="Fil d’Ariane" class="flex flex-wrap items-center gap-2 text-sm text-muted">
                <a href="{{ url($entity->publicPath()) }}" class="hover:text-ink">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                <span aria-current="page">{{ $key->label() }}</span>
            </nav>
            <h1 class="mt-5 text-4xl font-bold tracking-tight text-balance sm:text-5xl">{{ $key->label() }}</h1>

            @if ($version || $addition)
                <p class="mt-4 text-sm text-muted">
                    {{ $settings->text('legal.updated') }} <time datetime="{{ $updatedAt?->toDateString() }}">{{ $date($updatedAt) }}</time>@if ($version) · version {{ $version->number }}@endif
                </p>
                @if ($version)
                    <div class="legal-prose mt-10">{!! $version->bodyHtml() !!}</div>
                @endif
                @if ($addition)
                    <section class="mt-12 border-t border-line pt-10" aria-labelledby="addition-title">
                        <h2 id="addition-title" class="text-2xl font-bold tracking-tight">{{ $settings->text('legal.addition') }} {{ $entity->name }}</h2>
                        <div class="legal-prose mt-6">{!! $addition->bodyHtml() !!}</div>
                    </section>
                @endif
            @else
                {{-- Honest state until the reviewed text is published (CDC 6.1: legal review before publication, Q09). --}}
                <div class="card mt-10 grid gap-3">
                    <p class="font-semibold">{{ $settings->text('legal.pending_title') }}</p>
                    <p class="text-muted">{{ $settings->text('legal.pending_text') }}@if ($contactEmail) {{ $settings->text('legal.pending_contact') }}</p>
                    <p><a href="mailto:{{ $contactEmail }}" class="link [overflow-wrap:anywhere]">{{ $contactEmail }}</a>@endif</p>
                </div>
            @endif
        </article>

        <aside class="lg:col-span-4 lg:pt-28">
            <nav aria-labelledby="legal-nav" class="lg:sticky lg:top-28">
                <p id="legal-nav" class="eyebrow">{{ $settings->text('legal.nav_title') }}</p>
                <ul class="mt-4 grid border-t border-line">
                    @foreach (LegalPageKey::cases() as $other)
                        <li class="border-b border-line">
                            <a href="{{ LegalPage::urlFor($other, $entity) }}" class="flex min-h-12 items-center justify-between gap-3 py-2 text-sm font-medium {{ $other === $key ? 'text-ink' : 'text-ink-soft hover:text-ink' }}" @if ($other === $key) aria-current="page" @endif>
                                {{ $other->label() }}<x-ui.icon name="arrow" class="size-4 shrink-0 text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>
    </div>
</x-layouts.public>
