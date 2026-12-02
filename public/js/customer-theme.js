(() => {
    const key = 'choys.customer-theme';
    const paletteKey = 'choys.customer-palette';
    const palettes = ['coffee', 'pink', 'blue', 'gold', 'green'];
    const root = document.documentElement;

    function apply(theme) {
        root.dataset.customerTheme = theme === 'light' ? 'light' : 'dark';
        const button = document.getElementById('profile-theme-toggle');
        if (button) button.setAttribute('aria-pressed', String(root.dataset.customerTheme === 'light'));
    }

    function applyPalette(palette) {
        const selected = root.dataset.fixedCustomerPalette ?? palette;
        root.dataset.customerPalette = palettes.includes(selected) ? selected : 'coffee';
        const picker = document.getElementById('profile-palette');
        if (picker) picker.value = root.dataset.customerPalette;
    }

    try {
        apply(localStorage.getItem(key) ?? localStorage.getItem('choys.profile-theme'));
        applyPalette(localStorage.getItem(paletteKey));
    } catch {
        apply('dark');
        applyPalette('coffee');
    }

    window.addEventListener('storage', event => {
        if (event.key === key) apply(event.newValue);
        if (event.key === paletteKey) applyPalette(event.newValue);
    });

    document.addEventListener('DOMContentLoaded', () => {
        const button = document.getElementById('profile-theme-toggle');
        const picker = document.getElementById('profile-palette');
        if (picker) {
            applyPalette(root.dataset.customerPalette);
            picker.addEventListener('change', () => {
                applyPalette(picker.value);
                try {
                    localStorage.setItem(paletteKey, root.dataset.customerPalette);
                } catch {}
            });
        }

        if (!button) return;

        apply(root.dataset.customerTheme);
        button.addEventListener('click', () => {
            const theme = root.dataset.customerTheme === 'light' ? 'dark' : 'light';
            apply(theme);
            try {
                localStorage.setItem(key, theme);
            } catch {
                // Vẫn đổi giao diện trên trang hiện tại nếu trình duyệt chặn lưu.
            }
        });
    });
})();
