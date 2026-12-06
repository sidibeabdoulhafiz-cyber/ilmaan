@once
{{-- CDC 13.2: subscribe this device to notifications, or stop them, in one gesture. --}}
<script>
    window.sitePush = (() => {
        const key = @json(app(\App\Contracts\PushSender::class)->publicKey());
        const url = @json(route('client.push.store'));
        const token = @json(csrf_token());
        const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && !!key;
        const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
        const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
        const toBytes = (b64) => {
            const raw = atob((b64 + '='.repeat((4 - b64.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
            return Uint8Array.from(raw, (c) => c.charCodeAt(0));
        };
        const send = (method, body) => fetch(url, {
            method, credentials: 'same-origin', body: JSON.stringify(body),
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
        });
        const current = async () => {
            if (!supported) return null;
            const reg = await navigator.serviceWorker.getRegistration();
            return reg ? reg.pushManager.getSubscription() : null;
        };
        return {
            supported,
            // iPhone: notifications only work once the site is on the home screen (CDC 13.2).
            needsInstall: ios && !standalone,
            denied: 'Notification' in window && Notification.permission === 'denied',
            current,
            async enable(topics) {
                if (!supported) return false;
                const reg = await navigator.serviceWorker.register('/sw.js');
                await navigator.serviceWorker.ready;
                if (await Notification.requestPermission() !== 'granted') return false;
                const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toBytes(key) });
                const encodings = PushManager.supportedContentEncodings || ['aesgcm'];
                const res = await send('POST', { ...sub.toJSON(), contentEncoding: encodings.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm', topics });
                return res.ok;
            },
            async disable() {
                const sub = await current();
                if (!sub) return true;
                await send('DELETE', { endpoint: sub.endpoint });
                return sub.unsubscribe();
            },
        };
    })();
</script>
@endonce
