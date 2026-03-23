<script setup>
import { ref, onMounted, computed } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from "@/components/ui/dialog";
import {
    Plus, Edit, Trash2, Eye, User, Phone, CheckCircle2, XCircle, Loader2,
    ShieldCheck, Mail, KeyRound, Users, Info
} from "lucide-vue-next";
import api from '@/services/api';

const staffs     = ref([]);
const isLoading  = ref(true);
const isSubmitting = ref(false);

const pagination = ref({ currentPage: 1, lastPage: 1, total: 0, perPage: 10 });
const searchQuery = ref('');
const roleFilter  = ref('');

// Notification
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modal state
const showCreateModal = ref(false);
const showEditModal   = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);
const currentStaff    = ref(null);

const form = ref({
    name: '', email: '', password: '', role: '',
    phone: '', address: '', is_active: true, menus: []
});

// All admin_rs menus available to assign
const availableMenus = [
    { value: 'doctors',         label: 'Manajemen Dokter' },
    { value: 'doctor-schedules',label: 'Jadwal Praktek' },
    { value: 'nurses',          label: 'Manajemen Perawat' },
    { value: 'staff',           label: 'Manajemen Kasir & Staff' },
    { value: 'patients',        label: 'Manajemen Pasien' },
    { value: 'appointments',    label: 'Appointment & Antrian' },
    { value: 'medical-records', label: 'Rekam Medis (EMR)' },
    { value: 'pharmacy',        label: 'Farmasi & Inventory Obat' },
    { value: 'billing',         label: 'Billing & Keuangan' },
    { value: 'reports',         label: 'Laporan & Analitik' },
    { value: 'audit',           label: 'Monitoring & Audit' },
];

const resetForm = () => {
    form.value = {
        name: '', email: '', password: '', role: '',
        phone: '', address: '', is_active: true, menus: []
    };
};

// Show menu picker only for admin_rs role
const showMenuPicker = computed(() => form.value.role === 'admin_rs');

const getRoleLabel = (role) => {
    const roles = { 'admin_rs': 'Admin RS', 'kasir': 'Kasir', 'farmasi': 'Farmasi' };
    return roles[role] || role;
};

const getRoleColor = (role) => {
    const colors = {
        'admin_rs': 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'kasir':    'bg-amber-50 text-amber-700 border-amber-200',
        'farmasi':  'bg-teal-50 text-teal-700 border-teal-200',
    };
    return colors[role] || 'bg-slate-100 text-slate-700 border-slate-200';
};

