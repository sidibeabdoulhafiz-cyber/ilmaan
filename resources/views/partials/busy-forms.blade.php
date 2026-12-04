<script>
    // Immediate feedback on submit and protection against double submission.
    document.addEventListener('submit', (e) => { if (e.target.matches('form[data-busy]')) e.target.classList.add('is-busy'); });
    addEventListener('pageshow', () => document.querySelectorAll('form.is-busy').forEach((f) => f.classList.remove('is-busy')));
</script>
