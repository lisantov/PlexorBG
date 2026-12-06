/** Включает тёмную тему (единственный режим интерфейса). */
export function initializeTheme(): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.classList.add('dark');
    localStorage.removeItem('appearance');
}