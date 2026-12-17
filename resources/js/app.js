import './bootstrap';

const tokenKey = 'labcare_token';
const userKey = 'labcare_user';

let laboratories = [];
let computers = [];

const getToken = () => localStorage.getItem(tokenKey);
const getUser = () => {
    try {
        return JSON.parse(localStorage.getItem(userKey));
    } catch {
        return null;
    }
};

const api = (method, url, data = null) => window.axios.request({
    method,
    url,
    data,
    headers: { Authorization: `Bearer ${getToken()}` },
});

const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

function showToast(message, type = 'success') {
    const toast = document.querySelector('#toast');
    toast.textContent = message;
    toast.className = `toast toast-${type}`;
    toast.hidden = false;
    window.setTimeout(() => {
        toast.hidden = true;
    }, 3500);
}

function setLoading(elementId, isLoading) {
    const element = document.querySelector(elementId);
    if (element) element.hidden = !isLoading;
}

function validationMessage(error) {
    const data = error.response?.data;
    if (data?.errors) {
        return Object.values(data.errors).flat().join(' ');
    }
    return data?.message || 'Permintaan tidak dapat diproses.';
}

function getRoleLabel(role) {
    return {
        admin: 'Admin',
        petugas_lab: 'Petugas Lab',
        dosen: 'Dosen',
        mahasiswa: 'Mahasiswa',
    }[role] || role;
}

function renderUser() {
    const user = getUser();
    const summary = document.querySelector('#user-summary');
    const logoutButton = document.querySelector('#logout-button');

    if (!user) {
        summary.hidden = true;
        logoutButton.hidden = true;
        return;
    }

    summary.innerHTML = `
        <strong>${escapeHtml(user.name)}</strong>
        <span>${escapeHtml(getRoleLabel(user.role))}</span>
    `;
    summary.hidden = false;
    logoutButton.hidden = false;
}

async function login(event) {
    event.preventDefault();
    const button = document.querySelector('#login-button');
    const errorElement = document.querySelector('#login-error');
    button.disabled = true;
    button.textContent = 'Memproses...';
    errorElement.hidden = true;

    try {
        const response = await window.axios.post('/api/login', {
            email: document.querySelector('#login-email').value,
            password: document.querySelector('#login-password').value,
        });
        const data = response.data.data;
        localStorage.setItem(tokenKey, data.token);
        localStorage.setItem(userKey, JSON.stringify(data.user));
        showLoginState();
        showToast('Login berhasil.');
        await loadAll();
    } catch (error) {
        errorElement.hidden = false;
        errorElement.textContent = validationMessage(error);
    } finally {
        button.disabled = false;
        button.textContent = 'Masuk';
    }
}

async function logout() {
    try {
        if (getToken()) await api('post', '/api/logout');
    } catch {
        // Local logout remains effective even if the server session is already unavailable.
    } finally {
        localStorage.removeItem(tokenKey);
        localStorage.removeItem(userKey);
        showLoginState();
        showToast('Anda sudah keluar.');
    }
}

function showLoginState() {
    const loggedIn = Boolean(getToken() && getUser());
    document.querySelector('#login-view').hidden = loggedIn;
    document.querySelector('#app-view').hidden = !loggedIn;
    renderUser();
}

