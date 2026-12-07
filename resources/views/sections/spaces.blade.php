{{-- CDC 9.4: the spaces and services of the entity, on its home page. --}}
<section id="espaces" class="section container-page scroll-mt-20" aria-labelledby="spaces-title">
    @include('sections.heading', ['id' => 'spaces-title', 'label' => $settings->text('spaces.label'), 'title' => $settings->text('spaces.title')])
    <div class="mt-12 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($spaces as $space)
            @include('partials.space-card', ['space' => $space])
        @endforeach
    </div>
</section>
