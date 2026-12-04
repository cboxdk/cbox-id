import { useTranslator as useConsoleTranslator } from '@/i18n';
import {
    CboxLocalizationProvider,
    Sheet,
    useCboxLocalization,
    useSheetClose,
} from '@cboxdk/cbox-ui';
import { Slot } from 'radix-ui';
import {
    createContext,
    type ReactNode,
    type RefObject,
    useCallback,
    useContext,
    useLayoutEffect,
    useState,
} from 'react';

export interface DialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: ReactNode;
    /**
     * One sentence on what confirming will do. A dialog announced as nothing but its title
     * tells a screen-reader user that something opened and not what it wants.
     */
    description?: ReactNode;
    /** The buttons, right-aligned in a footer that stays in view. Cancel first, the action last. */
    footer?: ReactNode;
    /** The panel's width on a wide screen: 26, 30 or 44rem. A phone's sheet is full width. */
    size?: 'sm' | 'md' | 'lg';
    /**
     * `panel` is a record opened beside its list, and gets the widest panel whatever `size`
     * says. `dialog` and `sheet` are the same thing and remain only so callers read as before.
     */
    presentation?: 'dialog' | 'panel' | 'sheet';
    /**
     * The control focus moves to when the dialog opens: the button of a "Confirm it's
     * you", the heading of a step. Without it the sheet focuses the first field in its
     * body, else its close button (never a destructive footer action).
     *
     * On a touch screen a text field is NOT focused, as the sheet itself would not: the
     * keyboard would rise over the sheet before the person has read what it asks.
     */
    initialFocus?: RefObject<HTMLElement | null>;
    children?: ReactNode;
}

// The sheet's own two tests, so this agrees with it about what a touch screen and a text field are.
const TOUCH = '(pointer: coarse)';
const TEXT_ENTRY =
    'textarea, [contenteditable="true"], input:not([type="checkbox"]):not([type="radio"]):not([type="button"]):not([type="submit"]):not([type="range"]):not([type="color"]):not([type="file"])';

const Layer = createContext<HTMLElement | null>(null);

/**
 * WHERE A MENU INSIDE A DIALOG IS PORTALLED: into the dialog's own layer, not `<body>`.
 *
 * The sheet keeps focus inside itself, and "itself" is its layer. A select, a menu or a
 * popover portalled to `<body>` is outside it, so the moment its list took focus the
 * sheet took focus back to its first control, the close button, and the Enter meant
 * for an option closed the dialog instead. Undefined on a page, where `<body>` is right.
 */
export function useDialogLayer(): HTMLElement | undefined {
    return useContext(Layer) ?? undefined;
}

/**
 * A modal, and never a centred one.
 *
 * Cbox does not centre a modal over the page: a confirmation or a short form opens in the
 * shared `Sheet` of cbox-ui, a panel from the right on a wide screen and a bottom sheet on
 * a phone, where the actions are under the thumb and the sheet drags down to close. This
 * component is that sheet under the console's own name for it, so the confirmations
 * written against `Dialog` did not each have to change.
 *
 * The sheet owns the parts that are easy to get wrong and invisible when you do: focus
 * moves in on open and back to whatever opened it on close (no trigger needed, so a menu
 * item or a shortcut can open one), Tab is trapped inside, Escape closes, everything
 * behind it is inert, and the page underneath does not scroll.
 */
export function Dialog({
    open,
    onOpenChange,
    title,
    description,
    footer,
    size = 'md',
    presentation = 'dialog',
    initialFocus,
    children,
}: DialogProps) {
    const { t: consoleT } = useConsoleTranslator();
    const shell = useCboxLocalization();

    // The sheet makes its layer and does not hand it out, so a hidden mark in the title
    // finds it. In the title because that is the one part every sheet draws.
    const [layer, setLayer] = useState<HTMLElement | null>(null);
    const findLayer = useCallback((mark: HTMLElement | null): void => {
        setLayer(mark?.closest<HTMLElement>('[data-cbx-dialog-layer]') ?? null);
    }, []);

    /*
     * AFTER THE SHEET HAS PLACED FOCUS, not instead of it. A child's layout effect runs
     * before its parent's, so by the time this one runs the sheet has already recorded
     * what opened it and focused its own default; moving focus here changes where the
     * person starts and leaves where they return to alone.
     */
    useLayoutEffect(() => {
        const target = open ? initialFocus?.current : null;

        if (target === null || target === undefined) {
            return;
        }

        const touch = typeof window.matchMedia === 'function' && window.matchMedia(TOUCH).matches;

        if (!touch || !target.matches(TEXT_ENTRY)) {
            target.focus({ preventScroll: true });
        }
    }, [open, initialFocus]);

    return (
        /*
         * THE CLOSE BUTTON'S NAME, on every page. The sheet asks the host's translator for
         * "Close", and only the console's layout provides one: the account pages, the
         * hosted sign-in and the setup portal would have announced it in English whatever
         * language the page was in.
         */
        <CboxLocalizationProvider
            locale={shell.locale}
            formatDate={shell.formatDate}
            translate={(message, values) =>
                message === 'Close' ? consoleT('console.close_7d9eb7ac') : shell.t(message, values)
            }
        >
            <Layer.Provider value={layer}>
                <Sheet
                    open={open}
                    onOpenChange={onOpenChange}
                    title={
                        <>
                            {title}
                            <span ref={findLayer} hidden />
                        </>
                    }
                    description={description}
                    footer={footer}
                    size={presentation === 'panel' ? 'lg' : size}
                    className="cbx-dialog"
                >
                    {children}
                </Sheet>
            </Layer.Provider>
        </CboxLocalizationProvider>
    );
}

/**
 * Closes the dialog it is inside. Useful for a "Cancel" in the footer that should not
 * also have to be wired to the caller's state: `<DialogClose asChild><Button>…`.
 *
 * There is no exported Trigger, and that is not an omission: callers set `open`
 * themselves, and focus still returns to whatever they clicked.
 */
export function DialogClose({ children }: { asChild?: boolean; children: ReactNode }) {
    const close = useSheetClose();

    return <Slot.Root onClick={close}>{children}</Slot.Root>;
}