async function loadDashboard() {
    const loading = document.querySelector('#dashboard-loading');
    const cards = document.querySelector('#dashboard-cards');
    const errorElement = document.querySelector('#dashboard-error');
    const damageSummary = document.querySelector('#damage-summary');

    loading.hidden = false;
    cards.hidden = true;
    damageSummary.hidden = true;
    errorElement.hidden = true;

    try {
        const response = await api('get', '/api/dashboard/statistik');
        const data = response.data;

        document.querySelector('#total-laboratorium').textContent = data.laboratorium.total;
        document.querySelector('#total-komputer').textContent = data.komputer.total;
        document.querySelector('#total-kerusakan').textContent = data.kerusakan.total;
        document.querySelector('#total-penggunaan').textContent = data.penggunaan.total;

        const damageList = document.querySelector('#damage-list');
        damageList.innerHTML = (data.kerusakan.per_status || []).map((item) => `
            <div class="damage-item">
                <span>${escapeHtml(item.status)}</span>
                <strong>${item.total}</strong>
            </div>
        `).join('') || '<p class="muted">Tidak ada komputer bermasalah.</p>';

        loading.hidden = true;
        cards.hidden = false;
        damageSummary.hidden = false;
    } catch (error) {
        loading.hidden = true;
        errorElement.hidden = false;
        errorElement.textContent = validationMessage(error);
        if (error.response?.status === 401) {
            localStorage.removeItem(tokenKey);
            localStorage.removeItem(userKey);
            showLoginState();
        }
    }
}

async function loadLaboratories() {
    setLoading('#laboratory-loading', true);
    try {
        const response = await api('get', '/api/laboratorium');
        laboratories = response.data;
        renderLaboratories();
    } catch (error) {
        laboratories = [];
        renderLaboratories();
        showToast(validationMessage(error), 'error');
    } finally {
        setLoading('#laboratory-loading', false);
    }
}

async function loadComputers() {
    setLoading('#computer-loading', true);
    try {
        const response = await api('get', '/api/komputer');
        computers = response.data;
        renderComputers();
    } catch (error) {
        computers = [];
        renderComputers();
        showToast(validationMessage(error), 'error');
    } finally {
        setLoading('#computer-loading', false);
    }
}

async function loadAll() {
    await Promise.all([loadDashboard(), loadLaboratories(), loadComputers()]);
    applyRoleControls();
}

function renderLaboratories() {
    const query = document.querySelector('#laboratory-search').value.trim().toLowerCase();
    const filtered = laboratories.filter((item) => {
        const haystack = `${item.nama_laboratorium || ''} ${item.nama_lab || ''} ${item.lokasi || ''}`.toLowerCase();
        return !query || haystack.includes(query);
    });

    const empty = document.querySelector('#laboratory-empty');
    const body = document.querySelector('#laboratory-table-body');
    empty.hidden = filtered.length !== 0;
    body.innerHTML = filtered.map((item) => {
        const canManage = getUser()?.role === 'admin';
        return `
            <tr>
                <td><strong>${escapeHtml(item.nama_laboratorium || item.nama_lab)}</strong></td>
                <td>${escapeHtml(item.lokasi || '-')}</td>
                <td>${escapeHtml(item.kapasitas ?? 0)} orang</td>
                <td class="actions-column">
                    ${canManage ? `
                        <button class="table-action" type="button" data-edit-laboratory="${item.id}">Edit</button>
                        <button class="table-action table-action-danger" type="button" data-delete-laboratory="${item.id}">Hapus</button>
                    ` : '<span class="muted">Lihat saja</span>'}
                </td>
            </tr>
        `;
    }).join('');
}

function renderComputers() {
    const query = document.querySelector('#computer-search').value.trim().toLowerCase();
    const condition = document.querySelector('#computer-condition-filter').value;
    const filtered = computers.filter((item) => {
        const laboratoryName = item.laboratorium?.nama_laboratorium || '';
        const haystack = `${item.kode_komputer || item.nomor_unit || ''} ${item.nama_komputer || ''} ${laboratoryName}`.toLowerCase();
        return (!query || haystack.includes(query)) && (!condition || item.kondisi === condition);
    });

    const empty = document.querySelector('#computer-empty');
    const body = document.querySelector('#computer-table-body');
    empty.hidden = filtered.length !== 0;
    body.innerHTML = filtered.map((item) => {
        const canManage = ['admin', 'petugas_lab'].includes(getUser()?.role);
        const laboratoryName = item.laboratorium?.nama_laboratorium || '-';
        return `
            <tr>
                <td><strong>${escapeHtml(item.kode_komputer || item.nomor_unit)}</strong></td>
                <td>${escapeHtml(item.nama_komputer || '-')}</td>
                <td>${escapeHtml(laboratoryName)}</td>
                <td><span class="status status-${escapeHtml(item.kondisi)}">${escapeHtml(item.kondisi)}</span></td>
                <td class="actions-column">
                    ${canManage ? `
                        <button class="table-action" type="button" data-edit-computer="${item.id}">Edit</button>
                        <button class="table-action table-action-danger" type="button" data-delete-computer="${item.id}">Hapus</button>
                    ` : '<span class="muted">Lihat saja</span>'}
                </td>
            </tr>
        `;
    }).join('');
}

