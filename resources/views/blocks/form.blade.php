@if ($form = $forms->get((int) ($data['form_id'] ?? 0)))
    <section class="section container-page grid gap-10 lg:grid-cols-12 lg:gap-12" aria-labelledby="block-{{ $index }}">
        <header class="lg:col-span-4">
            <h2 id="block-{{ $index }}" class="section-title text-balance">{{ $form->name }}</h2>
            @if ($form->intro)<p class="mt-4 text-lg text-muted">{{ $form->intro }}</p>@endif
            <p class="mt-6 text-sm text-muted"><span aria-hidden="true" class="text-accent-text">*</span> {{ $settings->text('form.required') }}</p>
        </header>
        <div class="lg:col-span-8 xl:col-span-7">
            @include('partials.dynamic-form', ['packs' => $packs->pluck('name', 'id'), 'source' => '/'.request()->path()])
        </div>
    </section>
@endif
