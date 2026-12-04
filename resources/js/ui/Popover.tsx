import { Popover as Primitive } from 'radix-ui';
import type { ComponentPropsWithoutRef } from 'react';
import { cn } from '@/lib/cn';
import { useDialogLayer } from './Dialog';

export const Popover = Primitive.Root;
export const PopoverTrigger = Primitive.Trigger;
export const PopoverAnchor = Primitive.Anchor;

export function PopoverContent({
    className,
    align = 'start',
    sideOffset = 6,
    children,
    ...props
}: ComponentPropsWithoutRef<typeof Primitive.Content>) {
    // Inside a dialog this opens in the dialog's layer, where the dialog leaves focus alone.
    const layer = useDialogLayer();

    return (
        <Primitive.Portal container={layer}>
            <Primitive.Content
                align={align}
                sideOffset={sideOffset}
                className={cn('idc-popover', className)}
                {...props}
            >
                {children}
            </Primitive.Content>
        </Primitive.Portal>
    );
}
