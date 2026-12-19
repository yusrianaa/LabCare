import './bootstrap';

const tokenKey = 'labcare_token';
const userKey = 'labcare_user';

let laboratories = [];
let computers = [];
let reservations = [];
let usageSchedules = [];
let users = [];

const getToken = () => localStorage.getItem(tokenKey);
const getUser = () => {
    try {
        return JSON.parse(localStorage.getItem(userKey));
    } catch {
        return null;
    }
};

function clearSession(message = null) {
    localStorage.removeItem(tokenKey);
    localStorage.removeItem(userKey);
    showLoginState();
    if (message) showToast(message, 'error');
}

const api = async (method, url, data = null) => {
    try {
        return await window.axios.request({
            method,
            url,
            data,
            headers: {
                Authorization: `Bearer ${getToken()}`,
                Accept: 'application/json',
            },
        });
    } catch (error) {
        if (error.response?.status === 401) {
            clearSession('Sesi berakhir. Silakan login kembali.');
        }
        throw error;
    }
};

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
    const avatar = document.querySelector('#user-avatar');
    const logoutButton = document.querySelector('#logout-button');
    const notificationButton = document.querySelector('#notification-button');

    if (!user) {
        summary.hidden = true;
        avatar.hidden = true;
        logoutButton.hidden = true;
        notificationButton.hidden = true;
        return;
    }

    const initials = user.name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();

    avatar.textContent = initials || 'U';
    avatar.hidden = false;
    summary.innerHTML = `
        <strong>${escapeHtml(user.name)}</strong>
        <span>${escapeHtml(getRoleLabel(user.role))}</span>
    `;
    summary.hidden = false;
    logoutButton.hidden = false;
    notificationButton.hidden = false;
}

