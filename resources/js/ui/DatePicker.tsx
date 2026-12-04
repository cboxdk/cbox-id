import { DatePicker as CboxDatePicker } from '@cboxdk/cbox-ui';
import type { ComponentProps } from 'react';
import { useFieldControl } from './Field';

export type DatePickerProps = ComponentProps<typeof CboxDatePicker>;

/**
 * A calendar day, as `YYYY-MM-DD` or `null`.
 *
 * NEVER `<input type="date">`: it is drawn by the browser, so it looked different in
 * Chrome, Safari and Firefox, ignored the theme, and opened the operating system's wheel
 * over the form on a phone. This is cbox-ui's picker, the same one every Cbox app has:
 * the reader's language and first day of the week, and a calendar that stays in the page.
 *
 * The only thing added here is the label: cbox-ui's picker reads cbox-ui's `Field`, and
 * this console's forms are built on its own ({@see Field}), so the id, the hint and the
 * error are handed across.
 */
export function DatePicker(props: DatePickerProps) {
    const { required, ...field } = useFieldControl();

    return (
        <CboxDatePicker
            triggerWidth="full"
            {...field}
            {...(required ? { required: true } : {})}
            {...props}
        />
    );
}
