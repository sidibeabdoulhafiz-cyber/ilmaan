@php
    $contacts = (array) $settings->get('contacts', []);
    // An entity without its own details shows the group's, so « Contact » never leads nowhere.
    if (! array_filter($contacts) && ! $entity->is_portal && ($portalEntity = app(\App\Support\CurrentEntity::class)->portal())) {
        $contacts = (array) (new \App\Support\EntitySettings($portalEntity))->get('contacts', []);
    }
    $band = (array) $settings->get('sections.contact', []);
    $briefUrl = \App\Models\BriefTemplate::query()->active()->where('entity_id', $entity->id)->exists() ? url($entity->slug.'/brief') : null;
    $quoteForm = \App\Models\Form::query()->active()->where('entity_id', $entity->id)->orderBy('id')->first();
@endphp
@if ($briefUrl || $quoteForm || array_filter($contacts))
    <section id="contact" class="scroll-mt-20 bg-night text-white" aria-labelledby="contact-title">
        <div class="section container-page grid gap-12 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-7">
                <p class="eyebrow text-white/60">{{ $band['label'] ?? $settings->get('labels.contact', 'Contact') }}</p>
                <h2 id="contact-title" class="display mt-5">{{ $band['title'] ?? $settings->text('contact.title') }}</h2>
                <div class="mt-10 flex flex-wrap gap-3">
                    @if ($briefUrl)<a href="{{ $briefUrl }}" class="btn btn-inverse btn-lg">{{ $band['brief_label'] ?? $settings->text('contact.brief_label') }}<x-ui.icon name="arrow" class="nudge" /></a>@endif
                    @if ($quoteForm)<a href="{{ $quoteForm->publicUrl() }}" @class(['btn btn-lg', 'btn-ghost-inverse' => $briefUrl, 'btn-inverse' => ! $briefUrl])>{{ $quoteForm->name }}@unless ($briefUrl)<x-ui.icon name="arrow" class="nudge" />@endunless</a>@endif
                </div>
            </div>
            @if (array_filter($contacts))
                <ul class="grid gap-4 text-white/80 lg:col-span-5">
                    @if (! empty($contacts['email']))
                        <li><a href="mailto:{{ $contacts['email'] }}" class="group flex min-h-12 items-center gap-3 border-t border-white/15 pt-4 [overflow-wrap:anywhere] hover:text-white"><x-ui.icon name="mail" class="size-5 shrink-0 text-accent" />{{ $contacts['email'] }}</a></li>
                    @endif
                    @foreach ((array) ($contacts['phones'] ?? []) as $phone)
                        <li><a href="tel:{{ preg_replace('/[^+0-9]/', '', $phone) }}" class="flex min-h-12 items-center gap-3 border-t border-white/15 pt-4 tabular-nums hover:text-white"><x-ui.icon name="phone" class="size-5 shrink-0 text-accent" />{{ $phone }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endif
