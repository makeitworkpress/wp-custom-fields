/**
 * Executes Field modules
 */

import { ButtonField } from '../fields/button.field';
import { CodeField } from '../fields/code.field';
import { ColorpickerField } from '../fields/colorpicker.field';
import { DatepickerField } from '../fields/datepicker.field';
import { HeadingField } from '../fields/heading.field';
import { IconsField } from '../fields/icons.field';
import { LocationField } from '../fields/location.field';
import { MediaField } from '../fields/media.field';
import { RepeatableField } from '../fields/repeatable.field';
import { SelectField } from '../fields/select.field';
import { SliderField } from '../fields/slider.field';

import { DependencyHelper } from '../helpers/dependency.helper';

/**
 * Executes a single field module. An error within one field (for example, a missing third-party library)
 * is logged, but never prevents the other fields from initializing.
 */
const run = (name: string, callback: () => void) => {
    try {
        callback();
    } catch (error) {
        console.error(`WP Custom Fields: the ${name} field could not be initialized.`, error);
    }
};

export const FieldsModule = (framework: HTMLElement, isRepeatable = false) => {

    // Those fields can also live in the customizer, without a framework element, 
    // executed after a small time-out to hack loading after customizer
    setTimeout(() => {
        run('heading', () => HeadingField());
        run('select', () => SelectField());
    }, 10)
    
    // Fields that require JS
    if (! framework) {
        return;
    }

    run('button', () => ButtonField(framework));
    run('code', () => CodeField(framework));
    run('colorpicker', () => ColorpickerField(framework));
    run('datepicker', () => DatepickerField(framework));
    run('icons', () => IconsField(framework));
    run('location', () => LocationField(framework));
    run('media', () => MediaField(framework));
    run('slider', () => SliderField(framework));

    // Dependent fields helper
    run('dependency', () => DependencyHelper(framework)); 

    // The fields function is also invoked by the repeatable field. 
    // To avoid circular execution, only execute repeatable when not being a repeatable
    if( ! isRepeatable ) {
        run('repeatable', () => RepeatableField(framework));
    }
    
};