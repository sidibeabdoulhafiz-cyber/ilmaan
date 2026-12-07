{{-- A form built in the admin (CDC 8.1): on its own page, or inside a page built from blocks. --}}
<form method="POST" action="{{ $form->publicUrl(submit: true) }}" enctype="multipart/form-data" class="card rise rise-1 grid gap-6 sm:p-8" novalidate data-dynamic-form data-busy>
    @csrf
    <input type="hidden" name="source" value="{{ $source ?? (parse_url(url()->previous(), PHP_URL_PATH) ?: '/') }}">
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
        const form = document.currentScript.previousElementSibling;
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
