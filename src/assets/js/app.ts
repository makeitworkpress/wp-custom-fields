/**
 * This script bundles all the modules from the WP_Custom_Fields Application
 * and executes them.
 */
'use strict';

import { FieldsModule } from './modules/fields.module';
import { OptionsLayout } from './layout/options.layout';
import { TabsLayout } from './layout/tabs.layout';

const InitWPCF = () => {
    const frameworks = document.querySelectorAll('.wpcf-framework') as NodeListOf<HTMLElement>;
    (window as any).wpcfCodeMirror = (window as any).wpcfCodeMirror || {};

    // Multiple frameworks can exist for each page. An error in one framework never stops the others.
    frameworks.forEach(framework => {
        try {
            FieldsModule(framework);  
            OptionsLayout(framework);
        } catch (error) {
            console.error('WP Custom Fields: a framework could not be initialized.', error);
        }
    });

    TabsLayout();
}

// Boot after document is loaded
document.addEventListener('DOMContentLoaded', () => InitWPCF());