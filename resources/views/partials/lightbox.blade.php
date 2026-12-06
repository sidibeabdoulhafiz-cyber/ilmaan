{{-- Full-screen image viewer: swipe on mobile, arrows on the keyboard, share the picture. Opened by any [data-open="index"] button. --}}
@if ($images !== [])
        <dialog class="lightbox" aria-label="Images en plein écran" data-lightbox
                data-images='@json($images)'>
            <div class="flex items-center justify-between px-3 py-2">
                <p class="text-sm text-white/70 tabular-nums" data-counter></p>
                <div class="flex items-center gap-2">
                    <button type="button" class="lb-btn" data-share-image data-url="{{ $shareUrl }}" data-title="{{ $shareTitle }}" aria-label="Partager cette image"><x-ui.icon name="share" class="size-6" /></button>
                    <button type="button" class="lb-btn" data-close aria-label="Fermer"><x-ui.icon name="close" class="size-6" /></button>
                </div>
            </div>
            <figure><img alt="" data-image></figure>
            <div class="flex items-center justify-between gap-3 px-3 pt-2 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <button type="button" class="lb-btn" data-prev aria-label="Image précédente"><x-ui.icon name="arrow-left" class="size-6" /></button>
                <p class="text-center text-sm text-white/80" data-caption></p>
                <button type="button" class="lb-btn" data-next aria-label="Image suivante"><x-ui.icon name="arrow" class="size-6" /></button>
            </div>
        </dialog>
    <script>
        (() => {
            // Full screen with swipe on mobile, arrows on the keyboard.
            const box = document.querySelector('[data-lightbox]');
            const images = JSON.parse(box.dataset.images);
            const img = box.querySelector('[data-image]');
            let current = 0;
            const show = (i) => {
                current = (i + images.length) % images.length;
                const item = images[current];
                img.src = item.src; img.srcset = item.srcset; img.sizes = '100vw'; img.alt = item.alt || '';
                box.querySelector('[data-caption]').textContent = item.caption || '';
                box.querySelector('[data-counter]').textContent = (current + 1) + ' / ' + images.length;
            };
            document.querySelectorAll('[data-open]').forEach((b) => b.addEventListener('click', () => { show(Number(b.dataset.open)); box.showModal(); }));
            box.querySelector('[data-close]').addEventListener('click', () => box.close());
            // Share the picture itself where the phone allows it, with the link of the work; else the link.
            const shareButton = box.querySelector('[data-share-image]');
            shareButton.addEventListener('click', async () => {
                const link = { title: shareButton.dataset.title, text: shareButton.dataset.title, url: shareButton.dataset.url };
                try {
                    const blob = await (await fetch(images[current].src)).blob();
                    const file = new File([blob], 'ilmaan-' + (current + 1) + '.' + (blob.type.split('/')[1] || 'webp'), { type: blob.type });
                    if (navigator.canShare && navigator.canShare({ files: [file] })) { await navigator.share({ ...link, files: [file] }); return; }
                } catch (e) { if (e.name === 'AbortError') return; }
                if (navigator.share) { navigator.share(link).catch(() => {}); return; }
                window.open('https://wa.me/?text=' + encodeURIComponent(link.title + ' ' + link.url), '_blank', 'noopener');
            });
            box.querySelector('[data-prev]').addEventListener('click', () => show(current - 1));
            box.querySelector('[data-next]').addEventListener('click', () => show(current + 1));
            box.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') show(current - 1); if (e.key === 'ArrowRight') show(current + 1); });
            let startX = null;
            box.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
            box.addEventListener('touchend', (e) => {
                if (startX === null) return;
                const dx = e.changedTouches[0].clientX - startX;
                if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
                startX = null;
            });
            box.querySelector('figure').addEventListener('click', (e) => { if (e.target === e.currentTarget) box.close(); });
        })();
    </script>
@endif
