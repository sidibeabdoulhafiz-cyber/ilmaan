{{-- CDC 13: offered right after a useful action, never on arrival. Hidden until the script knows this device can use it. --}}
@auth('web')
    @include('partials.push-script')
    <section class="card rise grid gap-3" data-push-offer hidden aria-labelledby="push-offer-title">
        <div class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary/10 text-primary"><x-ui.icon name="bell" class="size-5" /></span>
            <div class="grid gap-1">
                <h2 id="push-offer-title" class="font-semibold">{{ __('client.push_offer_title') }}</h2>
                <p class="text-sm text-ink-soft" data-push-text>{{ __('client.push_offer_text') }}</p>
                <p class="text-sm text-ink-soft" data-push-install hidden>{{ __('client.push_install_text') }}</p>
            </div>
        </div>
        <div class="grid gap-2 sm:flex">
            <button type="button" class="btn btn-primary" data-push-enable>{{ __('client.push_enable') }}</button>
            <button type="button" class="btn btn-ghost" data-push-later>{{ __('client.push_later') }}</button>
        </div>
        <p class="text-sm" role="status" data-push-status></p>
    </section>
    <script>
        (async () => {
            const box = document.querySelector('[data-push-offer]');
            const push = window.sitePush;
            const later = 'push-offer-later';
            if (!box || push.denied || Number(localStorage.getItem(later) || 0) > Date.now()) return;
            if (push.needsInstall) {
                box.querySelector('[data-push-text]').hidden = true;
                box.querySelector('[data-push-install]').hidden = false;
                box.querySelector('[data-push-enable]').hidden = true;
            } else if (!push.supported || await push.current()) {
                return;
            }
            box.hidden = false;
            box.querySelector('[data-push-later]').addEventListener('click', () => {
                localStorage.setItem(later, String(Date.now() + 30 * 864e5));
                box.hidden = true;
            });
            box.querySelector('[data-push-enable]').addEventListener('click', async (event) => {
                event.currentTarget.disabled = true;
                const ok = await push.enable(@json(\App\Models\PushSubscription::TOPICS)).catch(() => false);
                box.querySelector('[data-push-status]').textContent = ok ? @json(__('client.push_enabled')) : @json(__('client.push_refused'));
                if (ok) box.querySelector('[data-push-later]').hidden = true;
                event.currentTarget.hidden = ok;
                event.currentTarget.disabled = false;
            });
        })();
    </script>
@endauth
