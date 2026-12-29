<script>
    // Auto-submit the photo form when a file is picked.
    document.querySelectorAll('[data-photo-form]').forEach((input) => {
        input.addEventListener('change', () => {
            if (input.files.length > 0) {
                input.closest('form').submit();
            }
        });
    });

    // Remove a photo without leaving the page.
    document.querySelectorAll('[data-photo-remove]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (! await window.salonConfirm('Remove this photo?', 'Remove')) {
                return;
            }
            try {
                const response = await fetch(button.dataset.removeUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': button.dataset.csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                if (response.ok) {
                    window.location.reload();
                } else {
                    window.salonToast('Could not remove the photo. Please try again.', 'error');
                }
            } catch {
                window.salonToast('Could not remove the photo. Please try again.', 'error');
            }
        });
    });
</script>
