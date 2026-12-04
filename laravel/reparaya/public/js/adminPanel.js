document.addEventListener('DOMContentLoaded', () => {
    const PAGE_SIZE = 20;
    const routes = window.adminPanelConfig?.routes || {};

    // =========================================================================
    // 1. GESTIÓN DE PESTAÑAS Y BOTONES CONTEXTUALES
    // =========================================================================
    const tabButtons = document.querySelectorAll('[data-admin-tab]');
    const tabPanes = document.querySelectorAll('[data-admin-pane]');
    const tabActions = document.querySelectorAll('[data-tab-action]');
    const searchInput = document.getElementById('adminTableSearch');

    let activeTab = document.querySelector('[data-admin-tab].active')?.dataset.adminTab || 'incidencias';
    let selectedPeriod = null;

    const tablePages = {};
    document.querySelectorAll('[data-paginated-table]').forEach((table) => {
        tablePages[table.dataset.paginatedTable] = 1;
    });

    function activateTab(tabKey) {
        activeTab = tabKey;

        tabButtons.forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.adminTab === tabKey);
        });

        tabPanes.forEach((pane) => {
            pane.classList.toggle('d-none', pane.dataset.adminPane !== tabKey);
        });

        tabActions.forEach((actionBtn) => {
            actionBtn.classList.toggle('d-none', actionBtn.dataset.tabAction !== tabKey);
        });

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabKey);
        window.history.replaceState({}, '', url);

        if (searchInput) {
            searchInput.value = '';
        }

        tablePages[tabKey] = 1;
        applyFiltersAndPagination(tabKey);
    }

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.adminTab));
    });

    // =========================================================================
    // 2. BUSCADOR, FILTRO DE PERIODO Y PAGINACIÓN (20 REGISTROS / PÁGINA)
    // =========================================================================
    function applyFiltersAndPagination(tabKey) {
        const pane = document.querySelector(`[data-admin-pane="${tabKey}"]`);
        if (!pane) return;

        const table = pane.querySelector(`[data-paginated-table="${tabKey}"]`);
        const controlsContainer = pane.querySelector(`[data-pagination-controls="${tabKey}"]`);
        if (!table) return;

        const tbody = table.querySelector('tbody');
        const allRows = Array.from(tbody.querySelectorAll('tr[data-filter-row]'));
        const term = (tabKey === activeTab && searchInput ? searchInput.value : '').trim().toLowerCase();

        // Filtrado por texto y, en liquidaciones, por periodo mensual seleccionado
        const matchingRows = allRows.filter((row) => {
            const textMatch = !term || row.textContent.toLowerCase().includes(term);
            const periodMatch = tabKey !== 'liquidaciones' || !selectedPeriod || row.dataset.period === selectedPeriod;
            return textMatch && periodMatch;
        });

        // Fila dinámica cuando el filtro no devuelve resultados
        let noResultsRow = tbody.querySelector('tr[data-filter-empty]');
        if (allRows.length > 0 && matchingRows.length === 0) {
            if (!noResultsRow) {
                const colCount = table.querySelectorAll('thead th').length || 1;
                noResultsRow = document.createElement('tr');
                noResultsRow.setAttribute('data-filter-empty', '1');
                noResultsRow.innerHTML = `<td colspan="${colCount}" class="text-center py-4 text-muted">No se encontraron registros que coincidan con el filtro.</td>`;
                tbody.appendChild(noResultsRow);
            }
            noResultsRow.classList.remove('d-none');
        } else if (noResultsRow) {
            noResultsRow.classList.add('d-none');
        }

        const totalItems = matchingRows.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));
        let currentPage = tablePages[tabKey] || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;
        tablePages[tabKey] = currentPage;

        const startIndex = (currentPage - 1) * PAGE_SIZE;
        const endIndex = startIndex + PAGE_SIZE;

        allRows.forEach((row) => row.classList.add('d-none'));
        matchingRows.slice(startIndex, endIndex).forEach((row) => row.classList.remove('d-none'));

        renderPaginationControls(tabKey, controlsContainer, totalItems, currentPage, totalPages, startIndex, endIndex);
    }

    function renderPaginationControls(tabKey, container, totalItems, currentPage, totalPages, startIndex, endIndex) {
        if (!container) return;

        if (totalItems === 0) {
            container.innerHTML = '';
            return;
        }

        const from = startIndex + 1;
        const to = Math.min(endIndex, totalItems);

        let buttonsHtml = '';
        if (totalPages > 1) {
            buttonsHtml += `
                <nav aria-label="Paginación ${tabKey}">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                            <button type="button" class="page-link bg-dark text-white border-secondary" data-page="${currentPage - 1}">Anterior</button>
                        </li>
            `;

            for (let page = 1; page <= totalPages; page++) {
                const isActive = page === currentPage;
                buttonsHtml += `
                    <li class="page-item ${isActive ? 'active' : ''}">
                        <button type="button"
                            class="page-link ${isActive ? 'bg-warning text-dark border-warning fw-bold' : 'bg-dark text-white border-secondary'}"
                            data-page="${page}">${page}</button>
                    </li>
                `;
            }

            buttonsHtml += `
                        <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                            <button type="button" class="page-link bg-dark text-white border-secondary" data-page="${currentPage + 1}">Siguiente</button>
                        </li>
                    </ul>
                </nav>
            `;
        }

        container.innerHTML = `
            <div class="small text-white-50">Mostrando ${from}–${to} de ${totalItems} registros</div>
            ${buttonsHtml}
        `;

        container.querySelectorAll('button[data-page]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetPage = parseInt(btn.dataset.page, 10);
                if (!Number.isNaN(targetPage) && targetPage >= 1 && targetPage <= totalPages) {
                    tablePages[tabKey] = targetPage;
                    applyFiltersAndPagination(tabKey);
                }
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            tablePages[activeTab] = 1;
            applyFiltersAndPagination(activeTab);
        });
    }

    // Inicializar paginación en todas las tablas al cargar
    Object.keys(tablePages).forEach((tabKey) => applyFiltersAndPagination(tabKey));

    // =========================================================================
    // 3. FILTRO POR TARJETA DE MES EN COMISIONES
    // =========================================================================
    const periodCards = document.querySelectorAll('[data-admin-period-card]');
    const clearPeriodBtn = document.getElementById('adminClearPeriodFilter');

    function updatePeriodSelection(period) {
        selectedPeriod = period;

        periodCards.forEach((card) => {
            const isSelected = period && card.dataset.adminPeriodCard === period;
            card.classList.toggle('border-warning', isSelected);
            card.classList.toggle('border-secondary', !isSelected);
        });

        if (clearPeriodBtn) {
            clearPeriodBtn.classList.toggle('d-none', !period);
        }

        tablePages.liquidaciones = 1;
        applyFiltersAndPagination('liquidaciones');
    }

    periodCards.forEach((card) => {
        const togglePeriod = () => {
            const clickedPeriod = card.dataset.adminPeriodCard;
            updatePeriodSelection(selectedPeriod === clickedPeriod ? null : clickedPeriod);
        };

        card.addEventListener('click', togglePeriod);
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                togglePeriod();
            }
        });
    });

    if (clearPeriodBtn) {
        clearPeriodBtn.addEventListener('click', () => updatePeriodSelection(null));
    }

    // =========================================================================
    // 4. MODAL DETALLE DE INCIDENCIA (AJAX)
    // =========================================================================
    const detailModalEl = document.getElementById('incidentDetailModal');
    const detailModalContent = document.getElementById('incidentDetailModalContent');
    const detailModal = detailModalEl && window.bootstrap ? new bootstrap.Modal(detailModalEl) : null;

    document.addEventListener('click', async (e) => {
        const detailBtn = e.target.closest('[data-detail-url]');
        if (!detailBtn || !detailModal || !detailModalContent) return;

        const url = detailBtn.dataset.detailUrl;
        detailModalContent.innerHTML = '<div class="modal-body text-center py-5 text-white-50">Cargando detalles de la incidencia...</div>';
        detailModal.show();

        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
            });

            if (!response.ok) {
                throw new Error('Error al cargar el detalle');
            }

            detailModalContent.innerHTML = await response.text();
        } catch (error) {
            detailModalContent.innerHTML = '<div class="modal-body text-center py-4 text-danger">No se pudieron cargar los detalles de la incidencia.</div>';
        }
    });

    // =========================================================================
    // 5. SELECTOR DINÁMICO DE COMUNIDADES EN NUEVA INCIDENCIA (ADMIN)
    // =========================================================================
    const clientSelect = document.getElementById('client_id');
    const communityWrapper = document.getElementById('adminCommunityWrapper');
    const communitySelect = document.getElementById('admin_community_id');

    function syncClientCommunities() {
        if (!clientSelect || !communityWrapper || !communitySelect) return;

        const selectedOption = clientSelect.options[clientSelect.selectedIndex];
        const role = selectedOption?.dataset.role || '';
        const isPropertyManager = role === 'gestora';

        communityWrapper.classList.toggle('d-none', !isPropertyManager);
        communitySelect.disabled = !isPropertyManager;
        communitySelect.required = isPropertyManager;

        const previousValue = communitySelect.dataset.selectedValue || communitySelect.value;
        communitySelect.innerHTML = '<option value="">-- Selecciona una comunidad --</option>';

        if (isPropertyManager && selectedOption?.dataset.communities) {
            try {
                const communities = JSON.parse(selectedOption.dataset.communities);
                communities.forEach((community) => {
                    const opt = document.createElement('option');
                    opt.value = String(community.id);
                    opt.textContent = community.name;
                    if (String(community.id) === String(previousValue)) {
                        opt.selected = true;
                    }
                    communitySelect.appendChild(opt);
                });
            } catch (_) {
                // Ignorar JSON malformado si ocurriera
            }
        }

        communitySelect.dataset.selectedValue = '';
    }

    if (clientSelect) {
        clientSelect.addEventListener('change', syncClientCommunities);
        syncClientCommunities();
    }

    // =========================================================================
    // 6. MODALES CRUD (CREAR / EDITAR)
    // =========================================================================
    function getModalInstance(id) {
        const el = document.getElementById(id);
        return el && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(el) : null;
    }

    function configureCrudModal({ formId, methodInputId, actionInputId, titleId, titleText, actionUrl, method }) {
        const form = document.getElementById(formId);
        const methodInput = document.getElementById(methodInputId);
        const actionInput = document.getElementById(actionInputId);
        const titleEl = document.getElementById(titleId);

        if (form) {
            form.action = actionUrl;
            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        }
        if (methodInput) methodInput.value = method;
        if (actionInput) actionInput.value = actionUrl;
        if (titleEl) titleEl.innerHTML = titleText;
    }

    // --- 6.1 Empresa Gestora ---
    document.querySelector('[data-open-create-company]')?.addEventListener('click', () => {
        configureCrudModal({
            formId: 'companyForm',
            methodInputId: 'companyFormMethod',
            actionInputId: 'companyFormAction',
            titleId: 'companyModalTitle',
            titleText: 'Nueva <span class="text-yellow">Empresa gestora</span>',
            actionUrl: routes.companiesStore,
            method: 'POST',
        });

        document.getElementById('company_name').value = '';
        document.getElementById('company_tax_id').value = '';
        document.getElementById('company_contact_email').value = '';
        document.getElementById('company_contact_phone').value = '';
        document.getElementById('company_commission_rate').value = '10.00';
        document.getElementById('company_password').value = '';
        document.getElementById('company_password').required = true;
        document.getElementById('company_password_confirmation').value = '';
        document.getElementById('company_password_confirmation').required = true;
        document.getElementById('companyPasswordLabel').textContent = 'Contraseña';

        getModalInstance('companyModal')?.show();
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-company]');
        if (!btn) return;

        configureCrudModal({
            formId: 'companyForm',
            methodInputId: 'companyFormMethod',
            actionInputId: 'companyFormAction',
            titleId: 'companyModalTitle',
            titleText: 'Editar <span class="text-yellow">Empresa gestora</span>',
            actionUrl: btn.dataset.action,
            method: 'PUT',
        });

        document.getElementById('company_name').value = btn.dataset.name || '';
        document.getElementById('company_tax_id').value = btn.dataset.taxId || '';
        document.getElementById('company_contact_email').value = btn.dataset.contactEmail || '';
        document.getElementById('company_contact_phone').value = btn.dataset.contactPhone || '';
        document.getElementById('company_commission_rate').value = btn.dataset.commissionRate || '0';
        document.getElementById('company_password').value = '';
        document.getElementById('company_password').required = false;
        document.getElementById('company_password_confirmation').value = '';
        document.getElementById('company_password_confirmation').required = false;
        document.getElementById('companyPasswordLabel').textContent = 'Nueva contraseña (opcional)';

        getModalInstance('companyModal')?.show();
    });

    // --- 6.2 Comunidad ---
    document.querySelector('[data-open-create-community]')?.addEventListener('click', () => {
        configureCrudModal({
            formId: 'communityForm',
            methodInputId: 'communityFormMethod',
            actionInputId: 'communityFormAction',
            titleId: 'communityModalTitle',
            titleText: 'Nueva <span class="text-yellow">Comunidad</span>',
            actionUrl: routes.communitiesStore,
            method: 'POST',
        });

        document.getElementById('community_name').value = '';
        document.getElementById('community_address').value = '';
        document.getElementById('community_management_company_id').value = '';
        document.getElementById('community_zone_id').value = '';

        getModalInstance('communityModal')?.show();
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-community]');
        if (!btn) return;

        configureCrudModal({
            formId: 'communityForm',
            methodInputId: 'communityFormMethod',
            actionInputId: 'communityFormAction',
            titleId: 'communityModalTitle',
            titleText: 'Editar <span class="text-yellow">Comunidad</span>',
            actionUrl: btn.dataset.action,
            method: 'PUT',
        });

        document.getElementById('community_name').value = btn.dataset.name || '';
        document.getElementById('community_address').value = btn.dataset.address || '';
        document.getElementById('community_management_company_id').value = btn.dataset.managementCompanyId || '';
        document.getElementById('community_zone_id').value = btn.dataset.zoneId || '';

        getModalInstance('communityModal')?.show();
    });

    // --- 6.3 Zona ---
    document.querySelector('[data-open-create-zone]')?.addEventListener('click', () => {
        configureCrudModal({
            formId: 'zoneForm',
            methodInputId: 'zoneFormMethod',
            actionInputId: 'zoneFormAction',
            titleId: 'zoneModalTitle',
            titleText: 'Nueva <span class="text-yellow">Zona</span>',
            actionUrl: routes.zonesStore,
            method: 'POST',
        });

        document.getElementById('zone_name').value = '';

        getModalInstance('zoneModal')?.show();
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-zone]');
        if (!btn) return;

        configureCrudModal({
            formId: 'zoneForm',
            methodInputId: 'zoneFormMethod',
            actionInputId: 'zoneFormAction',
            titleId: 'zoneModalTitle',
            titleText: 'Editar <span class="text-yellow">Zona</span>',
            actionUrl: btn.dataset.action,
            method: 'PUT',
        });

        document.getElementById('zone_name').value = btn.dataset.name || '';

        getModalInstance('zoneModal')?.show();
    });

    // --- 6.4 Técnico ---
    document.querySelector('[data-open-create-technician]')?.addEventListener('click', () => {
        configureCrudModal({
            formId: 'technicianForm',
            methodInputId: 'technicianFormMethod',
            actionInputId: 'technicianFormAction',
            titleId: 'technicianModalTitle',
            titleText: 'Nuevo <span class="text-yellow">Técnico</span>',
            actionUrl: routes.techniciansStore,
            method: 'POST',
        });

        document.getElementById('tech_full_name').value = '';
        document.getElementById('tech_email').value = '';
        document.getElementById('tech_phone').value = '';
        document.getElementById('tech_speciality_id').value = '';
        document.getElementById('tech_password').value = '';
        document.getElementById('tech_password').required = true;
        document.getElementById('tech_password_confirmation').value = '';
        document.getElementById('tech_password_confirmation').required = true;
        document.getElementById('techPasswordLabel').textContent = 'Contraseña';
        document.getElementById('tech_is_available').checked = true;

        getModalInstance('technicianModal')?.show();
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-technician]');
        if (!btn) return;

        configureCrudModal({
            formId: 'technicianForm',
            methodInputId: 'technicianFormMethod',
            actionInputId: 'technicianFormAction',
            titleId: 'technicianModalTitle',
            titleText: 'Editar <span class="text-yellow">Técnico</span>',
            actionUrl: btn.dataset.action,
            method: 'PUT',
        });

        document.getElementById('tech_full_name').value = btn.dataset.fullName || '';
        document.getElementById('tech_email').value = btn.dataset.email || '';
        document.getElementById('tech_phone').value = btn.dataset.phone || '';
        document.getElementById('tech_speciality_id').value = btn.dataset.specialityId || '';
        document.getElementById('tech_password').value = '';
        document.getElementById('tech_password').required = false;
        document.getElementById('tech_password_confirmation').value = '';
        document.getElementById('tech_password_confirmation').required = false;
        document.getElementById('techPasswordLabel').textContent = 'Nueva contraseña (opcional)';
        document.getElementById('tech_is_available').checked = btn.dataset.isAvailable === '1';

        getModalInstance('technicianModal')?.show();
    });

    // --- 6.5 Especialidad ---
    document.querySelector('[data-open-create-speciality]')?.addEventListener('click', () => {
        configureCrudModal({
            formId: 'specialityForm',
            methodInputId: 'specialityFormMethod',
            actionInputId: 'specialityFormAction',
            titleId: 'specialityModalTitle',
            titleText: 'Nueva <span class="text-yellow">Especialidad</span>',
            actionUrl: routes.specialitiesStore,
            method: 'POST',
        });

        document.getElementById('spec_name').value = '';
        document.getElementById('spec_base_price').value = '';
        document.getElementById('spec_base_salary').value = '';
        document.getElementById('spec_description').value = '';
        document.getElementById('spec_responsibilities').value = '';

        getModalInstance('specialityModal')?.show();
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-speciality]');
        if (!btn) return;

        configureCrudModal({
            formId: 'specialityForm',
            methodInputId: 'specialityFormMethod',
            actionInputId: 'specialityFormAction',
            titleId: 'specialityModalTitle',
            titleText: 'Editar <span class="text-yellow">Especialidad</span>',
            actionUrl: btn.dataset.action,
            method: 'PUT',
        });

        document.getElementById('spec_name').value = btn.dataset.name || '';
        document.getElementById('spec_base_price').value = btn.dataset.basePrice || '';
        document.getElementById('spec_base_salary').value = btn.dataset.baseSalary || '';
        document.getElementById('spec_description').value = btn.dataset.description || '';
        document.getElementById('spec_responsibilities').value = btn.dataset.responsibilities || '';

        getModalInstance('specialityModal')?.show();
    });

    // --- 6.6 Administrador ---
    document.querySelector('[data-open-create-admin]')?.addEventListener('click', () => {
        configureCrudModal({
            formId: 'adminUserForm',
            methodInputId: 'adminUserFormMethod',
            actionInputId: 'adminUserFormAction',
            titleId: 'adminUserModalTitle',
            titleText: 'Nuevo <span class="text-yellow">Administrador</span>',
            actionUrl: routes.usersStore,
            method: 'POST',
        });

        document.getElementById('admin_user_name').value = '';
        document.getElementById('admin_user_email').value = '';
        document.getElementById('admin_user_phone').value = '';
        document.getElementById('admin_user_password').value = '';
        document.getElementById('admin_user_password').required = true;
        document.getElementById('admin_user_password_confirmation').value = '';
        document.getElementById('admin_user_password_confirmation').required = true;
        document.getElementById('adminUserPasswordLabel').textContent = 'Contraseña';

        getModalInstance('adminUserModal')?.show();
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-edit-admin]');
        if (!btn) return;

        configureCrudModal({
            formId: 'adminUserForm',
            methodInputId: 'adminUserFormMethod',
            actionInputId: 'adminUserFormAction',
            titleId: 'adminUserModalTitle',
            titleText: 'Editar <span class="text-yellow">Administrador</span>',
            actionUrl: btn.dataset.action,
            method: 'PUT',
        });

        document.getElementById('admin_user_name').value = btn.dataset.name || '';
        document.getElementById('admin_user_email').value = btn.dataset.email || '';
        document.getElementById('admin_user_phone').value = btn.dataset.phone || '';
        document.getElementById('admin_user_password').value = '';
        document.getElementById('admin_user_password').required = false;
        document.getElementById('admin_user_password_confirmation').value = '';
        document.getElementById('admin_user_password_confirmation').required = false;
        document.getElementById('adminUserPasswordLabel').textContent = 'Nueva contraseña (opcional)';

        getModalInstance('adminUserModal')?.show();
    });

    // =========================================================================
    // 7. REAPERTURA AUTOMÁTICA DE MODAL TRAS ERROR DE VALIDACIÓN
    // =========================================================================
    document.querySelectorAll('.modal[data-reopen="1"]').forEach((modalEl) => {
        if (window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });
});