<script setup>
import { ref, onMounted } from 'vue';
import api from './services/api';

const email = ref('');
const password = ref('');
const loading = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const user = ref(JSON.parse(localStorage.getItem('user') || 'null'));

const motors = ref([]);
const rentalRequests = ref([]);
const loadingData = ref(false);
const editingId = ref(null);

const form = ref({
    name: '',
    brand: '',
    plate_number: '',
    price_per_day: '',
    status: 'available',
});

function today() {
    const date = new Date();
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

const rentalForm = ref({
    motor_id: '',
    start_date: today(),
    end_date: today(),
});

const isAdmin = () => user.value?.role === 'admin';

async function login() {
    loading.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await api.post('/login', {
            email: email.value,
            password: password.value,
        });

        localStorage.setItem('token', response.data.token);
        localStorage.setItem('user', JSON.stringify(response.data.user));

        user.value = response.data.user;
        password.value = '';

        successMessage.value = 'Login berhasil!';
        await loadDashboard();
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            'Tidak dapat terhubung ke server Laravel.';
    } finally {
        loading.value = false;
    }
}

async function loadDashboard() {
    await loadMotors();

    if (isAdmin()) {
        await loadRentalRequests();
    } else {
        await loadMyRequests();
    }
}

async function loadMotors() {
    loadingData.value = true;

    try {
        const response = await api.get('/motors');
        motors.value = response.data.data ?? response.data;
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            'Gagal mengambil data motor.';
    } finally {
        loadingData.value = false;
    }
}

async function loadMyRequests() {
    try {
        const response = await api.get('/rental-requests');
        rentalRequests.value = response.data.data;
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            'Gagal mengambil pengajuan sewa.';
    }
}

async function loadRentalRequests() {
    try {
        const response = await api.get('/admin/rental-requests');
        rentalRequests.value = response.data.data;
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            'Gagal mengambil seluruh pengajuan.';
    }
}

function resetForm() {
    editingId.value = null;

    form.value = {
        name: '',
        brand: '',
        plate_number: '',
        price_per_day: '',
        status: 'available',
    };
}

function editMotor(motor) {
    editingId.value = motor.id;

    form.value = {
        name: motor.name,
        brand: motor.brand,
        plate_number: motor.plate_number,
        price_per_day: motor.price_per_day,
        status: motor.status,
    };
}

async function saveMotor() {
    errorMessage.value = '';
    successMessage.value = '';

    const payload = {
        ...form.value,
        price_per_day: Number(form.value.price_per_day),
    };

    try {
        if (editingId.value !== null) {
            await api.put(`/motors/${editingId.value}`, payload);
            successMessage.value = 'Data motor berhasil diperbarui.';
        } else {
            await api.post('/motors', payload);
            successMessage.value = 'Motor berhasil ditambahkan.';
        }

        resetForm();
        await loadMotors();
    } catch (error) {
        if (error.response?.status === 422) {
            errorMessage.value = Object.values(
                error.response.data.errors || {}
            ).flat().join(' ');
        } else {
            errorMessage.value =
                error.response?.data?.message ||
                'Gagal menyimpan data motor.';
        }
    }
}

async function deleteMotor(motor) {
    if (!confirm(`Yakin ingin menghapus motor ${motor.name}?`)) {
        return;
    }

    try {
        await api.delete(`/motors/${motor.id}`);

        successMessage.value = 'Motor berhasil dihapus.';
        await loadMotors();
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            'Gagal menghapus motor.';
    }
}

async function submitRentalRequest() {
    errorMessage.value = '';
    successMessage.value = '';

    try {
        await api.post('/rental-requests', {
            motor_id: Number(rentalForm.value.motor_id),
            start_date: rentalForm.value.start_date,
            end_date: rentalForm.value.end_date,
        });

        successMessage.value = 'Pengajuan sewa berhasil dikirim!';

        rentalForm.value = {
            motor_id: '',
            start_date: today(),
            end_date: today(),
        };

        await loadMyRequests();
    } catch (error) {
        if (error.response?.status === 422) {
            errorMessage.value = Object.values(
                error.response.data.errors || {}
            ).flat().join(' ');
        } else {
            errorMessage.value =
                error.response?.data?.message ||
                'Gagal mengirim pengajuan sewa.';
        }
    }
}

