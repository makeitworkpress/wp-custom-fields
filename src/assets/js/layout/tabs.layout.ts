export const TabsLayout = function() {
    const tabs = document.querySelectorAll('.wpcf-tabs a');

    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();

            const framework = this.closest('.wpcf-framework');
            const activeTab = this.getAttribute('href') || '';
            const section = activeTab.replace('#', '');

            if (! framework || ! section) {
                return;
            }

            const frame = framework.id;

            // Change our active section
            const customFieldsSection = document.getElementById(`wp_custom_fields_section_${frame}`) as HTMLInputElement | null;
            if (customFieldsSection) {
                customFieldsSection.value = section;
            }

            // Remove current active classes
            framework.querySelectorAll('.wpcf-tabs a').forEach(tab => tab.classList.remove('active'));
            framework.querySelectorAll('.wpcf-section').forEach(section => section.classList.remove('active'));

            // Add active class to our new things, within this framework only
            this.classList.add('active');
            const newActiveTab = Array.from(framework.querySelectorAll('.wpcf-section')).find((element: Element) => element.id === section) as HTMLElement | undefined;
            if (newActiveTab) {
                newActiveTab.classList.add('active');
            }
        });
    });
};