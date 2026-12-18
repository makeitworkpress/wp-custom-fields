/**
 * Functions for option pages
 */
export const OptionsLayout = (framework) => {
    if (! framework.classList.contains('wpcf-options-page')) {
        return;
    }

    // Restoring a section or resetting all settings can't be undone, so these buttons ask for a confirmation first
    const form = framework.closest('form');
    const confirmButtons = (form || framework).querySelectorAll('[data-wpcf-confirm]') as NodeListOf<HTMLElement>;

    confirmButtons.forEach(button => {
        button.addEventListener('click', (event) => {
            if (! window.confirm(button.dataset.wpcfConfirm || '')) {
                event.preventDefault();
            }
        });
    });

    const scrollHeader = framework.querySelector('.wpcf-notifications') as HTMLElement | null;

    if (! scrollHeader) {
        return;
    }

    const scrollWidth = scrollHeader.offsetWidth;
    let scrollPosition = 0;

    window.addEventListener('scroll', () => {
        scrollPosition = window.scrollY;

        if (scrollPosition > 50) {
            scrollHeader.style.width = `${scrollWidth}px`;
            scrollHeader.closest('.wpcf-header')?.classList.add('wpfc-header-scrolling');
        } else {
            scrollHeader.closest('.wpcf-header')?.classList.remove('wpfc-header-scrolling');
        }
    });
}