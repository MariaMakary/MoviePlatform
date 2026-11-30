/**
 * Task 1362: after a Livewire form is submitted and comes back with errors, keyboard focus moves to the first invalid
 * field ([aria-invalid="true"]), so keyboard and screen reader users learn what failed instead of landing on the
 * page body. Every form gets it, with nothing to add to the form: a field only needs aria-invalid and an
 * aria-describedby pointing at its error (<x-input> does both). Only a submit moves focus: errors shown while typing
 * (wire:model.live) never do.
 */
let submitted = null;

export function focusFirstErrorAfterSubmit() {
    // Capture phase: runs before Livewire's own submit handler.
    document.addEventListener('submit', (event) => {
        if (event.target.closest('[wire\\:id]')) {
            submitted = event.target;
        }
    }, true);

    const register = () => {
        window.Livewire.hook('commit', ({ component, succeed }) => {
            succeed(() => {
                const form = submitted;

                if (!form || !component.el.contains(form)) {
                    return;
                }

                submitted = null;

                // After Livewire has put the new errors in the page.
                requestAnimationFrame(() => {
                    form.querySelector('[aria-invalid="true"]')?.focus();
                });
            });
        });
    };

    if (window.Livewire) {
        register();
    } else {
        document.addEventListener('livewire:init', register);
    }
}
