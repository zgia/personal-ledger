import { ref } from 'vue';

const isDark = ref(
    typeof document !== 'undefined' && document.documentElement.classList.contains('dark'),
);

function applyTheme(dark: boolean) {
    isDark.value = dark;
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('ledger-theme', dark ? 'dark' : 'light');
}

export function useTheme() {
    return {
        isDark,
        toggleTheme: () => applyTheme(!isDark.value),
    };
}
