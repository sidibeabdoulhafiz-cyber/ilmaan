{{-- The stage the client is asked to review: preview or external link, the designer's note, then the two answers. --}}
@php
    /** @var \App\Models\ProjectStage $stage */
    $changes = old('decision') === 'changes_requested' || $errors->has('comment');
@endphp
<div class="grid gap-5">
    @if ($previewUrl)
        <figure class="overflow-hidden rounded-[var(--ilm-radius-lg)] border border-line bg-surface-alt">
            <img src="{{ $previewUrl }}" alt="Aperçu : {{ $stage->label() }}" class="mx-auto max-h-[70vh] w-auto" decoding="async">
        </figure>
    @endif
    @if ($stage->external_url)
        <a href="{{ $stage->external_url }}" target="_blank" rel="noopener noreferrer nofollow" class="btn btn-outline justify-self-start"><x-ui.icon name="link" />Ouvrir les fichiers à valider<x-ui.icon name="arrow-up-right" /></a>
    @endif
    @if ($stage->note)<p class="whitespace-pre-line text-ink-soft">{{ $stage->note }}</p>@endif

    <form method="POST" action="{{ $action }}" class="grid gap-4" data-busy>
        @csrf
        <fieldset class="grid gap-2 sm:grid-cols-2">
            <legend class="label mb-2">Votre avis</legend>
            <label class="choice-card"><input type="radio" name="decision" value="approved" @checked(! $changes) onchange="this.form.querySelector('[data-comment]').hidden = true"><span>Je valide cette étape</span></label>
            <label class="choice-card"><input type="radio" name="decision" value="changes_requested" @checked($changes) onchange="this.form.querySelector('[data-comment]').hidden = false"><span>Je demande une modification</span></label>
        </fieldset>
        <div class="grid gap-2" data-comment @if (! $changes) hidden @endif>
            <label for="decision-comment" class="label">Ce que vous souhaitez changer</label>
            <textarea id="decision-comment" name="comment" rows="4" maxlength="3000" class="field py-3" @error('comment') aria-invalid="true" aria-describedby="decision-comment-error" @enderror>{{ old('comment') }}</textarea>
            @error('comment')<p id="decision-comment-error" class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>@enderror
        </div>
        @error('decision')<p class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>@enderror
        <button type="submit" class="btn btn-primary btn-lg sm:justify-self-start"><span class="spinner busy-spinner"></span>Envoyer mon avis</button>
        @if ($revisionsLeft !== null)
            <p class="field-help">Révisions incluses restantes : {{ max(0, $revisionsLeft) }}.@if ($revisionsLeft <= 0) Une modification supplémentaire peut être facturée.@endif</p>
        @endif
    </form>
</div>
