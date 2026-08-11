    </main>
    <script>
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        const sidebar = document.querySelector('.sidebar');
        sidebarToggle?.addEventListener('click', () => {
            const open = sidebarToggle.getAttribute('aria-expanded') === 'true';
            sidebarToggle.setAttribute('aria-expanded', String(!open));
            sidebar?.classList.toggle('open', !open);
        });
        document.querySelectorAll('[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || '¿Confirmas esta acción?')) event.preventDefault();
        }));
    </script>
</body>
</html>
