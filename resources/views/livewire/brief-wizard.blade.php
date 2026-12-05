@php use App\Enums\FieldType; @endphp
<div
    x-data="{
        key: 'ilmaan-brief-{{ $brief->id }}',
        offline: ! navigator.onLine,
        init() {
            this.$wire.$watch('answers', (value) => localStorage.setItem(this.key, JSON.stringify({ at: Date.now(), answers: value })));
            window.addEventListener('offline', () => this.offline = true);
            window.addEventListener('online', () => {
                this.offline = false;
                const saved = JSON.parse(localStorage.getItem(this.key) || 'null');
                if (saved) this.$wire.restoreLocal(saved.answers);
            });
        },
    }"
    class="grid gap-5"
>
    @php $progress = $total > 0 ? ($question ? (int) round(($step / $total) * 100) : 100) : 0; @endphp
    <div class="grid gap-2">
        <div class="flex items-center justify-between gap-3 text-sm">
            <span class="font-semibold tabular-nums">{{ $question ? ($step + 1).' / '.$total : 'Relecture' }}</span>
            <span class="inline-flex items-center gap-1.5 text-muted" wire:loading.remove wire:target="answers,upload"><x-ui.icon name="check" class="size-4 text-success" />Enregistré automatiquement</span>
            <span class="inline-flex items-center gap-1.5 text-muted" wire:loading.flex wire:target="answers,upload"><span class="spinner size-3.5"></span>Enregistrement…</span>
        </div>
        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" aria-label="Progression du brief"><span style="width: {{ $progress }}%"></span></div>
    </div>
    <p x-show="offline" x-cloak role="status" class="alert alert-info"><x-ui.icon name="alert" class="size-5 shrink-0" />Connexion perdue : vos réponses sont gardées sur ce téléphone et seront envoyées au retour du réseau.</p>

    @if ($question)
        <section class="card grid gap-5 sm:p-8" aria-labelledby="q-label" wire:key="q-{{ $question->id }}">
            @php
                $type = $question->fieldType();
                $err = $errors->first('answers.'.$question->name);
            @endphp
            <div class="grid gap-2">
                <p class="eyebrow">{{ $question->section }}</p>
                <h2 id="q-label" class="text-xl font-bold tracking-tight text-balance sm:text-2xl">{!! preg_replace('/(\S+-\S+)/u', '<span class="whitespace-nowrap">$1</span>', e($question->label)) !!}@if ($question->is_required) <span aria-hidden="true" class="text-accent-text">*</span>@endif</h2>
                @if ($question->help)<p id="q-help" class="text-muted">{{ $question->help }}</p>@endif
            </div>

            @if ($type->isMultiple())
                <div class="{{ $type === FieldType::Cards ? 'grid grid-cols-2 gap-2 sm:grid-cols-3' : 'grid gap-2' }}" role="group" aria-labelledby="q-label">
                    @foreach ($question->fieldOptions() as $option)
                        <label class="choice-card">
                            <input type="checkbox" value="{{ $option }}" wire:model.live="answers.{{ $question->name }}"> <span>{{ $option }}</span>
                        </label>
                    @endforeach
                </div>
            @elseif ($type === FieldType::Select)
                <div class="grid gap-2 sm:grid-cols-2" role="radiogroup" aria-labelledby="q-label">
                    @foreach ($question->fieldOptions() as $option)
                        <label class="choice-card"><input type="radio" value="{{ $option }}" wire:model.live="answers.{{ $question->name }}"> <span>{{ $option }}</span></label>
                    @endforeach
                </div>
            @elseif ($type === FieldType::Pack)
                <div class="grid gap-2 sm:grid-cols-2" role="radiogroup" aria-labelledby="q-label">
                    @foreach ($packs as $packId => $packName)
                        <label class="choice-card"><input type="radio" value="{{ $packId }}" wire:model.live="answers.{{ $question->name }}"> <span>{{ $packName }}</span></label>
                    @endforeach
                </div>
            @elseif ($type === FieldType::Checkbox)
                <label class="choice-card justify-self-start"><input type="checkbox" wire:model.live="answers.{{ $question->name }}"> <span>Oui</span></label>
            @elseif ($type === FieldType::Textarea)
                <textarea id="q-input" rows="6" maxlength="5000" class="field py-3" wire:model.live.debounce.800ms="answers.{{ $question->name }}" aria-labelledby="q-label" @if ($question->help) aria-describedby="q-help" @endif @if ($err) aria-invalid="true" @endif placeholder="{{ $question->example }}"></textarea>
            @elseif ($type === FieldType::File)
                <label class="grid cursor-pointer justify-items-center gap-2 rounded-[var(--ilm-radius-lg)] border border-dashed border-ink/25 bg-surface-alt px-4 py-8 text-center transition-colors hover:border-ink/50 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-accent">
                    <x-ui.icon name="download" class="size-6 rotate-180 text-muted" />
                    <span class="font-semibold">Choisir un fichier</span>
                    <span class="text-sm text-muted">Image ou PDF</span>
                    <input type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" wire:model="upload" class="sr-only" aria-labelledby="q-label">
                </label>
                <p wire:loading.flex wire:target="upload" class="items-center gap-2 text-sm"><span class="spinner size-3.5"></span>Envoi du fichier…</p>
                @if (! empty($answers[$question->name]))<p class="alert alert-success"><x-ui.icon name="check" class="size-5 shrink-0" />Fichier bien reçu.</p>@endif
                @error('upload')<p class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>@enderror
            @else
                <input id="q-input" {!! \App\Support\DynamicFields::inputAttributes($type) !!} class="field" wire:model.live.debounce.800ms="answers.{{ $question->name }}" aria-labelledby="q-label" @if ($question->help) aria-describedby="q-help" @endif @if ($err) aria-invalid="true" @endif @if ($question->example) placeholder="{{ $question->example }}" @endif>
            @endif
            @if ($question->example && ! in_array($type, [FieldType::Text, FieldType::Textarea], true))<p class="field-help">Exemple : {{ $question->example }}</p>@endif
            @if ($err)<p class="field-error" role="alert"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $err }}</p>@endif
        </section>

        <div class="sticky bottom-[calc(3.5rem+env(safe-area-inset-bottom))] z-10 -mx-5 flex gap-3 border-t border-line bg-surface/95 px-5 py-3 backdrop-blur-md sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
            @if ($step > 0)<button type="button" wire:click="previous" class="btn btn-outline" aria-label="Question précédente"><x-ui.icon name="arrow-left" /><span class="max-sm:sr-only">Précédent</span></button>@endif
            <button type="button" wire:click="next" class="btn btn-primary flex-1 sm:flex-none" wire:loading.attr="disabled" wire:target="next">{{ $step + 1 >= $total ? 'Relire mon brief' : 'Suivant' }}<x-ui.icon name="arrow" class="nudge" /></button>
        </div>
    @else
        <section class="card grid gap-6 sm:p-8" aria-labelledby="review-title">
            <div class="grid gap-2">
                <h2 id="review-title" class="text-2xl font-bold tracking-tight">Relisez votre brief</h2>
                <p class="text-muted">Vérifiez vos réponses avant l’envoi. Vous ne pourrez plus les modifier ensuite.</p>
            </div>
            @if ($missing)
                <div class="notice text-sm">
                    <p class="font-semibold">Questions laissées vides (facultatives) :</p>
                    <ul class="mt-1 list-disc pl-5 font-normal">@foreach ($missing as $label)<li>{{ $label }}</li>@endforeach</ul>
                </div>
            @endif
            @foreach ($summary as $section => $items)
                <div>
                    <h3 class="eyebrow">{{ $section }}</h3>
                    <dl class="mt-2 grid">
                        @foreach ($items as $item)
                            <div class="grid gap-1 border-t border-line py-3 sm:grid-cols-3 sm:gap-4"><dt class="text-sm text-muted">{{ $item['label'] }}</dt><dd class="whitespace-pre-line font-medium sm:col-span-2">{{ $item['value'] }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            @endforeach
            @error('answers')<p class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>@enderror
            @if ($errors->any())<p class="field-error" role="alert"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $errors->first() }}</p>@endif
        </section>
        <div class="flex flex-wrap gap-3">
            <button type="button" wire:click="goTo(0)" class="btn btn-outline">Modifier</button>
            <button type="button" wire:click="submit" class="btn btn-primary flex-1 sm:flex-none" wire:loading.attr="disabled" wire:target="submit"><span class="spinner" wire:loading wire:target="submit"></span>Envoyer mon brief</button>
        </div>
    @endif
</div>
