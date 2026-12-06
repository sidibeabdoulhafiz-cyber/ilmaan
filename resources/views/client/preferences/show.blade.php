<x-layouts.client :title="__('client.preferences_title')" active="/espace/preferences">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('client.preferences_title') }}</h1>
    <form method="POST" action="{{ route('client.preferences.update') }}" class="card rise rise-1 grid gap-5" data-busy>
        @csrf
        @method('PUT')
        <label class="flex min-h-12 items-start gap-3">
            <input type="checkbox" name="email_consent" value="1" class="mt-1 size-5 shrink-0" @checked(old('email_consent', $user->email_consent))>
            <span><span class="block font-medium">{{ __('client.email_consent') }}</span><span class="text-sm text-muted">{{ __('client.email_consent_hint') }}</span></span>
        </label>
        @if ($smsOffered)
            <label class="flex min-h-12 items-start gap-3">
                <input type="checkbox" name="sms_consent" value="1" class="mt-1 size-5 shrink-0" @checked(old('sms_consent', $user->sms_consent))>
                <span><span class="block font-medium">{{ __('client.sms_consent') }}</span><span class="text-sm text-muted">{{ __('client.sms_consent_hint', ['phone' => $user->phone]) }}</span></span>
            </label>
        @endif
        <fieldset class="grid gap-2">
            <legend class="label mb-2">{{ __('client.topics') }}</legend>
            @foreach ($topics as $value => $label)
                <label class="flex min-h-12 items-center gap-3">
                    <input type="checkbox" name="topics[]" value="{{ $value }}" class="size-5 shrink-0" @checked(in_array($value, old('topics', $user->topics ?? []), true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </fieldset>
        <fieldset class="grid gap-2 border-t border-line pt-5" aria-describedby="push-help">
            <legend class="label mb-2">{{ __('client.push_title') }}</legend>
            <p id="push-help" class="text-sm text-muted">{{ trans_choice('client.push_devices', $deviceCount, ['count' => $deviceCount]) }}</p>
            <input type="hidden" name="push_topics_shown" value="1">
            @foreach ($pushTopics as $value => $label)
                <label class="flex min-h-12 items-center gap-3">
                    <input type="checkbox" name="push_topics[]" value="{{ $value }}" class="size-5 shrink-0" data-push-topic @checked(in_array($value, old('push_topics', $chosenPushTopics), true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
            <div class="grid gap-2 sm:flex" data-push-device hidden>
                <button type="button" class="btn btn-outline" data-push-on><x-ui.icon name="bell" />{{ __('client.push_enable_device') }}</button>
                <button type="button" class="btn btn-outline" data-push-off hidden>{{ __('client.push_disable_device') }}</button>
            </div>
            <p class="text-sm text-ink-soft" data-push-install hidden>{{ __('client.push_install_text') }}</p>
            <p class="text-sm" role="status" data-push-status></p>
        </fieldset>
        <button class="btn btn-primary w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>{{ __('client.preferences_save') }}</button>
    </form>
    @include('partials.push-script')
    <script>
        (async () => {
            const push = window.sitePush;
            const box = document.querySelector('[data-push-device]');
            const on = box.querySelector('[data-push-on]');
            const off = box.querySelector('[data-push-off]');
            const status = document.querySelector('[data-push-status]');
            if (push.needsInstall) { document.querySelector('[data-push-install]').hidden = false; return; }
            if (!push.supported) return;
            if (push.denied) { status.textContent = @json(__('client.push_blocked')); return; }
            const show = (subscribed) => { on.hidden = subscribed; off.hidden = !subscribed; };
            show(!!(await push.current()));
            box.hidden = false;
            on.addEventListener('click', async () => {
                const topics = [...document.querySelectorAll('[data-push-topic]:checked')].map((el) => el.value);
                if (!topics.length) { status.textContent = @json(__('client.push_pick_topic')); return; }
                const ok = await push.enable(topics).catch(() => false);
                status.textContent = ok ? @json(__('client.push_enabled')) : @json(__('client.push_refused'));
                show(ok);
            });
            off.addEventListener('click', async () => {
                await push.disable().catch(() => {});
                status.textContent = @json(__('client.push_disabled'));
                show(false);
            });
        })();
    </script>
</x-layouts.client>
