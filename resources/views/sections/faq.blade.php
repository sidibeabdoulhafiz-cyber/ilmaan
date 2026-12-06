@php $faq = \App\Support\Faq::items($settings); @endphp
@if ($faq !== [])
    {{-- CDC 5, 7, 14: questions read by search engines; the search box finds the closest answers (no AI until Q32). --}}
    <script type="application/ld+json">{!! json_encode(\App\Support\Faq::structuredData($faq), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <section id="questions" class="section container-page scroll-mt-20" aria-labelledby="faq-title">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <h2 id="faq-title" class="section-title">{{ $settings->get('faq.title') ?: 'Questions fréquentes' }}</h2>
                @if ($lead = $settings->get('faq.lead'))<p class="lead mt-5">{{ $lead }}</p>@endif
                <div class="mt-8 grid gap-1.5" data-faq-search hidden>
                    <label for="faq-query" class="label">{{ $settings->get('faq.search_placeholder') ?: 'Posez votre question' }}</label>
                    <input id="faq-query" type="search" class="field" autocomplete="off" enterkeyhint="search" placeholder="{{ $settings->get('faq.search_placeholder') ?: 'Posez votre question' }}">
                    <p class="text-sm text-muted" role="status" aria-live="polite" data-faq-status></p>
                </div>
            </div>
            <div class="grid content-start gap-2 lg:col-span-7" data-faq-list>
                @foreach ($faq as $i => $item)
                    <details class="faq-item group rounded-[var(--ilm-radius)] border border-line bg-surface" data-faq-item>
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 py-3 font-semibold">
                            <span>{{ $item['question'] }}</span>
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-surface-alt transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="px-5 pb-5 whitespace-pre-line text-ink-soft">{{ $item['answer'] }}</p>
                    </details>
                @endforeach
                <p class="rounded-[var(--ilm-radius)] border border-dashed border-line p-5" data-faq-none hidden>
                    {{ $settings->text('faq.no_answer') }} <a href="#contact" class="link font-semibold">{{ $settings->text('faq.ask_us') }}</a>
                </p>
            </div>
        </div>
    </section>
    <script>
        (() => {
            const box = document.querySelector('[data-faq-search]');
            if (!box) return;
            box.hidden = false;
            const input = box.querySelector('input');
            const status = box.querySelector('[data-faq-status]');
            const none = document.querySelector('[data-faq-none]');
            const items = [...document.querySelectorAll('[data-faq-item]')];
            // Accents, case and short words are ignored; an answer matches when it shares the most words with the question asked.
            const words = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').split(/[^a-z0-9]+/).filter((w) => w.length > 2);
            const index = items.map((el) => new Set(words(el.textContent)));
            const label = @json($settings->text('faq.found'));
            input.addEventListener('input', () => {
                const query = words(input.value);
                if (!query.length) {
                    items.forEach((el) => { el.hidden = false; el.open = false; });
                    none.hidden = true; status.textContent = '';
                    return;
                }
                const scores = index.map((set) => query.filter((w) => [...set].some((v) => v.startsWith(w) || w.startsWith(v))).length);
                const best = Math.max(...scores);
                let shown = 0;
                items.forEach((el, i) => {
                    const match = best > 0 && scores[i] === best;
                    el.hidden = !match; el.open = match && shown === 0; shown += match ? 1 : 0;
                });
                none.hidden = shown > 0;
                status.textContent = shown > 0 ? label.replace(':count', shown) : '';
            });
        })();
    </script>
@endif