async function processRequest(requestId, action) {
    const actionText = action === 'approve' ? 'menyetujui' : 'menolak';

    if (!confirm(`Yakin ingin ${actionText} pengajuan ini?`)) {
        return;
    }

    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await api.patch(
            `/admin/rental-requests/${requestId}/${action}`
        );

        successMessage.value = response.data.message;

        await loadRentalRequests();
        await loadMotors();
    } catch (error) {
        if (error.response?.status === 422) {
            errorMessage.value = Object.values(
                error.response.data.errors || {}
            ).flat().join(' ');
        } else {
            errorMessage.value =
                error.response?.data?.message ||
                'Gagal memproses pengajuan.';
        }
    }
}

function formatPrice(price) {
    return Number(price).toLocaleString('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });
}

function formatStatus(status) {
    const statuses = {
        pending: 'Menunggu',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        available: 'Tersedia',
        rented: 'Disewa',
    };

    return statuses[status] || status;
}

async function logout() {
    try {
        await api.post('/logout');
    } catch (error) {
        // Sesi lokal tetap dihapus jika request gagal.
    }

    localStorage.removeItem('token');
    localStorage.removeItem('user');

    user.value = null;
    motors.value = [];
    rentalRequests.value = [];

    resetForm();

    email.value = '';
    password.value = '';
    errorMessage.value = '';
    successMessage.value = '';
}

onMounted(() => {
    if (user.value && localStorage.getItem('token')) {
        loadDashboard();
    } else {
        user.value = null;
    }
});
</script>

<template>
    <main class="container">
        <!-- LOGIN -->
        <section v-if="!user" class="login-card">
            <h1>Rental Motor</h1>
            <p class="subtitle">Silakan login untuk melanjutkan</p>

            <form @submit.prevent="login">
                <label>Email</label>
                <input
                    v-model="email"
                    type="email"
                    autocomplete="username"
                    required
                />

                <label>Password</label>
                <input
                    v-model="password"
                    type="password"
                    autocomplete="current-password"
                    required
                />

                <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

                <button type="submit" :disabled="loading">
                    {{ loading ? 'Memproses...' : 'Login' }}
                </button>
            </form>
        </section>

        <!-- DASHBOARD -->
        <section v-else class="dashboard">
            <header class="topbar">
                <div>
                    <h1>Rental Motor</h1>
                    <p>Selamat datang, {{ user.name }}!</p>
                    <span class="role-label">
                        {{ isAdmin() ? 'ADMIN' : 'USER' }}
                    </span>
                </div>

                <button class="logout-button" @click="logout">
                    Logout
                </button>
            </header>

            <p v-if="errorMessage" class="error message">
                {{ errorMessage }}
            </p>

            <p v-if="successMessage" class="success message">
                {{ successMessage }}
            </p>

            <!-- DASHBOARD ADMIN -->
            <template v-if="isAdmin()">
                <div class="content">
                    <section class="card">
                        <h2>
                            {{ editingId ? 'Edit Motor' : 'Tambah Motor' }}
                        </h2>

                        <form @submit.prevent="saveMotor">
                            <label>Nama Motor</label>
                            <input v-model="form.name" required />

                            <label>Merek</label>
                            <input v-model="form.brand" required />

                            <label>Nomor Plat</label>
                            <input
                                v-model="form.plate_number"
                                placeholder="AD 1234 XYZ"
                                required
                            />

                            <label>Harga Sewa per Hari (Rp)</label>
                            <input
                                v-model="form.price_per_day"
                                type="number"
                                min="1"
                                required
                            />

                            <label>Status</label>
                            <select v-model="form.status">
                                <option value="available">Tersedia</option>
                                <option value="rented">Disewa</option>
                            </select>

                            <button type="submit">
                                {{ editingId ? 'Simpan Perubahan' : 'Tambah Motor' }}
                            </button>

                            <button
                                v-if="editingId"
                                type="button"
                                class="secondary-button"
                                @click="resetForm"
                            >
                                Batal Edit
                            </button>
                        </form>
                    </section>

                    <section class="card">
                        <h2>Daftar Motor</h2>

                        <button
                            class="secondary-button refresh-button"
                            @click="loadMotors"
                        >
                            Muat Ulang
                        </button>

                        <p v-if="loadingData">Memuat data...</p>

                        <div v-else class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Motor</th>
                                        <th>Plat</th>
                                        <th>Harga/Hari</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-for="motor in motors" :key="motor.id">
                                        <td>
                                            <strong>{{ motor.name }}</strong>
                                            <br />
                                            <span class="muted">{{ motor.brand }}</span>
                                        </td>
                                        <td>{{ motor.plate_number }}</td>
                                        <td>{{ formatPrice(motor.price_per_day) }}</td>
                                        <td>{{ formatStatus(motor.status) }}</td>
                                        <td class="actions">
                                            <button
                                                class="edit-button"
                                                @click="editMotor(motor)"
                                            >
                                                Edit
                                            </button>

                                            <button
                                                class="delete-button"
                                                @click="deleteMotor(motor)"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <!-- PENGAJUAN UNTUK ADMIN -->
                <section class="card request-section">
                    <h2>Pengajuan Sewa Masuk</h2>

                    <button
                        class="secondary-button refresh-button"
                        @click="loadRentalRequests"
                    >
                        Muat Ulang Pengajuan
                    </button>

                    <p v-if="rentalRequests.length === 0">
                        Belum ada pengajuan sewa.
                    </p>

                    <div v-else class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Pengguna</th>
                                    <th>Motor</th>
                                    <th>Tanggal Sewa</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="request in rentalRequests"
                                    :key="request.id"
                                >
                                    <td>
                                        {{ request.user?.name }}
                                        <br />
                                        <span class="muted">
                                            {{ request.user?.email }}
                                        </span>
                                    </td>

                                    <td>{{ request.motor?.name }}</td>

                                    <td>
                                        {{ request.start_date }} sampai
                                        {{ request.end_date }}
                                    </td>

                                    <td>{{ formatStatus(request.status) }}</td>

                                    <td class="actions">
                                        <template v-if="request.status === 'pending'">
                                            <button
                                                class="approve-button"
                                                @click="processRequest(request.id, 'approve')"
                                            >
                                                Setujui
                                            </button>

                                            <button
                                                class="delete-button"
                                                @click="processRequest(request.id, 'reject')"
                                            >
                                                Tolak
                                            </button>
                                        </template>

                                        <span v-else class="muted">
                                            Selesai diproses
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>

            <!-- DASHBOARD USER -->
            <template v-else>
                <section class="card">
                    <h2>Motor Tersedia</h2>

                    <button
                        class="secondary-button refresh-button"
                        @click="loadMotors"
                    >
                        Muat Ulang
                    </button>

                    <p v-if="loadingData">Memuat data motor...</p>

                    <div v-else class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Motor</th>
                                    <th>Nomor Plat</th>
                                    <th>Harga/Hari</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="motor in motors.filter(item => item.status === 'available')"
                                    :key="motor.id"
                                >
                                    <td>
                                        <strong>{{ motor.name }}</strong>
                                        <br />
                                        <span class="muted">{{ motor.brand }}</span>
                                    </td>
                                    <td>{{ motor.plate_number }}</td>
                                    <td>{{ formatPrice(motor.price_per_day) }}</td>
                                    <td>Tersedia</td>
                                </tr>
                            </tbody>
                        </table>

                        <p v-if="motors.filter(item => item.status === 'available').length === 0">
                            Belum ada motor yang tersedia.
                        </p>
                    </div>
                </section>

                <section class="card request-section">
                    <h2>Ajukan Sewa Motor</h2>

                    <form @submit.prevent="submitRentalRequest">
                        <label>Pilih Motor</label>
                        <select v-model="rentalForm.motor_id" required>
                            <option value="">-- Pilih Motor --</option>
                            <option
                                v-for="motor in motors.filter(item => item.status === 'available')"
                                :key="motor.id"
                                :value="motor.id"
                            >
                                {{ motor.name }} - {{ formatPrice(motor.price_per_day) }}
                            </option>
                        </select>

                        <label>Tanggal Mulai</label>
                        <input
                            v-model="rentalForm.start_date"
                            type="date"
                            :min="today()"
                            required
                        />

                        <label>Tanggal Selesai</label>
                        <input
                            v-model="rentalForm.end_date"
                            type="date"
                            :min="rentalForm.start_date || today()"
                            required
                        />

                        <button type="submit">
                            Kirim Pengajuan
                        </button>
                    </form>
                </section>

                <section class="card request-section">
                    <h2>Pengajuan Saya</h2>

                    <button
                        class="secondary-button refresh-button"
                        @click="loadMyRequests"
                    >
                        Muat Ulang
                    </button>

                    <p v-if="rentalRequests.length === 0">
                        Anda belum memiliki pengajuan sewa.
                    </p>

                    <div v-else class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Motor</th>
                                    <th>Tanggal Mulai</th>
                                    <th>Tanggal Selesai</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="request in rentalRequests"
                                    :key="request.id"
                                >
                                    <td>{{ request.motor?.name }}</td>
                                    <td>{{ request.start_date }}</td>
                                    <td>{{ request.end_date }}</td>
                                    <td>{{ formatStatus(request.status) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </section>
    </main>
</template>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    color: #1f2937;
    background: #f3f4f6;
}

button,
input,
select {
    font: inherit;
}

.container {
    min-height: 100vh;
    padding: 28px;
}

.login-card {
    width: 100%;
    max-width: 400px;
    margin: 10vh auto;
    padding: 32px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 16px #00000012;
}

.login-card h1 {
    text-align: center;
}

.subtitle {
    margin-bottom: 24px;
    color: #6b7280;
    text-align: center;
}

label {
    display: block;
    margin: 16px 0 8px;
    font-weight: bold;
}

input,
select {
    width: 100%;
    padding: 11px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: white;
}

button {
    padding: 10px 14px;
    border: none;
    border-radius: 6px;
    background: #2563eb;
    color: white;
    cursor: pointer;
}

form > button {
    width: 100%;
    margin-top: 20px;
}

button:disabled {
    opacity: 0.6;
    cursor: wait;
}

.dashboard {
    max-width: 1400px;
    margin: 0 auto;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    padding: 24px;
    background: white;
    border-radius: 12px;
}

.topbar h1 {
    margin-bottom: 8px;
}

.topbar p {
    margin: 0 0 8px;
    color: #6b7280;
}

.role-label {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 12px;
    font-weight: bold;
}

.logout-button {
    background: #374151;
}

.content {
    display: grid;
    grid-template-columns: minmax(280px, 340px) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}

.card {
    min-width: 0;
    margin-bottom: 24px;
    padding: 24px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 16px #00000008;
}

.card h2 {
    font-size: 20px;
}

.secondary-button {
    background: #6b7280;
}

.refresh-button {
    margin-bottom: 16px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

th,
td {
    padding: 12px 10px;
    border-bottom: 1px solid #e5e7eb;
    white-space: nowrap;
}

th {
    background: #f9fafb;
}

.muted {
    color: #6b7280;
    font-size: 13px;
}

.actions {
    display: flex;
    gap: 8px;
}

.edit-button {
    background: #d97706;
}

.delete-button {
    background: #dc2626;
}

.approve-button {
    background: #15803d;
}

.error {
    color: #dc2626;
}

.success {
    color: #15803d;
}

.message {
    margin: 12px 0;
}

.request-section {
    margin-top: 24px;
}

@media (max-width: 900px) {
    .content {
        grid-template-columns: 1fr;
    }

    .container {
        padding: 16px;
    }

    .topbar {
        padding: 18px;
    }
}
</style>
