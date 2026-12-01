let submitted = null;

export function focusFirstErrorAfterSubmit() {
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