function applyRoleControls() {
    const role = getUser()?.role;
    document.querySelector('#add-laboratory-button').hidden = role !== 'admin';
    document.querySelector('#add-computer-button').hidden = !['admin', 'petugas_lab'].includes(role);
}

function openLaboratoryDialog(item = null) {
    document.querySelector('#laboratory-id').value = item?.id || '';
    document.querySelector('#laboratory-dialog-title').textContent = item ? 'Edit laboratorium' : 'Tambah laboratorium';
    document.querySelector('#laboratory-name').value = item?.nama_laboratorium || item?.nama_lab || '';
    document.querySelector('#laboratory-location').value = item?.lokasi || '';
    document.querySelector('#laboratory-capacity').value = item?.kapasitas ?? 0;
    document.querySelector('#laboratory-form-error').hidden = true;
    document.querySelector('#laboratory-dialog').showModal();
}

async function submitLaboratory(event) {
    event.preventDefault();
    const id = document.querySelector('#laboratory-id').value;
    const errorElement = document.querySelector('#laboratory-form-error');
    const payload = {
        nama_laboratorium: document.querySelector('#laboratory-name').value,
        lokasi: document.querySelector('#laboratory-location').value || null,
        kapasitas: Number(document.querySelector('#laboratory-capacity').value),
    };
    errorElement.hidden = true;

    try {
        await api(id ? 'put' : 'post', id ? `/api/laboratorium/${id}` : '/api/laboratorium', payload);
        document.querySelector('#laboratory-dialog').close();
        showToast(id ? 'Laboratorium berhasil diperbarui.' : 'Laboratorium berhasil ditambahkan.');
        await Promise.all([loadLaboratories(), loadDashboard()]);
    } catch (error) {
        errorElement.hidden = false;
        errorElement.textContent = validationMessage(error);
    }
}

