<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal" :title="$form->name.' — '.$entity->name"
    :description="$form->intro ?: $form->name.' : écrivez-nous, '.$entity->name.' vous répond rapidement.'" :canonical="url()->current()">
    <section class="container-page grid gap-10 py-12 md:py-16 lg:grid-cols-12 lg:gap-12">
        <header class="lg:col-span-4">
            <div class="lg:sticky lg:top-28">
                <p class="eyebrow rise">{{ $form->request_type->label() }}</p>
                <h1 class="section-title rise rise-1 mt-3 text-balance">{{ $form->name }}</h1>
                @if ($form->intro)<p class="rise rise-2 mt-4 text-lg text-muted">{{ $form->intro }}</p>@endif
                <p class="rise rise-2 mt-6 hidden text-sm text-muted lg:block"><span aria-hidden="true" class="text-accent-text">*</span> {{ $settings->text('form.required') }}</p>
            </div>
        </header>

        <div class="lg:col-span-8 xl:col-span-7">
        @if (session('form_ok'))
            <div role="status" class="card rise grid justify-items-start gap-3 py-10">
                <span class="grid size-12 place-items-center rounded-full bg-success-soft text-success"><x-ui.icon name="check" class="size-6" /></span>
                <p class="text-xl font-semibold">{{ $form->confirmation_message ?: 'Merci, votre demande a bien été envoyée.' }}</p>
                <a href="{{ url($entity->publicPath()) }}" class="arrow-link">{{ $settings->text('form.back') }}<x-ui.icon name="arrow" class="nudge" /></a>
            </div>
        @else
            <form method="POST" action="{{ $form->publicUrl(submit: true) }}" enctype="multipart/form-data" class="card rise rise-1 grid gap-6 sm:p-8" novalidate data-dynamic-form data-busy>
                @csrf
                <input type="hidden" name="source" value="{{ parse_url(url()->previous(), PHP_URL_PATH) ?: '/' }}">
                @foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $utm)
                    @if (request()->filled($utm))<input type="hidden" name="{{ $utm }}" value="{{ request($utm) }}">@endif
                @endforeach
                <div class="hidden" aria-hidden="true"><label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                @if ($errors->any())
                    <p role="alert" class="alert alert-danger"><x-ui.icon name="alert" class="size-5 shrink-0" />{{ $settings->text('form.errors') }}</p>
                @endif

                @foreach ($form->fields as $field)
                    <x-dynamic-field :field="$field" :packs="$packs" />
                @endforeach

                <button type="submit" class="btn btn-primary btn-lg w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>{{ $form->submit_label ?: 'Envoyer' }}<x-ui.icon name="arrow" class="nudge" /></button>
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
        </div>
    </section>
</x-layouts.public>
