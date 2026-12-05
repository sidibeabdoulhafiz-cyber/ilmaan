<script>
    // CDC 10 "Vu" marker, kept on this device only.
    (() => {
        const key = 'ilmaan-portfolio-seen';
        let seen = [];
        try { seen = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {}
        document.querySelectorAll('[data-portfolio-id]').forEach((card) => { if (seen.includes(Number(card.dataset.portfolioId))) card.setAttribute('data-seen', ''); });
        const current = document.querySelector('[data-portfolio-current]');
        if (current) {
            const id = Number(current.dataset.portfolioCurrent);
            if (!seen.includes(id)) { seen.push(id); try { localStorage.setItem(key, JSON.stringify(seen.slice(-500))); } catch (e) {} }
        }
    })();
</script>
