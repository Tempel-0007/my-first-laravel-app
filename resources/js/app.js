import Alpine from 'alpinejs';

window.Alpine = Alpine;

const applyTheme = (theme) => {
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const dark = theme === 'dark' || (theme === 'system' && prefersDark);

    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.dataset.theme = theme;
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
};

Alpine.store('theme', {
    value: localStorage.getItem('theme') || 'system',

    set(theme) {
        this.value = theme;
        localStorage.setItem('theme', theme);
        applyTheme(theme);
    },

    toggle() {
        this.set(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
    },
});

Alpine.store('confirmDialog', {
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Delete',
    form: null,

    ask(form, options = {}) {
        this.form = form;
        this.title = options.title || 'Are you sure?';
        this.message = options.message || 'This action cannot be undone.';
        this.confirmLabel = options.confirmLabel || 'Delete';
        this.open = true;
    },

    close() {
        this.open = false;
        this.form = null;
    },

    confirm() {
        const form = this.form;
        this.close();
        form?.submit();
    },
});

Alpine.data('shell', () => ({
    sidebarOpen: false,

    collapsed: localStorage.getItem('sidebar-collapsed') === 'true',

    toggleSidebar() {
        this.collapsed = !this.collapsed;
        localStorage.setItem('sidebar-collapsed', String(this.collapsed));
    },
}));

Alpine.start();

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if ((localStorage.getItem('theme') || 'system') === 'system') {
        applyTheme('system');
    }
});