async function loadNotifications(openDialog = false) {
    if (!getToken()) return;

    try {
        const response = await api('get', '/api/notifications');
        const notifications = response.data.data || [];
        const unreadCount = response.data.unread_count || 0;
        const badge = document.querySelector('#notification-badge');
        badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
        badge.hidden = unreadCount === 0;

        const list = document.querySelector('#notification-list');
        list.innerHTML = notifications.length
            ? notifications.map((item) => {
                const data = item.data || {};
                return `
                    <button class="notification-item ${item.read_at ? '' : 'is-unread'}" type="button" data-notification-id="${escapeHtml(item.id)}">
                        <span>
                            <strong>${escapeHtml(data.title || 'Status Reservasi')}</strong>
                            <span>${escapeHtml(data.message || '-')}</span>
                        </span>
                        ${item.read_at ? '' : '<b>Belum dibaca</b>'}
                    </button>
                `;
            }).join('')
            : '<p class="muted notification-empty">Belum ada notifikasi.</p>';

        if (openDialog) document.querySelector('#notification-dialog').showModal();
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
}

async function markNotificationRead(id) {
    try {
        await api('post', `/api/notifications/${encodeURIComponent(id)}/read`);
        await loadNotifications();
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
}

async function markAllNotificationsRead() {
    try {
        await api('post', '/api/notifications/read-all');
        await loadNotifications();
        showToast('Semua notifikasi ditandai sudah dibaca.');
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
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

async function submitForgotPassword(event) {
    event.preventDefault();
    const button = document.querySelector('#forgot-password-submit');
    const message = document.querySelector('#forgot-password-message');
    message.hidden = true;
    button.disabled = true;

    try {
        const response = await window.axios.post('/api/forgot-password', {
            email: document.querySelector('#forgot-password-email').value,
        });
        message.className = 'form-success';
        message.textContent = response.data.message;
        message.hidden = false;
    } catch (error) {
        message.className = 'form-error';
        message.textContent = validationMessage(error);
        message.hidden = false;
    } finally {
        button.disabled = false;
    }
}

async function logout() {
    try {
        if (getToken()) await api('post', '/api/logout');
    } catch {
        // Local logout remains effective even if the server session is already unavailable.
    } finally {
        clearSession();
        showToast('Anda sudah keluar.');
    }
}

async function openProfileDialog() {
    const dialog = document.querySelector('#profile-dialog');
    const errorElement = document.querySelector('#profile-error');
    errorElement.hidden = true;

    try {
        const response = await api('get', '/api/profile');
        const profile = response.data.data;
        document.querySelector('#profile-name').value = profile.name || '';
        document.querySelector('#profile-email').value = profile.email || '';
        document.querySelector('#profile-identity').textContent = profile.nim_nidn || '-';
        document.querySelector('#profile-role').textContent = getRoleLabel(profile.role);
        dialog.showModal();
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
}

async function submitProfile(event) {
    event.preventDefault();
    const button = document.querySelector('#profile-submit');
    const errorElement = document.querySelector('#profile-error');
    button.disabled = true;
    errorElement.hidden = true;

    try {
        const response = await api('put', '/api/profile', {
            name: document.querySelector('#profile-name').value.trim(),
            email: document.querySelector('#profile-email').value.trim(),
        });
        const profile = response.data.data;
        localStorage.setItem(userKey, JSON.stringify(profile));
        renderUser();
        showToast('Profil berhasil diperbarui.');
    } catch (error) {
        errorElement.hidden = false;
        errorElement.textContent = validationMessage(error);
    } finally {
        button.disabled = false;
    }
}

async function submitPassword(event) {
    event.preventDefault();
    const button = document.querySelector('#password-submit');
    const errorElement = document.querySelector('#password-error');
    const password = document.querySelector('#new-password').value;
    const confirmation = document.querySelector('#new-password-confirmation').value;

    errorElement.hidden = true;
    if (password.length < 8) {
        errorElement.textContent = 'Password baru minimal 8 karakter.';
        errorElement.hidden = false;
        return;
    }
    if (password !== confirmation) {
        errorElement.textContent = 'Konfirmasi password baru tidak sama.';
        errorElement.hidden = false;
        return;
    }

    button.disabled = true;
    try {
        await api('put', '/api/password', {
            current_password: document.querySelector('#current-password').value,
            password,
            password_confirmation: confirmation,
        });
        document.querySelector('#profile-dialog').close();
        clearSession();
        showToast('Password berhasil diperbarui. Silakan login kembali.');
    } catch (error) {
        errorElement.hidden = false;
        errorElement.textContent = validationMessage(error);
    } finally {
        button.disabled = false;
    }
}

function showLoginState() {
    const loggedIn = Boolean(getToken() && getUser());
    document.body.dataset.auth = loggedIn ? 'authenticated' : 'guest';
    document.querySelector('#login-view').hidden = loggedIn;
    document.querySelector('#app-view').hidden = !loggedIn;
    renderUser();
    if (loggedIn) applyNavigationRole();
}

function applyNavigationRole() {
    const role = getUser()?.role;
    let activeTabIsAllowed = false;

    document.querySelectorAll('[data-nav-roles]').forEach((item) => {
        const roles = item.dataset.navRoles.split(',');
        const allowed = roles.includes(role);
        item.hidden = !allowed;
        if (allowed && item.classList.contains('is-active')) activeTabIsAllowed = true;
    });

    document.querySelectorAll('[data-nav-section]').forEach((section) => {
        const followingButtons = section.nextElementSibling ? section.parentElement.querySelectorAll('.tab') : [];
        section.hidden = !Array.from(followingButtons).some((button) =>
            !button.hidden && (section.dataset.navSection === 'operational'
                ? ['laboratories', 'computers', 'schedules'].includes(button.dataset.tab)
                : button.dataset.tab === 'reservations')
        );
    });

    if (!activeTabIsAllowed) activateTab('dashboard');
}

async function loadDashboard() {
    const loading = document.querySelector('#dashboard-loading');
    const cards = document.querySelector('#dashboard-cards');
    const errorElement = document.querySelector('#dashboard-error');
    const damageSummary = document.querySelector('#damage-summary');
    const lecturerDashboard = document.querySelector('#lecturer-dashboard');

    loading.hidden = false;
    cards.hidden = true;
    damageSummary.hidden = true;
    lecturerDashboard.hidden = true;
    errorElement.hidden = true;

    if (getUser()?.role === 'dosen') {
        loading.hidden = true;
        lecturerDashboard.hidden = false;
        renderLecturerDashboard();
        return;
    }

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
    }
}

async function loadLaboratories() {
    setLoading('#laboratory-loading', true);
    try {
        const response = await api('get', '/api/laboratorium');
        laboratories = response.data;
        renderLaboratories();
        populateReservationLabs();
        populateScheduleLaboratories();
        populateReservationComputers(document.querySelector('#reservation-lab')?.value || '');
    } catch (error) {
        laboratories = [];
        renderLaboratories();
        showToast(validationMessage(error), 'error');
    } finally {
        setLoading('#laboratory-loading', false);
    }
}

function populateReservationLabs() {
    const select = document.querySelector('#reservation-lab');
    if (!select) return;

    const selectedLab = select.value;
    select.innerHTML = '<option value="">Pilih laboratorium</option>' + laboratories
        .filter((item) => item.status !== 'nonaktif')
        .map((item) => `
            <option value="${item.id}">
                ${escapeHtml(item.nama_laboratorium || item.nama_lab)}
            </option>
        `)
        .join('');

    if (selectedLab) select.value = selectedLab;
}

function populateScheduleLaboratories() {
    const select = document.querySelector('#schedule-laboratory');
    const reportSelect = document.querySelector('#report-laboratory');
    if (!select || !reportSelect) return;

    const options = laboratories
        .filter((item) => item.status !== 'nonaktif')
        .map((item) => `
            <option value="${item.id}">
                ${escapeHtml(item.nama_laboratorium || item.nama_lab)}
            </option>
        `).join('');
    select.innerHTML = '<option value="">Pilih laboratorium</option>' + options;
    reportSelect.innerHTML = '<option value="">Semua laboratorium</option>' + options;
}

function populateReservationComputers(labId = '') {
    const container = document.querySelector('#reservation-computer-list');
    if (!container) return;

    if (!labId) {
        container.innerHTML = 'Pilih laboratorium untuk memuat komputer.';
        return;
    }

    const available = computers.filter((item) =>
        Number(item.laboratorium_id || item.lab_id) === Number(labId)
        && !['rusak', 'perbaikan'].includes(item.kondisi)
    );

    container.innerHTML = available.length
        ? available.map((item) => `
            <label>
                <input type="checkbox" name="reservation-computer" value="${item.id}">
                ${escapeHtml(item.kode_komputer || item.nomor_unit)}
                ${escapeHtml(item.nama_komputer ? ` - ${item.nama_komputer}` : '')}
            </label>
        `).join('')
        : 'Tidak ada komputer tersedia pada laboratorium ini.';
}

async function loadReservations() {
    setLoading('#reservation-loading', true);
    try {
        const response = await api('get', '/api/reservations');
        reservations = response.data.data || [];
        renderReservations();
    } catch (error) {
        reservations = [];
        renderReservations();
        showToast(validationMessage(error), 'error');
    } finally {
        setLoading('#reservation-loading', false);
    }
}

async function loadSchedules() {
    setLoading('#schedule-loading', true);
    try {
        const response = await api('get', '/api/jadwal-penggunaan');
        usageSchedules = response.data.data || [];
        const body = document.querySelector('#schedule-table-body');
        const empty = document.querySelector('#schedule-empty');

        empty.hidden = usageSchedules.length > 0;
        body.innerHTML = usageSchedules.map((item) => {
            const laboratory = item.laboratorium || item.laboratory || {};
            const user = item.pengguna || item.user || {};
            const statusLabels = {
                menunggu: 'Menunggu',
                disetujui: 'Disetujui',
                ditolak: 'Ditolak',
                selesai: 'Selesai',
                dibatalkan: 'Dibatalkan',
            };

            return `
                <tr>
                    <td>${escapeHtml(item.tanggal_penggunaan || '-')}</td>
                    <td>${escapeHtml(item.waktu_mulai || '-')}–${escapeHtml(item.waktu_selesai || '-')}</td>
                    <td>${escapeHtml(laboratory.nama_laboratorium || laboratory.nama_lab || '-')}</td>
                    <td>${escapeHtml(item.keperluan || '-')}</td>
                    <td>${escapeHtml(user.name || '-')}</td>
                    <td><span class="status">${escapeHtml(statusLabels[item.status] || item.status || '-')}</span></td>
                </tr>
            `;
        }).join('');
    } catch (error) {
        document.querySelector('#schedule-empty').hidden = false;
        document.querySelector('#schedule-empty').textContent = 'Jadwal penggunaan tidak dapat dimuat.';
        showToast(validationMessage(error), 'error');
    } finally {
        setLoading('#schedule-loading', false);
    }
}

async function submitSchedule(event) {
    event.preventDefault();
    const errorElement = document.querySelector('#schedule-form-error');
    const button = document.querySelector('#schedule-submit');
    const start = document.querySelector('#schedule-start').value;
    const end = document.querySelector('#schedule-end').value;
    errorElement.hidden = true;

    if (end <= start) {
        errorElement.textContent = 'Jam selesai harus lebih besar dari jam mulai.';
        errorElement.hidden = false;
        return;
    }

    button.disabled = true;
    try {
        await api('post', '/api/jadwal-penggunaan', {
            laboratorium_id: Number(document.querySelector('#schedule-laboratory').value),
            tanggal_penggunaan: document.querySelector('#schedule-date').value,
            waktu_mulai: start,
            waktu_selesai: end,
            keperluan: document.querySelector('#schedule-purpose').value.trim(),
        });
        showToast('Jadwal penggunaan berhasil diajukan.');
        document.querySelector('#schedule-form').reset();
        document.querySelector('#schedule-date').value = new Date().toISOString().split('T')[0];
        await loadSchedules();
        await loadDashboard();
    } catch (error) {
        errorElement.textContent = validationMessage(error);
        errorElement.hidden = false;
    } finally {
        button.disabled = false;
    }
}

let currentReports = null;

async function loadReports() {
    if (!['admin', 'petugas_lab'].includes(getUser()?.role)) return;
    const loading = document.querySelector('#reports-loading');
    loading.hidden = false;
    const params = new URLSearchParams();
    const start = document.querySelector('#report-start').value;
    const end = document.querySelector('#report-end').value;
    const laboratory = document.querySelector('#report-laboratory').value;
    if (start) params.set('tanggal_mulai', start);
    if (end) params.set('tanggal_selesai', end);
    if (laboratory) params.set('laboratorium_id', laboratory);

    try {
        const response = await api('get', `/api/dashboard/rekap${params.size ? `?${params}` : ''}`);
        currentReports = response.data;
        renderReports(currentReports);
    } catch (error) {
        showToast(validationMessage(error), 'error');
    } finally {
        loading.hidden = true;
    }
}

function renderReports(report) {
    const rekap = report.rekap || {};
    const section = (title, items, labelKey) => `
        <section class="report-section">
            <h3>${escapeHtml(title)}</h3>
            ${(items || []).map((item) => `
                <div><span>${escapeHtml(item[labelKey] || item.status || item.kondisi || '-')}</span><strong>${item.total}</strong></div>
            `).join('') || '<p class="muted">Tidak ada data.</p>'}
        </section>
    `;
    document.querySelector('#reports-content').innerHTML = `
        <div class="reports-grid">
            ${section('Penggunaan per laboratorium', rekap.penggunaan_laboratorium, 'nama_laboratorium')}
            ${section('Status penggunaan', rekap.status_penggunaan, 'status')}
            ${section('Kondisi komputer', rekap.kondisi_komputer, 'kondisi')}
            ${section('Kerusakan', rekap.kerusakan, 'status')}
        </div>
    `;
}

function exportReportsCsv() {
    if (!currentReports) return;
    const rekap = currentReports.rekap || {};
    const rows = [['Kategori', 'Label', 'Jumlah']];
    const addRows = (category, items, labelKey) => items.forEach((item) =>
        rows.push([category, item[labelKey] || item.status || item.kondisi || '-', item.total])
    );
    addRows('Penggunaan per laboratorium', rekap.penggunaan_laboratorium || [], 'nama_laboratorium');
    addRows('Status penggunaan', rekap.status_penggunaan || [], 'status');
    addRows('Kondisi komputer', rekap.kondisi_komputer || [], 'kondisi');
    addRows('Kerusakan', rekap.kerusakan || [], 'status');
    const csv = rows.map((row) => row.map((cell) => `"${String(cell ?? '').replaceAll('"', '""')}"`).join(',')).join('\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = `labcare-laporan-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    URL.revokeObjectURL(url);
}

function reportExportQuery() {
    const params = new URLSearchParams();
    const start = document.querySelector('#report-start').value;
    const end = document.querySelector('#report-end').value;
    const laboratory = document.querySelector('#report-laboratory').value;
    if (start) params.set('tanggal_mulai', start);
    if (end) params.set('tanggal_selesai', end);
    if (laboratory) params.set('laboratorium_id', laboratory);
    return params.toString();
}

async function downloadReport(format) {
    const query = reportExportQuery();
    const response = await window.axios.get(`/api/dashboard/rekap/export/${format}${query ? `?${query}` : ''}`, {
        responseType: 'blob',
        headers: { Authorization: `Bearer ${getToken()}`, Accept: '*/*' },
    });
    const url = URL.createObjectURL(response.data);
    const link = document.createElement('a');
    link.href = url;
    link.download = `labcare-laporan.${format === 'xlsx' ? 'xlsx' : 'pdf'}`;
    link.click();
    URL.revokeObjectURL(url);
}

function renderLecturerDashboard() {
    if (getUser()?.role !== 'dosen') return;

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const pending = reservations.filter((item) => item.status === 'pending').length;
    const approved = reservations.filter((item) => item.status === 'approved').length;
    const upcomingReservations = reservations
        .filter((item) => {
            if (!item.tanggal_pakai) return false;
            const date = new Date(`${item.tanggal_pakai}T00:00:00`);
            return date >= today && ['pending', 'approved'].includes(item.status);
        })
        .sort((a, b) => `${a.tanggal_pakai} ${a.jam_mulai}`.localeCompare(`${b.tanggal_pakai} ${b.jam_mulai}`));

    const upcomingSchedules = usageSchedules.filter((item) => {
        if (!item.tanggal_penggunaan) return false;
        const date = new Date(`${item.tanggal_penggunaan}T00:00:00`);
        return date >= today && !['ditolak', 'dibatalkan', 'selesai'].includes(item.status);
    }).length;

    document.querySelector('#lecturer-pending-reservations').textContent = pending;
    document.querySelector('#lecturer-approved-reservations').textContent = approved;
    document.querySelector('#lecturer-upcoming-schedules').textContent = upcomingSchedules;
    document.querySelector('#lecturer-total-reservations').textContent = reservations.length;

    const statusLabels = {
        pending: 'Menunggu',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        completed: 'Selesai',
    };
    const upcomingList = document.querySelector('#lecturer-upcoming-list');
    upcomingList.innerHTML = upcomingReservations.length
        ? upcomingReservations.slice(0, 5).map((item) => `
            <article class="lecturer-upcoming-item">
                <div>
                    <strong>${escapeHtml(item.lab?.nama_laboratorium || item.lab?.nama_lab || 'Laboratorium')}</strong>
                    <span>${escapeHtml(item.tanggal_pakai)} &middot; ${escapeHtml(item.jam_mulai)}-${escapeHtml(item.jam_selesai)}</span>
                </div>
                <span class="status">${escapeHtml(statusLabels[item.status] || item.status)}</span>
            </article>
        `).join('')
        : '<p class="muted lecturer-empty">Belum ada reservasi mendatang.</p>';
}

function renderReservations() {
    const body = document.querySelector('#reservation-table-body');
    const empty = document.querySelector('#reservation-empty');
    const role = getUser()?.role;
    const canManage = ['admin', 'petugas_lab'].includes(role);
    const statusLabels = {
        pending: 'Menunggu',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        completed: 'Selesai',
    };

    empty.hidden = reservations.length !== 0;
    body.innerHTML = reservations.map((item) => `
        <tr>
            <td>${escapeHtml(item.tanggal_pakai)}</td>
            <td>${escapeHtml(item.jam_mulai)}-${escapeHtml(item.jam_selesai)}</td>
            <td>${escapeHtml(item.lab?.nama_laboratorium || item.lab?.nama_lab || '-')}</td>
            <td>${escapeHtml(item.keperluan)}</td>
            <td><span class="status">${escapeHtml(statusLabels[item.status] || item.status)}</span></td>
            <td class="actions-column">
                <button class="table-action" type="button" data-reservation-detail="${item.id}">Detail</button>
                ${canManage && item.status === 'pending' ? `
                    <button class="table-action" type="button" data-reservation-approve="${item.id}">Setujui</button>
                    <button class="table-action table-action-danger" type="button" data-reservation-reject="${item.id}">Tolak</button>
                ` : ''}
            </td>
        </tr>
    `).join('');
}

async function openReservationDetail(id) {
    const content = document.querySelector('#reservation-detail-content');
    content.innerHTML = 'Memuat detail...';
    document.querySelector('#reservation-detail-dialog').showModal();

    try {
        const response = await api('get', `/api/reservations/${id}`);
        const item = response.data.data;
        const computersText = (item.details || []).map((detail) =>
            detail.lab_computer?.kode_komputer || detail.lab_computer?.nomor_unit || detail.lab_computer_id
        ).join(', ') || '-';
        const statusLabels = {
            pending: 'Menunggu persetujuan',
            approved: 'Disetujui',
            rejected: 'Ditolak',
            completed: 'Selesai',
        };
        const statusDescriptions = {
            pending: 'Pengajuan sudah diterima dan menunggu petugas memproses.',
            approved: 'Reservasi disetujui dan dapat digunakan sesuai jadwal.',
            rejected: 'Reservasi ditolak. Hubungi petugas untuk informasi lebih lanjut.',
            completed: 'Penggunaan laboratorium telah ditandai selesai.',
        };
        content.innerHTML = `
            <dl class="detail-list">
                <dt>Pemohon</dt><dd>${escapeHtml(item.user?.name || '-')}</dd>
                <dt>Laboratorium</dt><dd>${escapeHtml(item.lab?.nama_laboratorium || item.lab?.nama_lab || '-')}</dd>
                <dt>Tanggal</dt><dd>${escapeHtml(item.tanggal_pakai || '-')}</dd>
                <dt>Jam</dt><dd>${escapeHtml(item.jam_mulai)}-${escapeHtml(item.jam_selesai)}</dd>
                <dt>Keperluan</dt><dd>${escapeHtml(item.keperluan || '-')}</dd>
                <dt>Komputer</dt><dd>${escapeHtml(computersText)}</dd>
                <dt>Status</dt>
                <dd>
                    <strong>${escapeHtml(statusLabels[item.status] || item.status || '-')}</strong>
                    <div class="muted">${escapeHtml(statusDescriptions[item.status] || '-')}</div>
                </dd>
            </dl>
        `;
    } catch (error) {
        content.innerHTML = escapeHtml(validationMessage(error));
    }
}

async function changeReservationStatus(id, action) {
    if (action === 'reject' && !window.confirm('Yakin ingin menolak reservasi ini?')) return;

    try {
        await api('patch', `/api/reservations/${id}/${action}`);
        showToast(action === 'approve' ? 'Reservasi berhasil disetujui.' : 'Reservasi berhasil ditolak.');
        await loadReservations();
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
}

async function submitReservation(event) {
    event.preventDefault();

    const button = document.querySelector('#reservation-submit');
    const errorElement = document.querySelector('#reservation-error');
    const labId = Number(document.querySelector('#reservation-lab').value);
    const date = document.querySelector('#reservation-date').value;
    const start = document.querySelector('#reservation-start').value;
    const end = document.querySelector('#reservation-end').value;
    const participants = Number(document.querySelector('#reservation-participants').value);
    const laboratory = laboratories.find((item) => item.id === labId);

    if (!labId || !date || !start || !end) {
        errorElement.textContent = 'Lengkapi laboratorium, tanggal, jam mulai, dan jam selesai.';
        errorElement.hidden = false;
        return;
    }
    if (date < new Date().toISOString().split('T')[0]) {
        errorElement.textContent = 'Tanggal pemakaian tidak boleh di masa lalu.';
        errorElement.hidden = false;
        return;
    }
    if (end <= start) {
        errorElement.textContent = 'Jam selesai harus lebih besar dari jam mulai.';
        errorElement.hidden = false;
        return;
    }
    if (laboratory && participants > Number(laboratory.kapasitas || 0)) {
        errorElement.textContent = `Jumlah peserta melebihi kapasitas laboratorium (${laboratory.kapasitas} orang).`;
        errorElement.hidden = false;
        return;
    }

    const payload = {
        lab_id: labId,
        tanggal_pakai: date,
        jam_mulai: start,
        jam_selesai: end,
        keperluan: document.querySelector('#reservation-purpose').value.trim(),
        jumlah_peserta: participants,
    };
    payload.computers = [...document.querySelectorAll('input[name="reservation-computer"]:checked')]
        .map((input) => ({ lab_computer_id: Number(input.value), catatan_kondisi: null }));

    errorElement.hidden = true;
    button.disabled = true;
    button.textContent = 'Memproses...';

    try {
        await api('post', '/api/reservations', payload);
        showToast('Reservasi berhasil diajukan dengan status Menunggu.');
        document.querySelector('#reservation-form').reset();
        document.querySelector('#reservation-date').value = new Date().toISOString().split('T')[0];
        populateReservationComputers();
        await loadReservations();
        await loadDashboard();
    } catch (error) {
        const data = error.response?.data;
        const messages = data?.errors
            ? Object.values(data.errors).flat()
            : [data?.message || 'Pengajuan reservasi gagal.'];

        errorElement.hidden = false;
        errorElement.textContent = messages.join(' ');
        showToast(validationMessage(error), 'error');
    } finally {
        button.disabled = false;
        button.textContent = 'Ajukan reservasi';
    }
}

async function loadComputers() {
    setLoading('#computer-loading', true);
    try {
        const response = await api('get', '/api/komputer');
        computers = response.data;
        renderComputers();
        populateReservationComputers(document.querySelector('#reservation-lab')?.value || '');
    } catch (error) {
        computers = [];
        renderComputers();
        showToast(validationMessage(error), 'error');
    } finally {
        setLoading('#computer-loading', false);
    }
}

async function loadAll() {
    await Promise.all([loadDashboard(), loadLaboratories(), loadComputers(), loadSchedules(), loadReservations(), loadUsers()]);
    renderLecturerDashboard();
    applyRoleControls();
    await loadNotifications();
}

async function loadUsers() {
    if (getUser()?.role !== 'admin') return;
    setLoading('#users-loading', true);
    try {
        const response = await api('get', '/api/users');
        users = response.data.data || [];
        renderUsers();
    } catch (error) {
        users = [];
        renderUsers();
        showToast(validationMessage(error), 'error');
    } finally {
        setLoading('#users-loading', false);
    }
}

function renderUsers() {
    const body = document.querySelector('#users-table-body');
    const empty = document.querySelector('#users-empty');
    empty.hidden = users.length > 0;
    const roleLabels = {
        admin: 'Admin',
        petugas_lab: 'Petugas Lab',
        dosen: 'Dosen',
        mahasiswa: 'Mahasiswa',
    };
    body.innerHTML = users.map((item) => `
        <tr>
            <td><strong>${escapeHtml(item.name)}</strong></td>
            <td>${escapeHtml(item.email)}</td>
            <td>${escapeHtml(item.nim_nidn || '-')}</td>
            <td>${escapeHtml(roleLabels[item.role] || item.role)}</td>
            <td><span class="status">${item.active ? 'Aktif' : 'Nonaktif'}</span></td>
            <td><button class="table-action" type="button" data-edit-user="${item.id}">Edit</button></td>
        </tr>
    `).join('');
}

function openUserDialog(id) {
    const isCreate = id == null;
    document.querySelector('#user-dialog-title').textContent = isCreate ? 'Tambah akun' : 'Edit akun';
    document.querySelector('#user-password-fields').hidden = !isCreate;
    document.querySelector('#reset-user-password-button').hidden = isCreate;
    document.querySelector('#user-submit').textContent = isCreate ? 'Buat akun' : 'Simpan';

    if (isCreate) {
        document.querySelector('#user-id').value = '';
        document.querySelector('#user-name').value = '';
        document.querySelector('#user-email').value = '';
        document.querySelector('#user-identity').value = '';
        document.querySelector('#user-role').value = 'mahasiswa';
        document.querySelector('#user-active').checked = true;
        document.querySelector('#user-password').value = '';
        document.querySelector('#user-password-confirmation').value = '';
        document.querySelector('#user-error').hidden = true;
        document.querySelector('#user-dialog').showModal();
        return;
    }

    const user = users.find((item) => item.id === Number(id));
    if (!user) return;
    document.querySelector('#user-id').value = user.id;
    document.querySelector('#user-name').value = user.name || '';
    document.querySelector('#user-email').value = user.email || '';
    document.querySelector('#user-identity').value = user.nim_nidn || '';
    document.querySelector('#user-role').value = user.role;
    document.querySelector('#user-active').checked = Boolean(user.active);
    document.querySelector('#user-error').hidden = true;
    document.querySelector('#user-dialog').showModal();
}

async function submitUser(event) {
    event.preventDefault();
    const id = document.querySelector('#user-id').value;
    const errorElement = document.querySelector('#user-error');
    errorElement.hidden = true;
    try {
        const payload = {
            name: document.querySelector('#user-name').value.trim(),
            email: document.querySelector('#user-email').value.trim(),
            nim_nidn: document.querySelector('#user-identity').value.trim() || null,
            role: document.querySelector('#user-role').value,
            active: document.querySelector('#user-active').checked,
        };

        if (!id) {
            payload.password = document.querySelector('#user-password').value;
            payload.password_confirmation = document.querySelector('#user-password-confirmation').value;
            if (payload.password !== payload.password_confirmation) {
                errorElement.textContent = 'Konfirmasi password tidak sama.';
                errorElement.hidden = false;
                return;
            }
            await api('post', '/api/users', payload);
        } else {
            await api('put', `/api/users/${id}`, payload);
        }
        document.querySelector('#user-dialog').close();
        showToast(id ? 'Akun berhasil diperbarui.' : 'Akun berhasil dibuat.');
        await loadUsers();
    } catch (error) {
        errorElement.hidden = false;
        errorElement.textContent = validationMessage(error);
    }
}

async function resetUserPassword() {
    const id = document.querySelector('#user-id').value;
    const password = window.prompt('Masukkan password baru minimal 8 karakter:');
    if (!password) return;
    if (password.length < 8) {
        showToast('Password baru minimal 8 karakter.', 'error');
        return;
    }
    try {
        await api('put', `/api/users/${id}/reset-password`, {
            password,
            password_confirmation: password,
        });
        showToast('Password akun berhasil direset.');
    } catch (error) {
        showToast(validationMessage(error), 'error');
    }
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

    const tabContent = {
        dashboard: ['Dashboard', 'Dashboard Laboratorium', 'Ringkasan operasional laboratorium dan penggunaan perangkat.'],
        laboratories: ['Laboratorium', 'Data Laboratorium', 'Kelola informasi laboratorium, lokasi, kapasitas, dan status.'],
        computers: ['Komputer', 'Data Komputer', 'Pantau perangkat, kondisi, dan penempatan komputer laboratorium.'],
        schedules: ['Jadwal Penggunaan', 'Jadwal Penggunaan', 'Lihat jadwal dan riwayat penggunaan laboratorium.'],
        reservations: ['Reservasi', 'Manajemen Reservasi', 'Ajukan dan kelola pemesanan penggunaan laboratorium.'],
        users: ['Akun', 'Manajemen Akun', 'Kelola pengguna, role, status aktif, dan password akun.'],
        reports: ['Laporan', 'Laporan Penggunaan', 'Tinjau rekap penggunaan, kondisi perangkat, dan kerusakan.'],
    }[tabName];

    if (tabContent) {
        document.querySelector('#breadcrumb-current').textContent = tabContent[0];
        document.querySelector('#page-title').textContent = tabContent[1];
        document.querySelector('#page-description').textContent = tabContent[2];
    }
    if (tabName === 'reports') loadReports();
}

function bindEvents() {
    document.querySelector('#login-form').addEventListener('submit', login);
    document.querySelector('#schedule-form').addEventListener('submit', submitSchedule);
    document.querySelector('#reports-filter-form').addEventListener('submit', (event) => {
        event.preventDefault();
        loadReports();
    });
    document.querySelector('#export-reports-button').addEventListener('click', exportReportsCsv);
    document.querySelector('#export-reports-pdf').addEventListener('click', () => downloadReport('pdf'));
    document.querySelector('#export-reports-xlsx').addEventListener('click', () => downloadReport('xlsx'));
    document.querySelector('#forgot-password-button').addEventListener('click', () => {
        document.querySelector('#forgot-password-email').value = document.querySelector('#login-email').value;
        document.querySelector('#forgot-password-dialog').showModal();
    });
    document.querySelector('#forgot-password-form').addEventListener('submit', submitForgotPassword);
    document.querySelector('#logout-button').addEventListener('click', logout);
    document.querySelector('#notification-button').addEventListener('click', () => loadNotifications(true));
    document.querySelector('#mark-all-notifications').addEventListener('click', markAllNotificationsRead);
    document.querySelector('#notification-list').addEventListener('click', (event) => {
        const item = event.target.closest('[data-notification-id]');
        if (item) markNotificationRead(item.dataset.notificationId);
    });
    document.querySelector('#profile-button').addEventListener('click', openProfileDialog);
    document.querySelector('#profile-form').addEventListener('submit', submitProfile);
    document.querySelector('#password-form').addEventListener('submit', submitPassword);
    document.querySelector('#user-form').addEventListener('submit', submitUser);
    document.querySelector('#reset-user-password-button').addEventListener('click', resetUserPassword);
    document.querySelector('#add-user-button').addEventListener('click', () => openUserDialog());
    document.querySelector('#refresh-button').addEventListener('click', loadAll);
    document.querySelector('#reservation-form').addEventListener('submit', submitReservation);
    document.querySelector('#reservation-lab').addEventListener('change', (event) => populateReservationComputers(event.target.value));
    document.querySelector('#reservation-date').min = new Date().toISOString().split('T')[0];
    document.querySelector('#reservation-date').value = new Date().toISOString().split('T')[0];
    document.querySelector('#schedule-date').min = new Date().toISOString().split('T')[0];
    document.querySelector('#schedule-date').value = new Date().toISOString().split('T')[0];

    document.querySelectorAll('.tab').forEach((tab) => {
        tab.addEventListener('click', () => activateTab(tab.dataset.tab));
    });
    document.querySelectorAll('[data-go-tab]').forEach((button) => {
        button.addEventListener('click', () => activateTab(button.dataset.goTab));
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

    document.querySelector('#users-table-body').addEventListener('click', (event) => {
        const editButton = event.target.closest('[data-edit-user]');
        if (editButton) openUserDialog(editButton.dataset.editUser);
    });

    document.querySelector('#reservation-table-body').addEventListener('click', (event) => {
        const detailButton = event.target.closest('[data-reservation-detail]');
        const approveButton = event.target.closest('[data-reservation-approve]');
        const rejectButton = event.target.closest('[data-reservation-reject]');
        if (detailButton) openReservationDetail(Number(detailButton.dataset.reservationDetail));
        if (approveButton) changeReservationStatus(Number(approveButton.dataset.reservationApprove), 'approve');
        if (rejectButton) changeReservationStatus(Number(rejectButton.dataset.reservationReject), 'reject');
    });
}

bindEvents();
showLoginState();
if (getToken() && getUser()) loadAll();