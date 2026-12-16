/**
 * Our icon field, allowing search or icons
 * @param {HTMLElement} framework The parent framework element
 */
export const IconsField = (framework: HTMLElement) => {

    const searchFields = framework.querySelectorAll('.wpcf-icons-search') as NodeListOf<HTMLInputElement>;
    
    searchFields.forEach((searchField: HTMLInputElement) => {

        // The icons belonging to this search field (also within repeatable fields)
        const container = (searchField.closest('.wpcf-repeatable-field, .wpcf-field') || searchField.parentElement) as HTMLElement;
        let icons: NodeListOf<HTMLLIElement> | null = null;

        searchField.addEventListener('input', () => {
    
            if (!icons) {
                icons = container.querySelectorAll('.wpcf-icon-list li');
            }

            const search = searchField.value.trim().toLowerCase();
    
            icons.forEach((icon: HTMLLIElement) => {
                // Reset visibility
                if (!search) {
                    icon.classList.remove('hidden');
                    return;
                }
    
                // Hide non matching icons
                if (icon.dataset.icon && icon.dataset.icon.toLowerCase().includes(search)) {
                    icon.classList.remove('hidden');
                } else {
                    icon.classList.add('hidden');
                }
            });
        });
    });
    
}