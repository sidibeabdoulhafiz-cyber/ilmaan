{{-- CDC 2.1: what clients say, in their own words, with a face when they agreed to one (D054). --}}
<section id="temoignages" class="section container-page scroll-mt-20" aria-labelledby="testimonials-title">
    @include('sections.heading', ['id' => 'testimonials-title', 'label' => $settings->text('testimonials.label'), 'title' => $settings->text('testimonials.title')])
    <ul class="testimonials mt-12">
        @foreach ($testimonials as $testimonial)
            <li class="reveal">
                <figure class="testimonial">
                    @if ($testimonial->rating)
                        <p class="testimonial-stars" aria-label="{{ $settings->text('testimonials.rating') }} {{ $testimonial->rating }}/5">
                            @for ($i = 1; $i <= 5; $i++)<span @class(['opacity-25' => $i > $testimonial->rating]) aria-hidden="true">★</span>@endfor
                        </p>
                    @endif
                    <blockquote class="testimonial-quote">« {{ $testimonial->quote }} »</blockquote>
                    <figcaption class="mt-auto flex items-center gap-3 pt-6">
                        @if ($testimonial->photoUrl())
                            <img src="{{ $testimonial->photoUrl() }}" alt="" width="48" height="48" class="size-12 shrink-0 rounded-full object-cover" loading="lazy" decoding="async">
                        @else
                            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-surface-alt text-sm font-bold text-ink-soft" aria-hidden="true">{{ $testimonial->initials() }}</span>
                        @endif
                        <span class="min-w-0">
                            <span class="block font-semibold">{{ $testimonial->author_name }}</span>
                            @if ($testimonial->author_role)<span class="block text-sm text-muted">{{ $testimonial->author_role }}</span>@endif
                        </span>
                    </figcaption>
                </figure>
            </li>
        @endforeach
    </ul>
</section>
