import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useRef, useState } from 'react';
import { describe, expect, it } from 'vitest';
import { Button } from './Button';
import { Dialog } from './Dialog';

function Harness({ presentation = 'dialog' }: { presentation?: 'dialog' | 'panel' | 'sheet' }) {
    const [open, setOpen] = useState(false);

    return (
        <>
            <button type="button" onClick={() => setOpen(true)}>
                Delete endpoint
            </button>
            <button type="button">Behind the dialog</button>

            <Dialog
                presentation={presentation}
                open={open}
                onOpenChange={setOpen}
                title="Delete this endpoint?"
                description="Deliveries stop immediately and the signing secret is destroyed."
                footer={
                    <>
                        <Button onClick={() => setOpen(false)}>Cancel</Button>
                        <Button variant="danger">Delete</Button>
                    </>
                }
            >
                <label htmlFor="confirm">Type the name to confirm</label>
                <input id="confirm" />
            </Dialog>
        </>
    );
}

describe.each(['dialog', 'panel', 'sheet'] as const)('Dialog (%s)', (presentation) => {
    it('is announced by its title and its description, not by its title alone', async () => {
        render(<Harness presentation={presentation} />);
        await userEvent.click(screen.getByRole('button', { name: 'Delete endpoint' }));

        const dialog = screen.getByRole('dialog');

        expect(dialog).toHaveAccessibleName('Delete this endpoint?');
        expect(dialog).toHaveAccessibleDescription(
            'Deliveries stop immediately and the signing secret is destroyed.',
        );
    });

    it('traps Tab inside itself, which the Alpine version never did', async () => {
        render(<Harness presentation={presentation} />);
        await userEvent.click(screen.getByRole('button', { name: 'Delete endpoint' }));

        const inside = [
            screen.getByRole('button', { name: 'Close' }),
            screen.getByLabelText('Type the name to confirm'),
            screen.getByRole('button', { name: 'Cancel' }),
            screen.getByRole('button', { name: 'Delete' }),
        ];

        // Walk one full cycle and a step beyond it: focus must never land on the page.
        for (let i = 0; i < inside.length + 2; i += 1) {
            // Sequential by definition: each Tab depends on where the last one landed.
            // eslint-disable-next-line no-await-in-loop
            await userEvent.tab();
            expect(inside).toContain(document.activeElement);
        }
    });

    it('closes on Escape and gives focus back to what opened it', async () => {
        render(<Harness presentation={presentation} />);

        const trigger = screen.getByRole('button', { name: 'Delete endpoint' });
        await userEvent.click(trigger);
        expect(screen.getByRole('dialog')).toBeInTheDocument();

        await userEvent.keyboard('{Escape}');

        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
        // Focus goes back after the unmount commit, not during it.
        await waitFor(() => expect(trigger).toHaveFocus());
    });

    it('hides the page behind it from assistive technology while it is open', async () => {
        render(<Harness presentation={presentation} />);
        await userEvent.click(screen.getByRole('button', { name: 'Delete endpoint' }));

        // `inert`, which takes the page out of the accessibility tree AND out of reach of
        // a click or a Tab. jsdom's role queries do not know the attribute, so ask for it.
        expect(screen.getByText('Behind the dialog').closest('[inert]')).not.toBeNull();
        expect(screen.getByRole('dialog').closest('[inert]')).toBeNull();
    });

    it('has no accessibility violations', async () => {
        const { baseElement } = render(<Harness presentation={presentation} />);
        await userEvent.click(screen.getByRole('button', { name: 'Delete endpoint' }));

        await expect(baseElement).toHaveNoAxeViolations();
    });
});

function Rename() {
    const [open, setOpen] = useState(false);
    const confirm = useRef<HTMLButtonElement>(null);

    return (
        <>
            <button type="button" onClick={() => setOpen(true)}>
                Disconnect
            </button>

            <Dialog
                open={open}
                onOpenChange={setOpen}
                title="Confirm it's you"
                initialFocus={confirm}
                footer={
                    <button type="button" ref={confirm}>
                        Use a passkey
                    </button>
                }
            >
                <label htmlFor="name">Name</label>
                <input id="name" />
            </Dialog>
        </>
    );
}

describe('Dialog initialFocus', () => {
    it('starts on the control the caller names, and still returns to what opened it', async () => {
        render(<Rename />);

        const trigger = screen.getByRole('button', { name: 'Disconnect' });
        await userEvent.click(trigger);

        // Not the first field in the body, which is where the sheet starts on its own.
        expect(screen.getByRole('button', { name: 'Use a passkey' })).toHaveFocus();

        await userEvent.keyboard('{Escape}');
        await waitFor(() => expect(trigger).toHaveFocus());
    });
});
