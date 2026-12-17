function initializeSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const toggle = document.querySelector('[data-sidebar-open]');
    const backdrop = document.querySelector('[data-backdrop]');
    const content = document.querySelector('[data-sidebar-content]');
    if (!sidebar || !toggle || !backdrop || !content) return;

    const desktop = window.matchMedia('(min-width: 64rem)');
    const closeButton = sidebar.querySelector('[data-sidebar-close]');
    let open = false;

    function setOpen(requested) {
        open = requested && !desktop.matches;
        sidebar.classList.toggle('-translate-x-full', !open);
        sidebar.classList.toggle('invisible', !open);
        backdrop.classList.toggle('hidden', !open);
        sidebar.inert = !desktop.matches && !open;
        content.inert = open;
        document.body.classList.toggle('overflow-hidden', open);
        toggle.setAttribute('aria-expanded', String(open));

        if (open) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            closeButton?.focus();
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
        }
    }

    function closeSidebar() {
        setOpen(false);
        toggle.focus();
    }

    toggle.addEventListener('click', () => setOpen(true));
    closeButton?.addEventListener('click', closeSidebar);
    backdrop.addEventListener('click', closeSidebar);
    desktop.addEventListener('change', () => {
        const previousFocus = document.activeElement;
        setOpen(false);

        if (desktop.matches && (previousFocus === closeButton || previousFocus === toggle)) {
            sidebar.querySelector('a')?.focus();
        } else if (!desktop.matches && sidebar.contains(previousFocus)) {
            toggle.focus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!open) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeSidebar();
        }

        if (event.key === 'Tab') {
            const focusable = sidebar.querySelectorAll('a[href], button:not([disabled])');
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (!first || !last) return;

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    setOpen(false);
}

function initializeFeedback() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => button.parentElement?.remove());
    });

    document.querySelectorAll('[data-password]').forEach((button) => {
        const input = document.getElementById(button.dataset.password);
        if (!(input instanceof HTMLInputElement)) return;

        button.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.textContent = visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
        });
    });
}

function initializeFormSubmission() {
    const modal = document.getElementById('confirmation');
    const question = modal?.querySelector('[data-question]');
    const cancel = modal?.querySelector('[data-cancel]');
    const accept = modal?.querySelector('[data-accept]');
    let pending;

    cancel?.addEventListener('click', () => modal.close());
    modal?.addEventListener('close', () => {
        if (!modal.open) pending = undefined;
    });
    accept?.addEventListener('click', () => {
        if (!pending) return;

        const { form, submitter } = pending;
        pending = undefined;
        modal.close();

        form.dataset.confirmed = 'true';
        try {
            form.requestSubmit(submitter ?? undefined);
        } finally {
            delete form.dataset.confirmed;
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;

        if (form.dataset.submitted) {
            event.preventDefault();
            return;
        }

        if (form.dataset.confirm && !form.dataset.confirmed) {
            if (modal instanceof HTMLDialogElement && question && cancel && accept) {
                event.preventDefault();
                if (modal.open) return;

                pending = { form, submitter: event.submitter };
                question.textContent = form.dataset.confirm;
                modal.showModal();
                return;
            }

            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
                return;
            }
        }

        if (form.method === 'post') {
            form.dataset.submitted = 'true';
            const button = event.submitter ?? form.querySelector('button[type="submit"]');
            if (button instanceof HTMLButtonElement && !button.name) {
                button.disabled = true;
                button.textContent = button.dataset.loading ?? 'Memproses…';
            }
            form.setAttribute('aria-busy', 'true');
        }
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });
}

initializeSidebar();
initializeFeedback();
initializeFormSubmission();

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 });

document.querySelectorAll('[data-tax-master]').forEach((form) => {
    const status = form.elements.status_ptkp;
    const categoryOutput = form.querySelector('[data-master-category]');
    if (!status || !categoryOutput || !form.elements.nilai_ptkp) return;

    const render = (fillNominal) => {
        const { nominal, category } = status.selectedOptions[0]?.dataset ?? {};
        categoryOutput.textContent = category ? `Kategori TER ${category}` : '';
        if (fillNominal && nominal) form.elements.nilai_ptkp.value = nominal;
    };
    status.addEventListener('change', () => render(true));
    render(false);
});

document.querySelectorAll('[data-employee-form]').forEach((form) => {
    const ptkpOutput = form.querySelector('[data-ptkp-preview]');
    const allowanceOutput = form.querySelector('[data-job-allowance]');
    const stoppedFields = form.querySelector('[data-stopped-fields]');
    const fields = ['status_perkawinan', 'jumlah_tanggungan', 'id_jabatan', 'status_kerja', 'bulan_berhenti', 'tahun_berhenti'];
    if (!ptkpOutput || !allowanceOutput || !stoppedFields || fields.some((name) => !form.elements[name])) return;

    const lookup = new Map([...form.querySelectorAll('[data-ptkp]')].map((item) => [item.dataset.ptkp, item.dataset]));
    const render = () => {
        const code = `${form.elements.status_perkawinan.value}/${form.elements.jumlah_tanggungan.value}`;
        const ptkp = lookup.get(code);
        ptkpOutput.textContent = ptkp?.category
            ? `${code} · TER ${ptkp.category} · ${rupiah.format(ptkp.nominal)}`
            : `${code} · Belum tersedia di master PTKP`;
        const allowance = form.elements.id_jabatan.selectedOptions[0]?.dataset.allowance;
        allowanceOutput.textContent = allowance === undefined
            ? 'Pilih jabatan untuk melihat tunjangan.'
            : `Tunjangan default ${rupiah.format(allowance)}`;
        const stopped = form.elements.status_kerja.value === 'berhenti';
        stoppedFields.classList.toggle('hidden', !stopped);
        for (const name of ['bulan_berhenti', 'tahun_berhenti']) {
            form.elements[name].disabled = !stopped;
            form.elements[name].required = stopped;
        }
    };
    form.addEventListener('change', render);
    render();
});

document.querySelectorAll('[data-income-form]').forEach((form) => {
    const employee = form.elements.id_karyawan;
    const grossOutput = form.querySelector('[data-gross]');
    const employeeOutput = form.querySelector('[data-income-employee]');
    if (!employee || !grossOutput || !employeeOutput || !form.elements.gaji_pokok || !form.elements.tunjangan) return;

    const renderGross = () => {
        const salary = form.elements.gaji_pokok.valueAsNumber || 0;
        const allowance = form.elements.tunjangan.valueAsNumber || 0;
        grossOutput.textContent = rupiah.format(salary + allowance);
    };
    const renderEmployee = (useDefault) => {
        const { job, allowance, ptkp, category } = employee.selectedOptions[0]?.dataset ?? {};
        employeeOutput.textContent = job
            ? `${employee.selectedOptions[0].textContent} · ${job} · PTKP ${ptkp} · TER ${category} · Tunjangan default ${rupiah.format(allowance)}`
            : 'Pilih karyawan untuk melihat jabatan, PTKP, dan tunjangan default.';
        if (useDefault && allowance !== undefined) form.elements.tunjangan.value = allowance;
        renderGross();
    };
    employee.addEventListener('change', () => renderEmployee(true));
    form.addEventListener('input', renderGross);
    renderEmployee(false);
});

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
