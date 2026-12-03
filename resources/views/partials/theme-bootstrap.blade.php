{{-- Applied before stylesheets paint to avoid a flash of the wrong theme. --}}
<script>
    (function () {
        try {
            var stored = window.localStorage.getItem('cmms-theme');
            var theme = stored === 'light' || stored === 'dark'
                ? stored
                : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }

            document.documentElement.style.colorScheme = theme;
        } catch (error) {
            // No storage access: fall back to the browser colour scheme.
        }
    })();
</script>
