@php $link = $code->link(); @endphp
<input id="referral-link" type="text" class="field" value="{{ $link }}" readonly aria-label="{{ __('referrals.your_link') }}">
<div class="grid gap-3 sm:flex sm:flex-wrap">
    <button type="button" id="copy-link" class="btn btn-primary" data-copied="{{ __('referrals.copied') }}"><x-ui.icon name="link" />{{ __('referrals.copy') }}</button>
    <a href="https://wa.me/?text={{ rawurlencode(__('referrals.whatsapp_message', ['link' => $link, 'code' => $code->code])) }}" class="btn btn-outline" target="_blank" rel="noopener noreferrer"><x-ui.icon name="whatsapp" />{{ __('referrals.share_whatsapp') }}</a>
</div>
<script>
    // Copy the link; the field stays selectable when the clipboard is unavailable.
    document.getElementById('copy-link').addEventListener('click', async (e) => {
        const field = document.getElementById('referral-link');
        field.select();
        try { await navigator.clipboard.writeText(field.value); e.currentTarget.lastChild.textContent = e.currentTarget.dataset.copied; } catch (_) {}
    });
</script>
