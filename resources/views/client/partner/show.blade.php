@php use App\Support\Money; @endphp
<x-layouts.client :title="__('partners.title')" active="/espace/partenaire">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('partners.title') }}</h1>

    @if ($profile === null)
        <form method="POST" action="{{ route('client.partner.apply') }}" class="card rise rise-1 grid gap-4" data-busy>
            @csrf
            <p class="text-ink-soft">{{ __('partners.apply_intro') }}</p>
            <x-field name="organization" :label="__('partners.organization')" autocomplete="organization" maxlength="120" required />
            <div class="grid gap-1.5">
                <label for="kind" class="label">{{ __('partners.kind') }}</label>
                <select id="kind" name="kind" class="field" required @error('kind') aria-invalid="true" @enderror>
                    @foreach ($kinds as $value => $label)
                        <option value="{{ $value }}" @selected(old('kind') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('kind')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <x-field name="website" type="url" :label="__('partners.website')" inputmode="url" placeholder="https://" maxlength="255" />
            <div class="grid gap-1.5">
                <label for="message" class="label">{{ __('partners.message') }}</label>
                <textarea id="message" name="message" rows="3" maxlength="1000" class="field py-3">{{ old('message') }}</textarea>
            </div>
            <button class="btn btn-primary btn-lg w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>{{ __('partners.apply_submit') }}</button>
        </form>
    @elseif (! $profile->isActive())
        <p class="alert alert-info rise rise-1">{{ $profile->status === \App\Enums\PartnerStatus::Pending ? __('partners.pending') : __('partners.suspended') }}</p>
    @else
        <section class="card rise rise-1 grid gap-3" aria-labelledby="tier-title">
            <p class="eyebrow">{{ $profile->organization }}</p>
            <h2 id="tier-title" class="text-2xl font-bold">{{ $tier?->name ?? __('partners.no_tier') }}</h2>
            @if ($next)
                <div class="h-3 overflow-hidden rounded-full bg-surface-alt" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" aria-label="{{ __('partners.progress', ['done' => $validated, 'goal' => $next->min_referrals, 'tier' => $next->name]) }}">
                    <div class="h-full rounded-full bg-primary" style="width: {{ $progress }}%"></div>
                </div>
                <p class="text-sm">{{ __('partners.progress', ['done' => $validated, 'goal' => $next->min_referrals, 'tier' => $next->name]) }}</p>
            @else
                <p class="text-sm">{{ __('partners.top_tier') }}</p>
            @endif
            <p class="text-sm text-muted">{{ __('partners.validated_hint') }}</p>
        </section>

        <section class="rise rise-2 grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="{{ __('referrals.stats_title') }}">
            @foreach ([
                __('partners.clicks') => $code->clicks,
                __('partners.signups') => $signups,
                __('partners.conversions') => $validated,
                __('partners.earnings') => Money::fcfa($earnings),
            ] as $label => $value)
                <div class="card"><span class="block text-sm text-muted">{{ $label }}</span><span class="text-xl font-bold tabular-nums">{{ $value }}</span></div>
            @endforeach
        </section>

        <section class="card rise rise-2 grid gap-4" aria-labelledby="share-title">
            <h2 id="share-title" class="text-lg font-semibold">{{ __('partners.share_title') }}</h2>
            <p class="text-sm text-muted">{{ __('referrals.your_code') }} : <span class="font-semibold tabular-nums text-ink">{{ $code->code }}</span></p>
            @include('client.referrals._share', ['code' => $code])
        </section>

        @if ($materials->isNotEmpty())
            <section class="card rise rise-3 grid gap-4" aria-labelledby="materials-title">
                <h2 id="materials-title" class="text-lg font-semibold">{{ __('partners.materials_title') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($materials as $material)
                        <figure class="grid gap-3">
                            <img src="{{ $material->url() }}" alt="{{ $material->title }}" class="w-full rounded-lg border border-line" loading="lazy" decoding="async">
                            <figcaption class="grid gap-2">
                                <span class="font-medium">{{ $material->title }}</span>
                                @if ($material->caption)<span class="text-sm text-ink-soft">{{ $material->caption }}</span>@endif
                                <span class="grid gap-2 sm:flex sm:flex-wrap">
                                    <a href="{{ $material->url() }}" download class="btn btn-outline"><x-ui.icon name="download" />{{ __('partners.download') }}</a>
                                    <a href="https://wa.me/?text={{ rawurlencode(trim(($material->caption ?? '').' '.$code->link())) }}" class="btn btn-outline" target="_blank" rel="noopener noreferrer"><x-ui.icon name="whatsapp" />{{ __('partners.share') }}</a>
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($tiers->isNotEmpty())
            <section class="card rise rise-3 grid gap-3" aria-labelledby="tiers-title">
                <h2 id="tiers-title" class="text-lg font-semibold">{{ __('partners.tiers_title') }}</h2>
                @foreach ($tiers as $item)
                    <div class="grid gap-1 border-t border-line pt-3 first-of-type:border-0 first-of-type:pt-0 {{ $tier?->is($item) ? 'font-semibold' : '' }}">
                        <p>{{ $item->name }} <span class="text-sm font-normal text-muted">· {{ trans_choice('partners.tier_from', $item->min_referrals, ['count' => $item->min_referrals]) }}</span></p>
                        @if ($item->perks)<p class="text-sm font-normal whitespace-pre-line text-ink-soft">{{ $item->perks }}</p>@endif
                    </div>
                @endforeach
            </section>
        @endif
    @endif
</x-layouts.client>