const fetchStaffs = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/staff?page=${page}&search=${searchQuery.value}`;
        if (roleFilter.value && roleFilter.value !== 'all') url += `&role=${roleFilter.value}`;
        const response = await api.get(url);
        staffs.value   = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage:    response.data.last_page,
            total:       response.data.total,
            perPage:     response.data.per_page
        };
    } catch (error) {
        console.error('Gagal memuat data staff:', error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar staff.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchStaffs());

const handleSearch = () => fetchStaffs(1);

const openCreateModal = () => { resetForm(); showCreateModal.value = true; };

const openEditModal = (staff) => {
    currentStaff.value = staff;
    form.value = {
        name:      staff.name      || '',
        email:     staff.email     || '',
        password:  '',
        role:      staff.role      || '',
        phone:     staff.phone     || '',
        address:   staff.address   || '',
        is_active: staff.is_active,
        menus:     staff.menus ? staff.menus.map(m => m.menu_path) : []
    };
    showEditModal.value = true;
};

const openDeleteModal = (staff) => { currentStaff.value = staff; showDeleteModal.value = true; };
const openDetailModal = (staff) => { currentStaff.value = staff; showDetailModal.value = true; };

const toggleMenu = (menuValue) => {
    const idx = form.value.menus.indexOf(menuValue);
    if (idx > -1) form.value.menus.splice(idx, 1);
    else          form.value.menus.push(menuValue);
};

const submitCreate = async () => {
    if (!form.value.name || !form.value.email || !form.value.password || !form.value.role) {
        showNotification('error', 'Validasi Gagal', 'Nama, Email, Password, dan Role wajib diisi.');
        return;
    }
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/staff', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', `Akun ${getRoleLabel(form.value.role)} berhasil dibuat.`);
        fetchStaffs(1);
    } catch (error) {
        const errData = error.response?.data;
        let errMsg = 'Mohon periksa kembali isian formulir.';
        if (errData?.errors) {
            const first = Object.keys(errData.errors)[0];
            errMsg = errData.errors[first][0];
        } else if (errData?.message) {
            errMsg = errData.message;
        }
        showNotification('error', 'Gagal Tambah', errMsg);
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/staff/${currentStaff.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data pengguna berhasil diperbarui.');
        fetchStaffs(pagination.value.currentPage);
    } catch (error) {
        const errData = error.response?.data;
        let errMsg = 'Ada masalah saat menghubungi server.';
        if (errData?.errors) {
            const first = Object.keys(errData.errors)[0];
            errMsg = errData.errors[first][0];
        } else if (errData?.message) {
            errMsg = errData.message;
        }
        showNotification('error', 'Gagal Edit', errMsg);
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/staff/${currentStaff.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Pengguna telah dihapus dari sistem.');
        fetchStaffs(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[{ label: 'Manajemen Kasir & Staff' }, { label: 'Daftar User' }]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Manajemen User</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola akun dan hak akses untuk Admin, Kasir, dan Farmasi rumah sakit.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <Input
            v-model="searchQuery"
            @keyup.enter="handleSearch"
            placeholder="Cari nama / email..."
            class="w-64 bg-white rounded-none border-slate-300"
          />
          <Select :model-value="roleFilter" @update:model-value="val => { roleFilter = val; handleSearch(); }">
            <SelectTrigger class="w-[160px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Semua Role" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Role</SelectItem>
              <SelectItem value="admin_rs">Admin RS</SelectItem>
              <SelectItem value="kasir">Kasir</SelectItem>
              <SelectItem value="farmasi">Farmasi</SelectItem>
            </SelectContent>
          </Select>
          <Button @click="openCreateModal" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Tambah User
          </Button>
        </div>
      </div>

      <!-- Table Area -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <!-- Loading -->
        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
          <Loader2 class="h-8 w-8 animate-spin text-indigo-600 mb-4" />
          <p class="text-sm font-bold text-slate-500 uppercase tracking-widest">Memuat data pengguna...</p>
        </div>

        <!-- Empty -->
        <div v-else-if="staffs.length === 0" class="flex flex-col items-center justify-center py-20 text-center">
          <Users class="h-12 w-12 text-slate-300 mb-3" />
          <h3 class="text-lg font-black text-slate-700 uppercase tracking-tight">Tidak ada pengguna</h3>
          <p class="text-sm text-slate-500 mt-1">{{ roleFilter && roleFilter !== 'all' ? 'Tidak ada pengguna dengan role tersebut.' : 'Belum ada akun yang terdaftar.' }}</p>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200">
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Pengguna</th>
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Role</th>
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Akses Menu</th>
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Status</th>
                <th class="text-right px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="staff in staffs" :key="staff.id" class="hover:bg-slate-50 transition-colors">
                <!-- User Info -->
                <td class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <div class="h-9 w-9 bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0">
                      <User class="h-4 w-4 text-indigo-600" />
                    </div>
                    <div>
                      <p class="font-black text-slate-800 text-xs uppercase tracking-wide">{{ staff.name }}</p>
                      <p class="text-[11px] text-slate-500 font-medium flex items-center gap-1">
                        <Mail class="h-2.5 w-2.5" />{{ staff.email }}
                      </p>
                      <p v-if="staff.phone" class="text-[11px] text-slate-400 font-medium flex items-center gap-1">
                        <Phone class="h-2.5 w-2.5" />{{ staff.phone }}
                      </p>
                    </div>
                  </div>
                </td>

                <!-- Role Badge -->
                <td class="px-4 py-3">
                  <span :class="`inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest border ${getRoleColor(staff.role)}`">
                    <ShieldCheck class="h-3 w-3" />
                    {{ getRoleLabel(staff.role) }}
                  </span>
                </td>

                <!-- Menu Access -->
                <td class="px-4 py-3">
                  <template v-if="staff.role === 'admin_rs'">
                    <span class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-black bg-indigo-100 text-indigo-700 border border-indigo-200">
                      <ShieldCheck class="h-3 w-3" /> {{ staff.menus?.length || 0 }} Menu
                    </span>
                  </template>
                  <template v-else>
                    <span class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-bold bg-slate-100 text-slate-500 border border-slate-200 italic">
                      Panel Khusus
                    </span>
                  </template>
                </td>

                <!-- Status -->
                <td class="px-4 py-3">
                  <span v-if="staff.is_active" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-teal-50 text-teal-700 border border-teal-200">
                    <CheckCircle2 class="h-3 w-3" /> Aktif
                  </span>
                  <span v-else class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-red-50 text-red-700 border border-red-200">
                    <XCircle class="h-3 w-3" /> Nonaktif
                  </span>
                </td>

                <!-- Actions -->
                <td class="px-4 py-3">
                  <div class="flex items-center justify-end gap-1">
                    <Button variant="outline" size="sm" @click="openDetailModal(staff)" class="rounded-none border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50 h-7 w-7 p-0"><Eye class="h-4 w-4" /></Button>
                    <Button variant="outline" size="sm" @click="openEditModal(staff)" class="rounded-none border-slate-200 text-slate-600 hover:text-amber-600 hover:bg-amber-50 h-7 w-7 p-0"><Edit class="h-4 w-4" /></Button>
                    <Button variant="outline" size="sm" @click="openDeleteModal(staff)" class="rounded-none border-slate-200 text-slate-600 hover:text-red-600 hover:bg-red-50 h-7 w-7 p-0"><Trash2 class="h-4 w-4" /></Button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Pagination -->
          <div class="flex items-center justify-between px-4 py-3 border-t border-slate-100">
            <p class="text-xs text-slate-500 font-medium">
              Menampilkan {{ ((pagination.currentPage - 1) * pagination.perPage) + 1 }}–{{ Math.min(pagination.currentPage * pagination.perPage, pagination.total) }} dari {{ pagination.total }} pengguna
            </p>
            <div class="flex items-center gap-2">
              <Button variant="outline" size="sm" :disabled="pagination.currentPage <= 1" @click="fetchStaffs(pagination.currentPage - 1)" class="rounded-none h-8 text-xs font-bold uppercase tracking-widest">Sebelumnya</Button>
              <span class="text-xs font-bold text-slate-600 px-2">{{ pagination.currentPage }} / {{ pagination.lastPage }}</span>
              <Button variant="outline" size="sm" :disabled="pagination.currentPage >= pagination.lastPage" @click="fetchStaffs(pagination.currentPage + 1)" class="rounded-none h-8 text-xs font-bold uppercase tracking-widest">Selanjutnya</Button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════════════╗ CREATE MODAL ╔══════════════════ -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[820px] rounded-none p-0 overflow-hidden border-t-4 border-t-indigo-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
          <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
            <ShieldCheck class="h-5 w-5 text-indigo-600" /> Tambah User & Hak Akses
          </DialogTitle>
          <DialogDescription class="text-slate-500 mt-1 font-medium">Buat akun baru (Admin, Kasir, atau Farmasi) dengan role dan hak akses yang sesuai.</DialogDescription>
        </div>

        <div class="p-6 max-h-[62vh] overflow-y-auto">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Left: Account Info -->
            <div class="space-y-4">
              <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2">Informasi Akun</h3>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap *</Label>
                <Input v-model="form.name" placeholder="John Doe" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
              </div>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Role *</Label>
                <Select :model-value="form.role" @update:model-value="val => { form.role = val; form.menus = []; }">
                  <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                    <SelectValue placeholder="Pilih Role" />
                  </SelectTrigger>
                  <SelectContent class="rounded-none">
                    <SelectItem value="admin_rs">Admin RS (dapat pilih menu)</SelectItem>
                    <SelectItem value="kasir">Kasir (panel kasir khusus)</SelectItem>
                    <SelectItem value="farmasi">Farmasi (panel farmasi khusus)</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Email (Login) *</Label>
                <Input v-model="form.email" type="email" placeholder="user@rs.com" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
              </div>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Password *</Label>
                <Input v-model="form.password" type="password" placeholder="Min. 8 karakter" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
              </div>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon</Label>
                <Input v-model="form.phone" placeholder="08123456789" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
              </div>
            </div>

            <!-- Right: Menu Access OR Info -->
            <div class="space-y-4">
              <!-- Admin RS → show menu picker -->
              <template v-if="showMenuPicker">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2">Hak Akses Menu (RBAC)</h3>
                <p class="text-xs text-slate-500">Pilih menu yang tampil di sidebar akun Admin ini. Dashboard selalu aktif.</p>
                <div class="space-y-2 bg-slate-50 p-4 border border-slate-200 max-h-[280px] overflow-y-auto">
                  <div v-for="menu in availableMenus" :key="menu.value" class="flex items-center space-x-3 bg-white p-2.5 border border-slate-100 hover:border-indigo-200 transition-colors">
                    <input
                      type="checkbox"
                      :id="'create-menu-' + menu.value"
                      :checked="form.menus.includes(menu.value)"
                      @change="toggleMenu(menu.value)"
                      class="border-slate-300 text-indigo-600 focus:ring-indigo-600 w-4 h-4"
                    />
                    <label :for="'create-menu-' + menu.value" class="text-sm font-bold text-slate-700 cursor-pointer select-none w-full">
                      {{ menu.label }}
                    </label>
                  </div>
                </div>
                <p class="text-[11px] text-indigo-700 font-bold bg-indigo-50 border border-indigo-200 px-3 py-2">
                  ✓ Dashboard otomatis tersedia untuk semua Admin.
                </p>
              </template>

              <!-- Kasir / Farmasi → info panel -->
              <template v-else-if="form.role === 'kasir' || form.role === 'farmasi'">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2">Hak Akses Menu</h3>
                <div class="bg-amber-50 border border-amber-200 p-4 space-y-2">
                  <div class="flex items-start gap-2">
                    <Info class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" />
                    <div>
                      <p class="text-sm font-black text-amber-800 uppercase tracking-wide">Panel Dedicated</p>
                      <p class="text-xs text-amber-700 font-medium mt-1">
                        Role <strong>{{ getRoleLabel(form.role) }}</strong> memiliki panel akses tersendiri.
                        Saat login, akun ini akan diarahkan langsung ke panel
                        <strong>{{ form.role === 'kasir' ? 'Admin Hospital' : 'Farmasi' }}</strong>
                        sesuai dengan menu yang sudah ditentukan oleh sistem.
                      </p>
                      <p class="text-xs text-amber-600 font-bold mt-2 uppercase tracking-wide">
                        Tidak perlu konfigurasi menu manual.
                      </p>
                    </div>
                  </div>
                </div>
              </template>

              <!-- No role selected -->
              <template v-else>
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2">Hak Akses Menu</h3>
                <div class="bg-slate-100 border border-slate-200 p-6 text-center">
                  <ShieldCheck class="h-10 w-10 text-slate-300 mx-auto mb-2" />
                  <p class="text-sm font-bold text-slate-500">Pilih role terlebih dahulu untuk mengatur hak akses.</p>
                </div>
              </template>
            </div>
          </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
          <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
          <Button @click="submitCreate" :disabled="isSubmitting" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
            <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
            <span v-else>Simpan Akun</span>
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- ═══════════════╗ EDIT MODAL ╔══════════════════ -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[820px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
          <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
            <Edit class="h-5 w-5 text-amber-600" /> Edit User & Hak Akses
          </DialogTitle>
          <DialogDescription class="text-slate-500 mt-1 font-medium">Perbarui informasi akun dan hak akses {{ currentStaff?.name }}</DialogDescription>
        </div>

        <div class="p-6 max-h-[62vh] overflow-y-auto">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Left: Account Info -->
            <div class="space-y-4">
              <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2">Informasi Akun</h3>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap</Label>
                <Input v-model="form.name" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
              </div>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Role</Label>
                <Select :model-value="form.role" @update:model-value="val => { form.role = val; form.menus = []; }">
                  <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                    <SelectValue placeholder="Pilih Role" />
                  </SelectTrigger>
                  <SelectContent class="rounded-none">
                    <SelectItem value="admin_rs">Admin RS</SelectItem>
                    <SelectItem value="kasir">Kasir</SelectItem>
                    <SelectItem value="farmasi">Farmasi</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Email</Label>
                <Input v-model="form.email" type="email" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
              </div>
              <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1">
                  <KeyRound class="h-3 w-3" /> Reset Password
                </Label>
                <Input v-model="form.password" type="password" placeholder="Kosongkan jika tidak diubah" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                <p class="text-[10px] text-amber-600 font-bold uppercase tracking-wider">Isi hanya jika ingin mengubah password.</p>
              </div>
              <div class="flex items-center gap-2 bg-slate-50 p-3 border border-slate-200">
                <input type="checkbox" id="edit_is_active" v-model="form.is_active" class="border-slate-300 text-amber-600 focus:ring-amber-600 w-4 h-4" />
                <Label for="edit_is_active" class="text-sm font-bold text-slate-700 cursor-pointer">Status Akun Aktif</Label>
              </div>
            </div>

            <!-- Right: Menu Picker or Info -->
            <div class="space-y-4">
              <template v-if="showMenuPicker">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2">Hak Akses Menu (RBAC)</h3>
                <p class="text-xs text-slate-500">Centang menu yang ingin diaktifkan untuk akun ini.</p>
                <div class="space-y-2 bg-slate-50 p-4 border border-slate-200 max-h-[280px] overflow-y-auto">
                  <div v-for="menu in availableMenus" :key="menu.value" class="flex items-center space-x-3 bg-white p-2.5 border border-slate-100 hover:border-amber-200 transition-colors">
                    <input
                      type="checkbox"
                      :id="'edit-menu-' + menu.value"
                      :checked="form.menus.includes(menu.value)"
                      @change="toggleMenu(menu.value)"
                      class="border-slate-300 text-amber-600 focus:ring-amber-600 w-4 h-4"
                    />
                    <label :for="'edit-menu-' + menu.value" class="text-sm font-bold text-slate-700 cursor-pointer select-none w-full">{{ menu.label }}</label>
                  </div>
                </div>
              </template>

              <template v-else-if="form.role === 'kasir' || form.role === 'farmasi'">
                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2">Hak Akses Menu</h3>
                <div class="bg-amber-50 border border-amber-200 p-4 space-y-2">
                  <div class="flex items-start gap-2">
                    <Info class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" />
                    <div>
                      <p class="text-sm font-black text-amber-800 uppercase tracking-wide">Panel Dedicated</p>
                      <p class="text-xs text-amber-700 font-medium mt-1">
                        Role <strong>{{ getRoleLabel(form.role) }}</strong> menggunakan panel akses tersendiri.
                        Tidak perlu konfigurasi menu manual.
                      </p>
                    </div>
                  </div>
                </div>
              </template>
            </div>
          </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
          <Button variant="outline" @click="showEditModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
          <Button @click="submitEdit" :disabled="isSubmitting" class="bg-amber-500 hover:bg-amber-600 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
            <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
            <span v-else>Simpan Perubahan</span>
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- ═══════════════╗ DELETE MODAL ╔══════════════════ -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[420px] rounded-none p-0 overflow-hidden border-t-4 border-t-red-500">
        <div class="p-6 text-center space-y-4">
          <div class="w-16 h-16 bg-red-50 rounded-full flex items-center justify-center mx-auto">
            <Trash2 class="h-8 w-8 text-red-500" />
          </div>
          <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Hapus User?</DialogTitle>
          <DialogDescription class="text-slate-500 font-medium">
            Tindakan ini tidak dapat dibatalkan. Akun <strong class="text-slate-800">{{ currentStaff?.name }}</strong> akan dihapus permanen.
          </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
          <Button variant="outline" @click="showDeleteModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Batal</Button>
          <Button @click="submitDelete" :disabled="isSubmitting" class="bg-red-600 hover:bg-red-700 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full">
            <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
            <span v-else>Ya, Hapus</span>
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- ═══════════════╗ DETAIL MODAL ╔══════════════════ -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[580px] rounded-none p-0 overflow-hidden border-t-4 border-t-blue-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
          <div class="h-16 w-16 bg-blue-100 flex items-center justify-center shrink-0 border border-blue-200">
            <ShieldCheck class="h-8 w-8 text-blue-600" />
          </div>
          <div>
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">{{ currentStaff?.name }}</DialogTitle>
            <div class="flex flex-wrap gap-2 mt-2">
              <span :class="`inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest border ${getRoleColor(currentStaff?.role)}`">
                {{ getRoleLabel(currentStaff?.role) }}
              </span>
              <span v-if="currentStaff?.is_active" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-teal-100 text-teal-700">
                <CheckCircle2 class="h-3 w-3" /> AKTIF
              </span>
              <span v-else class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-red-100 text-red-700">
                <XCircle class="h-3 w-3" /> NONAKTIF
              </span>
            </div>
          </div>
        </div>

        <div class="p-6 space-y-6">
          <div class="grid grid-cols-2 gap-y-4 gap-x-4 pb-6 border-b border-slate-100">
            <div class="space-y-1">
              <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Mail class="h-3 w-3" /> Email</p>
              <p class="text-sm font-bold text-slate-800">{{ currentStaff?.email }}</p>
            </div>
            <div class="space-y-1">
              <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Phone class="h-3 w-3" /> Telepon</p>
              <p class="text-sm font-bold text-slate-800">{{ currentStaff?.phone || '-' }}</p>
            </div>
          </div>

          <!-- Menu access for admin_rs -->
          <div v-if="currentStaff?.role === 'admin_rs'" class="space-y-3">
            <p class="text-xs font-black text-slate-400 uppercase tracking-widest">
              Akses Menu ({{ currentStaff?.menus?.length || 0 }} dipilih)
            </p>
            <div class="flex flex-wrap gap-2">
              <span class="px-3 py-1 bg-slate-100 border border-slate-200 text-slate-600 text-xs font-bold">Dashboard (default)</span>
              <span v-for="menu in currentStaff?.menus" :key="menu.id" class="px-3 py-1 bg-indigo-50 border border-indigo-100 text-indigo-700 text-xs font-bold">
                {{ availableMenus.find(m => m.value === menu.menu_path)?.label || menu.menu_path }}
              </span>
              <span v-if="!currentStaff?.menus?.length" class="text-sm text-slate-500 italic">Dashboard saja (belum ada menu tambahan).</span>
            </div>
          </div>

          <!-- Info panel for kasir/farmasi -->
          <div v-else class="bg-amber-50 border border-amber-200 p-4">
            <div class="flex items-start gap-2">
              <Info class="h-5 w-5 text-amber-600 shrink-0" />
              <p class="text-sm text-amber-700 font-medium">
                Role <strong>{{ getRoleLabel(currentStaff?.role) }}</strong> menggunakan panel khusus.
                Saat login, akun ini diarahkan ke panel {{ currentStaff?.role === 'kasir' ? 'Admin Hospital' : 'Farmasi' }}.
              </p>
            </div>
          </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
          <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-xs font-bold">Tutup</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- ═══════════════╗ NOTIFICATION MODAL ╔══════════════════ -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden" :class="notification.type === 'success' ? 'border-t-4 border-t-teal-500' : 'border-t-4 border-t-red-500'">
        <div class="p-6 text-center space-y-4">
          <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="notification.type === 'success' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-red-50 text-red-500 border-red-100'">
            <CheckCircle2 v-if="notification.type === 'success'" class="h-8 w-8" />
            <XCircle v-else class="h-8 w-8" />
          </div>
          <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ notification.title }}</DialogTitle>
          <DialogDescription class="text-slate-600 font-medium">{{ notification.message }}</DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
          <Button @click="notification.show = false" class="w-full rounded-none font-bold uppercase tracking-widest text-xs" :class="notification.type === 'success' ? 'bg-teal-600 hover:bg-teal-700 text-white' : 'bg-red-600 hover:bg-red-700 text-white'">
            Tutup
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </DashboardLayout>
</template>
