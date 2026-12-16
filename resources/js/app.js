const sidebar = document.querySelector('[data-sidebar]');
const sidebarToggle = document.querySelector('[data-sidebar-open]');
const backdrop = document.querySelector('[data-backdrop]');
const largeScreen = window.matchMedia('(min-width: 1024px)');

function showSidebar(open) {
    if (!sidebar || !sidebarToggle || !backdrop) return;
    sidebar.classList.toggle('-translate-x-[110%]', !open);
    backdrop.classList.toggle('hidden', !open);
    sidebarToggle.setAttribute('aria-expanded', String(open));
    sidebar.inert = !largeScreen.matches && !open;
    if (open) sidebar.querySelector('a')?.focus();
}

sidebarToggle?.addEventListener('click', () => showSidebar(true));
backdrop?.addEventListener('click', () => { showSidebar(false); sidebarToggle.focus(); });
largeScreen.addEventListener('change', () => showSidebar(false));
showSidebar(false);
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebarToggle?.getAttribute('aria-expanded') === 'true') {
        showSidebar(false);
        sidebarToggle.focus();
    }
});

document.querySelectorAll('[data-dismiss]').forEach((button) => {
    button.addEventListener('click', () => button.parentElement.remove());
});
document.querySelectorAll('[data-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.password);
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.textContent = visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
    });
});

const modal = document.getElementById('confirmation');
let pendingForm;
modal?.querySelector('[data-cancel]').addEventListener('click', () => modal.close());
modal?.querySelector('[data-accept]').addEventListener('click', () => {
    const form = pendingForm;
    modal.close();
    if (form) {
        form.dataset.confirmed = 'true';
        form.requestSubmit();
    }
});
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.submitted) {
        event.preventDefault();
        return;
    }
    if (form.dataset.confirm && !form.dataset.confirmed) {
        event.preventDefault();
        pendingForm = form;
        modal.querySelector('[data-question]').textContent = form.dataset.confirm;
        modal.showModal();
        modal.querySelector('[data-cancel]').focus();
        return;
    }
    if (form.method === 'post') {
        form.dataset.submitted = 'true';
        const button = event.submitter ?? form.querySelector('button[type="submit"]');
        if (button && !button.name) {
            button.disabled = true;
            button.textContent = button.dataset.loading ?? 'Memproses…';
        }
        form.setAttribute('aria-busy', 'true');
    }
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) window.location.reload();
});

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 });

document.querySelectorAll('[data-tax-master]').forEach((form) => {
    const status = form.elements.status_ptkp;
    const render = (fillNominal) => {
        const { nominal, category } = status.selectedOptions[0].dataset;
        form.querySelector('[data-master-category]').textContent = category ? `Kategori TER ${category}` : '';
        if (fillNominal && nominal) form.elements.nilai_ptkp.value = nominal;
    };
    status.addEventListener('change', () => render(true));
    render(false);
});

document.querySelectorAll('[data-employee-form]').forEach((form) => {
    const lookup = new Map([...form.querySelectorAll('[data-ptkp]')].map((item) => [item.dataset.ptkp, item.dataset]));
    const render = () => {
        const code = `${form.elements.status_perkawinan.value}/${form.elements.jumlah_tanggungan.value}`;
        const ptkp = lookup.get(code);
        form.querySelector('[data-ptkp-preview]').textContent = ptkp?.category
            ? `${code} · TER ${ptkp.category} · ${rupiah.format(ptkp.nominal)}`
            : `${code} · Belum tersedia di master PTKP`;
        const allowance = form.elements.id_jabatan.selectedOptions[0]?.dataset.allowance;
        form.querySelector('[data-job-allowance]').textContent = allowance === undefined
            ? 'Pilih jabatan untuk melihat tunjangan.'
            : `Tunjangan default ${rupiah.format(allowance)}`;
        const stopped = form.elements.status_kerja.value === 'berhenti';
        form.querySelector('[data-stopped-fields]').classList.toggle('hidden', !stopped);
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
    const renderGross = () => {
        const salary = form.elements.gaji_pokok.valueAsNumber || 0;
        const allowance = form.elements.tunjangan.valueAsNumber || 0;
        form.querySelector('[data-gross]').textContent = rupiah.format(salary + allowance);
    };
    const renderEmployee = (useDefault) => {
        const { job, allowance, ptkp, category } = employee.selectedOptions[0]?.dataset ?? {};
        form.querySelector('[data-income-employee]').textContent = job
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
