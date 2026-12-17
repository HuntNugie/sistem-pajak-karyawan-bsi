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

    const statuses = [...form.querySelectorAll('[data-ptkp]')].map((item) => item.dataset);
    const render = () => {
        const ptkp = statuses.find(({ marital, dependents }) =>
            marital === form.elements.status_perkawinan.value && dependents === form.elements.jumlah_tanggungan.value);
        ptkpOutput.textContent = ptkp
            ? `${ptkp.ptkp} · TER ${ptkp.category} · ${ptkp.nominal === '' ? 'Belum tersedia di master PTKP' : rupiah.format(ptkp.nominal)}`
            : 'Pilih status perkawinan dan jumlah tanggungan.';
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

function initializeIncomeEmployeeSearch(form, employee) {
    const search = form.querySelector('[data-income-search]');
    const results = form.querySelector('[data-income-search-results]');
    const status = form.querySelector('[data-income-search-status]');
    const choices = [...form.querySelectorAll('[data-income-option]')];
    const choicesById = new Map(choices.map((choice) => [choice.dataset.incomeOption, choice]));
    if (!search || !results || !status) return choicesById;

    const renderResults = () => {
        const query = search.value.trim().toLocaleLowerCase('id-ID');
        const terms = query ? query.split(/\s+/) : [];
        let matches = 0;
        for (const choice of choices) {
            const label = choice.textContent.toLocaleLowerCase('id-ID');
            const matchesQuery = terms.length > 0 && terms.every((term) => label.includes(term));
            choice.parentElement.hidden = !matchesQuery;
            if (matchesQuery) matches++;
        }
        results.hidden = matches === 0;
        status.textContent = !query ? '' : (matches ? `${matches} karyawan ditemukan.` : 'Karyawan tidak ditemukan.');
    };

    search.addEventListener('input', () => {
        if (employee.value) {
            employee.value = '';
            employee.dispatchEvent(new Event('change'));
        }
        renderResults();
    });

    for (const choice of choices) {
        choice.addEventListener('click', () => {
            employee.value = choice.dataset.incomeOption;
            search.value = choice.textContent.trim();
            status.textContent = 'Karyawan dipilih.';
            results.hidden = true;
            employee.dispatchEvent(new Event('change'));
            search.focus();
        });
    }

    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            if (!results.hidden) choices.find((choice) => !choice.parentElement.hidden)?.focus();
        } else if (event.key === 'ArrowDown' && !results.hidden) {
            event.preventDefault();
            choices.find((choice) => !choice.parentElement.hidden)?.focus();
        }
    });

    const chosen = choicesById.get(employee.value);
    if (chosen) {
        search.value = chosen.textContent.trim();
        status.textContent = 'Karyawan dipilih.';
    } else {
        renderResults();
    }

    return choicesById;
}

function nominalValue(input) {
    return input.value.replaceAll(',', '').replace(/\.$/, '');
}

function formatNominalInput(input, inputType) {
    const displayed = input.value;
    const raw = displayed.replaceAll(',', '');
    const validPaste = /^(?:\d+|\d{1,3}(?:,\d{3})+)?(?:\.\d{0,2})?$/.test(displayed);
    if (!/^\d*(?:\.\d{0,2})?$/.test(raw) || (inputType === 'insertFromPaste' && !validPaste)) {
        input.setCustomValidity('Isi nominal dengan angka dan maksimal dua angka desimal. Contoh 1,200,000.50.');
        return;
    }
    if (Number(raw) > Number(input.dataset.nominalMax)) {
        input.setCustomValidity('Nominal melebihi batas yang dapat disimpan.');
        return;
    }
    input.setCustomValidity('');

    const [whole, fraction] = raw.split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const formatted = fraction === undefined ? grouped : `${grouped || '0'}.${fraction}`;
    if (formatted === displayed) return;

    let remaining = displayed.slice(0, input.selectionStart).replaceAll(',', '').length;
    if (fraction !== undefined && !whole) remaining++;
    input.value = formatted;

    if (document.activeElement === input) {
        let position = 0;
        while (remaining > 0 && position < formatted.length) {
            if (formatted[position++] !== ',') remaining--;
        }
        if (inputType === 'deleteContentForward' && formatted[position] === ',') position++;
        input.setSelectionRange(position, position);
    }
}

function initializeNominalInputs(form) {
    const inputs = [...form.querySelectorAll('[data-nominal-max]')];
    for (const input of inputs) {
        formatNominalInput(input);
        input.addEventListener('input', (event) => formatNominalInput(input, event.inputType));
    }
    form.addEventListener('formdata', (event) => {
        for (const input of inputs) {
            event.formData.set(input.name, nominalValue(input));
        }
    });

    return inputs;
}

document.querySelectorAll('[data-jabatan-form]').forEach(initializeNominalInputs);

