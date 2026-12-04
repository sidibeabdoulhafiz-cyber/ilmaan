<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal" :title="$form->name.' — '.$entity->name">
    <section class="container-page grid max-w-2xl gap-6 py-10">
        <header>
            <p class="section-label">{{ $form->request_type->label() }}</p>
            <h1 class="mt-2 text-3xl font-bold">{{ $form->name }}</h1>
            @if ($form->intro)<p class="mt-3 text-lg text-muted">{{ $form->intro }}</p>@endif
        </header>

        @if (session('form_ok'))
            <div role="status" class="card border-primary/30">
                <p class="font-semibold">{{ $form->confirmation_message ?: 'Merci, votre demande a bien été envoyée.' }}</p>
            </div>
        @else
            <form method="POST" action="{{ $form->publicUrl(submit: true) }}" enctype="multipart/form-data" class="card grid gap-5" novalidate data-dynamic-form>
                @csrf
                <input type="hidden" name="source" value="{{ parse_url(url()->previous(), PHP_URL_PATH) ?: '/' }}">
                @foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $utm)
                    @if (request()->filled($utm))<input type="hidden" name="{{ $utm }}" value="{{ request($utm) }}">@endif
                @endforeach
                <div class="hidden" aria-hidden="true"><label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                @if ($errors->any())
                    <p role="alert" class="field-error">Merci de corriger les champs signalés.</p>
                @endif

                @foreach ($form->fields as $field)
                    <x-dynamic-field :field="$field" :packs="$packs" />
                @endforeach

                <button type="submit" class="btn btn-primary btn-lg">{{ $form->submit_label ?: 'Envoyer' }}</button>
            </form>
            <script>
                // Shows a field only when its conditions match (the server applies the same rule).
                (() => {
                    const form = document.querySelector('[data-dynamic-form]');
                    if (!form) return;
                    const values = (name) => [...form.querySelectorAll(`[name="fields[${name}]"], [name="fields[${name}][]"]`)]
                        .filter((el) => !['checkbox', 'radio'].includes(el.type) || el.checked).map((el) => el.value);
                    const refresh = () => form.querySelectorAll('[data-conditions]').forEach((box) => {
                        const ok = JSON.parse(box.dataset.conditions).every((c) => values(c.field).some((v) => c.values.includes(v)));
                        box.hidden = !ok;
                        box.querySelectorAll('input, select, textarea').forEach((el) => el.disabled = !ok);
                    });
                    form.addEventListener('change', refresh);
                    refresh();
                })();
            </script>
        @endif
    </section>
</x-layouts.public>
