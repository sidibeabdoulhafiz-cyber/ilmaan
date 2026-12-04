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
    class="grid gap-4"
>
    <div class="flex items-center justify-between gap-3 text-sm text-muted">
        <span>{{ $brief->template->name }}</span>
        <span wire:loading.remove wire:target="answers,upload">Enregistré automatiquement</span>
        <span wire:loading wire:target="answers,upload">Enregistrement…</span>
    </div>
    <p x-show="offline" x-cloak role="status" class="card border-accent/50 text-sm">Connexion perdue : vos réponses sont gardées sur ce téléphone et seront envoyées au retour du réseau.</p>

    @php $progress = $total > 0 ? ($question ? (int) round(($step / $total) * 100) : 100) : 0; @endphp
    <div class="h-2 overflow-hidden rounded-full bg-black/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" aria-label="Progression du brief">
        <div class="h-full bg-primary transition-[width] duration-300" style="width: {{ $progress }}%"></div>
    </div>

    @if ($question)
        <section class="card grid gap-4" aria-labelledby="q-label" wire:key="q-{{ $question->id }}">
            <p class="section-label">{{ $question->section }} · {{ $step + 1 }}/{{ $total }}</p>
            @php
                $type = $question->fieldType();
                $err = $errors->first('answers.'.$question->name);
            @endphp
            <h2 id="q-label" class="text-xl font-bold">{{ $question->label }}@if ($question->is_required) <span aria-hidden="true" class="text-accent-text">*</span>@endif</h2>
            @if ($question->help)<p class="text-muted">{{ $question->help }}</p>@endif

            @if ($type->isMultiple())
                <div class="{{ $type === FieldType::Cards ? 'grid grid-cols-2 gap-2 sm:grid-cols-3' : 'grid gap-2' }}" role="group" aria-labelledby="q-label">
                    @foreach ($question->fieldOptions() as $option)
                        <label class="{{ $type === FieldType::Cards ? 'choice-card' : 'tap gap-3' }}">
                            <input type="checkbox" value="{{ $option }}" wire:model.live="answers.{{ $question->name }}" class="size-5"> <span>{{ $option }}</span>
                        </label>
                    @endforeach
                </div>
            @elseif ($type === FieldType::Select)
                <div class="grid gap-2" role="radiogroup" aria-labelledby="q-label">
                    @foreach ($question->fieldOptions() as $option)
                        <label class="choice-card"><input type="radio" value="{{ $option }}" wire:model.live="answers.{{ $question->name }}" class="size-5"> <span>{{ $option }}</span></label>
                    @endforeach
                </div>
            @elseif ($type === FieldType::Pack)
                <div class="grid gap-2" role="radiogroup" aria-labelledby="q-label">
                    @foreach ($packs as $packId => $packName)
                        <label class="choice-card"><input type="radio" value="{{ $packId }}" wire:model.live="answers.{{ $question->name }}" class="size-5"> <span>{{ $packName }}</span></label>
                    @endforeach
                </div>
            @elseif ($type === FieldType::Checkbox)
                <label class="tap gap-3"><input type="checkbox" wire:model.live="answers.{{ $question->name }}" class="size-5"> Oui</label>
            @elseif ($type === FieldType::Textarea)
                <textarea id="q-input" rows="6" maxlength="5000" class="field py-3" wire:model.live.debounce.800ms="answers.{{ $question->name }}" aria-labelledby="q-label" @if ($err) aria-invalid="true" @endif placeholder="{{ $question->example }}"></textarea>
            @elseif ($type === FieldType::File)
                <input type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" wire:model="upload" class="field py-2" aria-labelledby="q-label">
                <p wire:loading wire:target="upload" class="text-sm">Envoi du fichier…</p>
                @if (! empty($answers[$question->name]))<p class="text-sm font-medium">Fichier bien reçu.</p>@endif
                @error('upload')<p class="field-error">{{ $message }}</p>@enderror
            @else
                <input id="q-input" {!! \App\Support\DynamicFields::inputAttributes($type) !!} class="field" wire:model.live.debounce.800ms="answers.{{ $question->name }}" aria-labelledby="q-label" @if ($err) aria-invalid="true" @endif @if ($question->example) placeholder="{{ $question->example }}" @endif>
            @endif
            @if ($question->example && ! in_array($type, [FieldType::Text, FieldType::Textarea], true))<p class="text-sm text-muted">Exemple : {{ $question->example }}</p>@endif
            @if ($err)<p class="field-error" role="alert">{{ $err }}</p>@endif
        </section>

        <div class="flex gap-3">
            @if ($step > 0)<button type="button" wire:click="previous" class="btn btn-ghost border border-black/20">Précédent</button>@endif
            <button type="button" wire:click="next" class="btn btn-primary flex-1" wire:loading.attr="disabled">{{ $step + 1 >= $total ? 'Relire mon brief' : 'Suivant' }}</button>
        </div>
    @else
        <section class="card grid gap-4" aria-labelledby="review-title">
            <h2 id="review-title" class="text-xl font-bold">Relisez votre brief</h2>
            @if ($missing)
                <div class="rounded-[var(--ilm-radius)] bg-accent/10 p-3 text-sm">
                    <p class="font-semibold">Questions laissées vides (facultatives) :</p>
                    <ul class="mt-1 list-disc pl-5">@foreach ($missing as $label)<li>{{ $label }}</li>@endforeach</ul>
                </div>
            @endif
            @foreach ($summary as $section => $items)
                <div>
                    <h3 class="font-semibold">{{ $section }}</h3>
                    <dl class="mt-2 grid gap-2">
                        @foreach ($items as $item)
                            <div class="border-t border-black/10 pt-2"><dt class="text-sm text-muted">{{ $item['label'] }}</dt><dd class="whitespace-pre-line">{{ $item['value'] }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            @endforeach
            @error('answers')<p class="field-error">{{ $message }}</p>@enderror
            @if ($errors->any())<p class="field-error" role="alert">{{ $errors->first() }}</p>@endif
        </section>
        <div class="flex gap-3">
            <button type="button" wire:click="goTo(0)" class="btn btn-ghost border border-black/20">Modifier</button>
            <button type="button" wire:click="submit" class="btn btn-primary flex-1" wire:loading.attr="disabled">Envoyer mon brief</button>
        </div>
    @endif
</div>
