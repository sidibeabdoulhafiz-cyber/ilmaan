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
            @include('partials.dynamic-form')
        @endif
        </div>
    </section>
</x-layouts.public>
