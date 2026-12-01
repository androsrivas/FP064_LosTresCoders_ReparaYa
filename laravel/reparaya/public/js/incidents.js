// Gestión global del modal de detalle de incidencia, comentarios AJAX y confirmaciones.
document.addEventListener('DOMContentLoaded', () => {
    const detailModalEl = document.getElementById('detailModal');
    const detailContentEl = document.getElementById('detailContent');

    function initDetailWidgets(container) {
        if (!container) return;

        container.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
            bootstrap.Tooltip.getOrCreateInstance(el);
        });

        const messagesBox = container.querySelector('.mensajes-contenedor');
        if (messagesBox) {
            messagesBox.scrollTop = messagesBox.scrollHeight;
        }
    }

    async function loadIncidentDetail(url, focusInput = false) {
        if (!detailContentEl) return;

        const res = await fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
        });

        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }

        detailContentEl.innerHTML = await res.text();
        initDetailWidgets(detailContentEl);

        if (focusInput) {
            const input = detailContentEl.querySelector('.js-incident-comment-form input[name="body"]');
            if (input) input.focus();
        }
    }

    // Exponer helper global para que agenda.js u otros módulos puedan abrir el modal por URL
    window.openIncidentDetailModal = async (url) => {
        if (!detailModalEl || !detailContentEl || !url) return;

        detailContentEl.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-warning" role="status"></div>
                <p class="text-light small mt-2 mb-0">Cargando información del servicio...</p>
            </div>
        `;

        bootstrap.Modal.getOrCreateInstance(detailModalEl).show();

        try {
            await loadIncidentDetail(url);
        } catch (err) {
            detailContentEl.innerHTML = `<div class="alert alert-danger mb-0">No se ha podido cargar el detalle (${err.message}).</div>`;
        }
    };

    // Apertura desde cualquier botón con data-detail-url (Mis Gestiones, Agenda, Admin)
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-detail-url]');
        if (!trigger || trigger.id === 'incidentDetailContainer') return;

        window.openIncidentDetailModal(trigger.dataset.detailUrl);
    });

    // Envío AJAX de comentarios en el foro del modal
    document.addEventListener('submit', async (event) => {
        const commentForm = event.target.closest('.js-incident-comment-form');
        if (commentForm) {
            event.preventDefault();

            const input = commentForm.querySelector('input[name="body"]');
            const submitBtn = commentForm.querySelector('button[type="submit"]');
            const reloadUrl = commentForm.dataset.reloadUrl;

            if (!input || !input.value.trim()) return;
            if (submitBtn) submitBtn.disabled = true;

            try {
                const res = await fetch(commentForm.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                    body: new FormData(commentForm),
                });

                const data = await res.json();

                if (!res.ok || !data.ok) {
                    const errorMsg = data?.errors?.body?.[0] || data?.message || 'No se pudo enviar el mensaje.';
                    alert(errorMsg);
                    if (submitBtn) submitBtn.disabled = false;
                    return;
                }

                if (reloadUrl) {
                    await loadIncidentDetail(reloadUrl, true);
                }
            } catch {
                alert('Error de conexión al enviar el mensaje.');
                if (submitBtn) submitBtn.disabled = false;
            }
            return;
        }

        // Confirmación estándar para formularios de cancelación
        const confirmMessage = event.target.dataset.confirm;
        if (confirmMessage && !confirm(confirmMessage)) {
            event.preventDefault();
        }
    });
});