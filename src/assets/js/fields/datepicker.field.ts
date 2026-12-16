/**
 * Initializes our datepicker using the flatpickr library
 * @param {HTMLElement} framework The parent framework element
 */
declare var flatpickr;

export const DatepickerField = (framework: HTMLElement) => {

    if (typeof flatpickr !== 'function') {
        return;
    }

    interface FlatpickrConfig {
        altFormat?: string;
        altInput?: boolean;
        dateFormat?: string;
        time_24hr?: boolean;
        wrap?: boolean;
        [key: string]: any; // Additional properties
    }
    
    const defaults: FlatpickrConfig = {
        altFormat: 'F j, Y',
        altInput: true,
        dateFormat: 'U',
        time_24hr: true,
        wrap: true
    };
    
    const datePicker = framework.querySelectorAll('.wpcf-datepicker');
    
    /**
     * The custom properties that can be set through data attributes.
     * The date-format is intentionally not applied: values have always been stored as unix timestamps,
     * and changing the format would make existing values unreadable.
     */
    const customProperties: string[] = ['enable-time', 'alt-format', 'locale', 'max-date', 'min-date', 'mode', 'no-calendar', 'week-numbers'];
    const booleanProperties: string[] = ['enable-time', 'no-calendar', 'week-numbers'];
    
    (datePicker as NodeListOf<HTMLElement>).forEach((element: HTMLElement) => {

        // Each datepicker has its own configuration, so settings never leak to other datepickers
        const config: FlatpickrConfig = { ...defaults };
        
        customProperties.forEach((attribute: string) => {
            const propertyValue = element.getAttribute(`data-${attribute}`);
            
            if (propertyValue) {
                const propertyName = attribute.replace(/-([a-z])/g, (match, letter) => letter.toUpperCase());
                config[propertyName] = booleanProperties.includes(attribute) ? ! ['0', 'false'].includes(propertyValue) : propertyValue;
            }
        });
    
        flatpickr(element, config);
    });

};