document.querySelectorAll('[data-income-form]').forEach((form) => {
    const employee = form.elements.id_karyawan;
    const employeeOutput = form.querySelector('[data-income-employee]');
    const status = form.querySelector('[data-preview-status]');
    const warnings = form.querySelector('[data-preview-warnings]');
    const submit = form.querySelector('[data-preview-submit]');
    const fields = ['id_karyawan', 'masa_pajak', 'tahun_pajak', 'gaji_pokok', 'tunjangan', 'iuran_pensiun'];
    const outputs = new Map([...form.querySelectorAll('[data-preview-value]')].map((output) => [output.dataset.previewValue, output]));
    if (!employee || !employeeOutput || !status || !warnings || !submit || !form.dataset.previewUrl) return;
    const employeeChoices = initializeIncomeEmployeeSearch(form, employee);
    const amounts = initializeNominalInputs(form);

    let timer;
    let activeRequest;
    let ready = false;
    let selectedEmployee = employee.value;
    const showAmount = (key, value) => {
        const output = outputs.get(key);
        if (output) output.textContent = value === null || value === '' ? '—' : rupiah.format(value);
    };

    const renderEmployee = (useDefault) => {
        const choice = employeeChoices.get(employee.value) ?? employee.selectedOptions?.[0];
        const { job, allowance, defaultSalary, ptkp, category } = choice?.dataset ?? {};
        const salaryLabel = defaultSalary ? ` · Gaji pokok default ${rupiah.format(defaultSalary)}` : '';
        employeeOutput.textContent = job
            ? `${choice.textContent.trim()} · ${job} · PTKP ${ptkp} · TER ${category}${salaryLabel} · Tunjangan default ${rupiah.format(allowance)}`
            : 'Pilih karyawan untuk melihat jabatan, PTKP, dan tunjangan default.';
        if (useDefault && allowance !== undefined) {
            form.elements.tunjangan.value = allowance;
            formatNominalInput(form.elements.tunjangan);
            if (!form.dataset.incomeId) {
                form.elements.gaji_pokok.value = defaultSalary ?? '';
                formatNominalInput(form.elements.gaji_pokok);
            }
        }
    };

    const updatePreview = () => {
        clearTimeout(timer);
        activeRequest?.abort();
        ready = false;
        submit.disabled = true;
        warnings.replaceChildren();
        showAmount('tax', null);
        showAmount('net', null);

        const salary = form.elements.gaji_pokok;
        const allowance = form.elements.tunjangan;
        const pension = form.elements.iuran_pensiun;
        const salaryValue = nominalValue(salary);
        const allowanceValue = nominalValue(allowance);
        showAmount('salary', salary.validity.valid ? salaryValue : null);
        showAmount('allowance', allowance.validity.valid ? (allowanceValue || '0') : null);
        showAmount('pension', pension.validity.valid ? (nominalValue(pension) || '0') : null);
        showAmount('gross', salary.validity.valid && allowance.validity.valid
            ? Number(salaryValue) + Number(allowanceValue) : null);

        if (!employee.value || fields.some((field) => !form.elements[field].validity.valid)) {
            status.textContent = amounts.find((input) => input.validity.customError)?.validationMessage
                ?? 'Lengkapi dan periksa data penghasilan untuk melihat pratinjau.';
            return;
        }

        status.textContent = 'Menghitung pratinjau…';
        const payload = new URLSearchParams(fields.map((field) => {
            const input = form.elements[field];
            return [field, input.hasAttribute('data-nominal-max') ? nominalValue(input) : input.value];
        }));
        if (form.dataset.incomeId) payload.set('id_penghasilan', form.dataset.incomeId);
        timer = setTimeout(async () => {
            const request = new AbortController();
            activeRequest = request;

            try {
                const response = await fetch(form.dataset.previewUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
                    body: payload,
                    signal: request.signal,
                });
                if (request.signal.aborted) return;
                if (response.status === 419 || response.status === 401) {
                    status.textContent = 'Sesi berakhir. Muat ulang halaman untuk melanjutkan.';
                    return;
                }
                if (!response.ok && response.status !== 422) {
                    status.textContent = 'Pratinjau belum tersedia. Ubah data atau muat ulang halaman untuk mencoba lagi.';
                    return;
                }

                const result = await response.json();
                if (request.signal.aborted) return;
                if (response.status === 422) {
                    status.textContent = Object.values(result.errors ?? {}).flat().join(' ') || result.message || 'Periksa kembali data penghasilan.';
                    return;
                }

                showAmount('gross', result.penghasilan_bruto);
                showAmount('tax', result.pph_terutang);
                showAmount('net', result.penghasilan_bersih);
                const method = result.metode_perhitungan === 'TER' ? 'TER bulanan' : 'Pasal 17 · Masa terakhir';
                status.textContent = `${method} · PTKP ${result.status_ptkp} · Kategori ${result.kategori_ter}`;
                for (const message of result.warnings) {
                    const item = document.createElement('li');
                    item.textContent = message;
                    warnings.append(item);
                }
                ready = true;
                submit.disabled = false;
            } catch (error) {
                if (!request.signal.aborted) status.textContent = 'Pratinjau gagal dimuat. Periksa koneksi dan coba lagi.';
            }
        }, 400);
    };

    employee.addEventListener('change', () => {
        renderEmployee(selectedEmployee !== employee.value);
        if (employee.value) selectedEmployee = employee.value;
        updatePreview();
    });
    form.addEventListener('input', (event) => {
        if (fields.includes(event.target.name) && event.target !== employee) updatePreview();
    });
    form.elements.masa_pajak.addEventListener('change', updatePreview);
    form.addEventListener('submit', (event) => {
        if (!ready) event.preventDefault();
    });
    renderEmployee(false);
    updatePreview();
});

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