async function deleteLaboratory(id) {
    if (!window.confirm('Hapus laboratorium ini?')) return;
    try {
        await api('delete', `/api/laboratorium/${id}`);
        showToast('Laboratorium berhasil dihapus.');
        await Promise.all([loadLaboratories(), loadDashboard()]);
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
}

function openComputerDialog(item = null) {
    const select = document.querySelector('#computer-laboratory');
    select.innerHTML = laboratories.map((lab) => `
        <option value="${lab.id}">${escapeHtml(lab.nama_laboratorium || lab.nama_lab)}</option>
    `).join('');

    document.querySelector('#computer-id').value = item?.id || '';
    document.querySelector('#computer-dialog-title').textContent = item ? 'Edit komputer' : 'Tambah komputer';
    document.querySelector('#computer-code').value = item?.kode_komputer || item?.nomor_unit || '';
    document.querySelector('#computer-name').value = item?.nama_komputer || '';
    document.querySelector('#computer-laboratory').value =
        item?.laboratorium_id || item?.lab_id || laboratories[0]?.id || '';
    document.querySelector('#computer-condition').value = item?.kondisi || 'baik';
    document.querySelector('#computer-brand').value = item?.merk || '';
    document.querySelector('#computer-specification').value = item?.spesifikasi || '';
    document.querySelector('#computer-form-error').hidden = true;
    document.querySelector('#computer-dialog').showModal();
}

async function submitComputer(event) {
    event.preventDefault();
    const id = document.querySelector('#computer-id').value;
    const errorElement = document.querySelector('#computer-form-error');
    const payload = {
        laboratorium_id: Number(document.querySelector('#computer-laboratory').value),
        kode_komputer: document.querySelector('#computer-code').value,
        nama_komputer: document.querySelector('#computer-name').value || null,
        kondisi: document.querySelector('#computer-condition').value,
        merk: document.querySelector('#computer-brand').value || null,
        spesifikasi: document.querySelector('#computer-specification').value || null,
    };
    errorElement.hidden = true;

    try {
        await api(id ? 'put' : 'post', id ? `/api/komputer/${id}` : '/api/komputer', payload);
        document.querySelector('#computer-dialog').close();
        showToast(id ? 'Komputer berhasil diperbarui.' : 'Komputer berhasil ditambahkan.');
        await Promise.all([loadComputers(), loadDashboard()]);
    } catch (error) {
        errorElement.hidden = false;
        errorElement.textContent = validationMessage(error);
    }
}

async function deleteComputer(id) {
    if (!window.confirm('Hapus komputer ini?')) return;
    try {
        await api('delete', `/api/komputer/${id}`);
        showToast('Komputer berhasil dihapus.');
        await Promise.all([loadComputers(), loadDashboard()]);
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
}

function activateTab(tabName) {
    document.querySelectorAll('.tab').forEach((tab) => {
        tab.classList.toggle('is-active', tab.dataset.tab === tabName);
    });
    document.querySelectorAll('.tab-panel').forEach((panel) => {
        panel.hidden = true;
    });
    document.querySelector(`#${tabName === 'dashboard' ? 'dashboard' : tabName}-panel`).hidden = false;
}

function bindEvents() {
    document.querySelector('#login-form').addEventListener('submit', login);
    document.querySelector('#logout-button').addEventListener('click', logout);
    document.querySelector('#refresh-button').addEventListener('click', loadAll);

    document.querySelectorAll('.tab').forEach((tab) => {
        tab.addEventListener('click', () => activateTab(tab.dataset.tab));
    });

    document.querySelector('#laboratory-search').addEventListener('input', renderLaboratories);
    document.querySelector('#clear-laboratory-filter').addEventListener('click', () => {
        document.querySelector('#laboratory-search').value = '';
        renderLaboratories();
    });

    document.querySelector('#computer-search').addEventListener('input', renderComputers);
    document.querySelector('#computer-condition-filter').addEventListener('change', renderComputers);
    document.querySelector('#clear-computer-filter').addEventListener('click', () => {
        document.querySelector('#computer-search').value = '';
        document.querySelector('#computer-condition-filter').value = '';
        renderComputers();
    });

    document.querySelector('#add-laboratory-button').addEventListener('click', () => openLaboratoryDialog());
    document.querySelector('#laboratory-form').addEventListener('submit', submitLaboratory);
    document.querySelector('#add-computer-button').addEventListener('click', () => openComputerDialog());
    document.querySelector('#computer-form').addEventListener('submit', submitComputer);

    document.querySelectorAll('[data-close-dialog]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelector(`#${button.dataset.closeDialog}`).close();
        });
    });

    document.querySelector('#laboratory-table-body').addEventListener('click', (event) => {
        const editButton = event.target.closest('[data-edit-laboratory]');
        const deleteButton = event.target.closest('[data-delete-laboratory]');
        if (editButton) openLaboratoryDialog(laboratories.find((item) => item.id === Number(editButton.dataset.editLaboratory)));
        if (deleteButton) deleteLaboratory(Number(deleteButton.dataset.deleteLaboratory));
    });

    document.querySelector('#computer-table-body').addEventListener('click', (event) => {
        const editButton = event.target.closest('[data-edit-computer]');
        const deleteButton = event.target.closest('[data-delete-computer]');
        if (editButton) openComputerDialog(computers.find((item) => item.id === Number(editButton.dataset.editComputer)));
        if (deleteButton) deleteComputer(Number(deleteButton.dataset.deleteComputer));
    });
}

bindEvents();
showLoginState();
if (getToken() && getUser()) loadAll();
