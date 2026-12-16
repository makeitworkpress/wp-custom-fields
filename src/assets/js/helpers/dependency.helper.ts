/**
 * Helper function to create the dependent field functionality
 * 
 * @param {HTMLElement} framework The framework root element
 */
declare var jQuery;

export const DependencyHelper = (framework: HTMLElement) => {

    framework.querySelectorAll('.wpcf-dependent-field').forEach((item: Element) => {
        // Values from our dependency field
        const field = item.classList.contains('wpcf-repeatable-field') ? item.querySelector('.wpcf-repeatable-field-input') : item.querySelector('.wpcf-field-input');
        const equation = field?.getAttribute('data-equation');
        const source = field?.getAttribute('data-source');
        const value = field?.getAttribute('data-value');
        
        if (!equation || !source || !value) {
            return;
        }

        // Target fields
        const selector = item.classList.contains('wpcf-repeatable-field') ? '.wpcf-repeatable-group' : '.wpcf-fields';
        const target = Array.from(item.closest(selector)?.querySelectorAll('.wpcf-field') || []).find(
            (element) => element.classList.contains(`field-id-${source}`)
        ) as HTMLElement | undefined;

        if (!target) {
            return;
        }

        // Listen to all inputs and selects of the source field, so radio buttons and multiple checkboxes are supported as well
        target.querySelectorAll('input, select').forEach((input: Element) => {
            jQuery(input).on('change', () => compare(target, item, equation, value));
        });
    });

    /**
     * Retrieves the current value of a source field
     * @param {HTMLElement} target The source field
     * @param {string} value The value the dependent field looks for, used for fields that may have multiple values
     */
    function getValue(target: HTMLElement, value: string): string {
        const select = target.querySelector('select') as HTMLSelectElement | null;

        if (select) {
            if (select.multiple) {
                return Array.from(select.selectedOptions).some((option) => option.value === value) ? value : '';
            }
            return select.value;
        }

        const radios = target.querySelectorAll('input[type="radio"]') as NodeListOf<HTMLInputElement>;

        if (radios.length) {
            return Array.from(radios).find((radio) => radio.checked)?.value ?? '';
        }

        const checkboxes = target.querySelectorAll('input[type="checkbox"]') as NodeListOf<HTMLInputElement>;

        if (checkboxes.length) {
            return Array.from(checkboxes).some((checkbox) => checkbox.checked && checkbox.dataset.key === value) ? value : '';
        }

        return (target.querySelector('input') as HTMLInputElement | null)?.value ?? '';
    }

    /**
     * Compare values
     * @param {HTMLElement} target The source field that changed its value
     * @param {Element} dependentField The field that depents on the changed field
     * @param {string} equation The equation to compare
     * @param {string} value The value to compare for 
     */
    function compare(target: HTMLElement, dependentField: Element, equation: string, value: string) {
        const currentValue = getValue(target, value);

        if (equation === '=') {
            dependentField.classList.toggle('active', currentValue === value);
        }

        if (equation === '!=') {
            dependentField.classList.toggle('active', currentValue !== value);
        }
    }
};
