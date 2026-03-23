<script setup>
import { ref, onMounted, computed, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, User, Phone, CheckCircle2, XCircle, Loader2, ShieldCheck, Mail, KeyRound } from "lucide-vue-next";
import api from '@/services/api';

const staffs = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');
const roleFilter = ref('');

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);

const currentStaff = ref(null);

const form = ref({
    name: '',
    email: '',
    password: '',
    role: '',
    phone: '',
    address: '',
    is_active: true,
    menus: []
});

const availableMenus = [
    { value: 'dashboard', label: 'Dashboard' },
    { value: 'doctors', label: 'Manajemen Dokter' },
    { value: 'doctor-schedules', label: 'Jadwal Praktek' },
    { value: 'nurses', label: 'Manajemen Perawat' },
    { value: 'staff', label: 'Manajemen Kasir & Staff' },
    { value: 'patients', label: 'Manajemen Pasien' },
    { value: 'appointments', label: 'Appointment & Antrian' },
    { value: 'medical-records', label: 'Rekam Medis (EMR)' },
    { value: 'pharmacy', label: 'Farmasi & Inventory Obat' },
    { value: 'billing', label: 'Billing & Keuangan' },
    { value: 'reports', label: 'Laporan & Analitik' },
    { value: 'audit', label: 'Monitoring & Audit' },
];

const resetForm = () => {
    form.value = {
        name: '',
        email: '',
        password: '',
        role: '',
        phone: '',
        address: '',
        is_active: true,
        menus: []
    };
};

const fetchStaffs = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/staff?page=${page}&search=${searchQuery.value}`;
        if (roleFilter.value && roleFilter.value !== 'all') {
            url += `&role=${roleFilter.value}`;
        }
        const response = await api.get(url);
        staffs.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data staff:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar staff dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchStaffs());

const handleSearch = () => {
    fetchStaffs(1);
};

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (staff) => {
    currentStaff.value = staff;
    form.value = { 
        name: staff.name || '',
        email: staff.email || '',
        password: '', // Leave empty unless changing
        role: staff.role || '',
        phone: staff.phone || '',
        address: staff.address || '',
        is_active: staff.is_active,
        menus: staff.menus ? staff.menus.map(m => m.menu_path) : []
    };
    showEditModal.value = true;
};

const openDeleteModal = (staff) => {
    currentStaff.value = staff;
    showDeleteModal.value = true;
};

const openDetailModal = (staff) => {
    currentStaff.value = staff;
    showDetailModal.value = true;
};

const toggleMenu = (menuValue) => {
    const index = form.value.menus.indexOf(menuValue);
    if (index > -1) {
        form.value.menus.splice(index, 1);
    } else {
        form.value.menus.push(menuValue);
    }
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/staff', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Akun pengguna berhasil ditambahkan.');
        fetchStaffs(1);
    } catch (error) {
        showNotification('error', 'Gagal Tambah', error.response?.data?.message || 'Mohon periksa kembali isian formulir.');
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
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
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

const getRoleLabel = (role) => {
    const roles = {
        'admin_rs': 'Admin',
        'kasir': 'Kasir',
        'farmasi': 'Farmasi',
        'nurse': 'Perawat'
    };
    return roles[role] || role;
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'name',
        header: 'Pengguna',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-indigo-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800' }, row.original.name),
                h('p', { class: 'text-xs text-slate-500' }, row.original.email)
            ])
        ])
    },
    {
        accessorKey: 'role',
        header: 'Role Utama',
        cell: ({ row }) => h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-slate-100 text-slate-700 border border-slate-200' }, [
            h(ShieldCheck, { class: 'h-3 w-3' }),
            ` ${getRoleLabel(row.original.role).toUpperCase()}`
        ])
    },
    {
        accessorKey: 'menus',
        header: 'Akses Menu (RBAC)',
        cell: ({ row }) => {
            const menuCount = row.original.menus ? row.original.menus.length : 0;
            return h('div', { class: 'flex items-center gap-1.5 text-xs font-bold text-slate-600' }, [
                h('span', { class: 'bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full text-[10px]' }, `${menuCount} Menu`)
            ]);
        }
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => row.original.is_active
            ? h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-teal-50 text-teal-700 border border-teal-200' }, [
                h(CheckCircle2, { class: 'h-3.5 w-3.5' }), ' Aktif'
            ])
            : h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-red-50 text-red-700 border border-red-200' }, [
                h(XCircle, { class: 'h-3.5 w-3.5' }), ' Nonaktif'
            ])
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openDetailModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50 h-8 px-2' }, () => h(Eye, { class: 'h-4 w-4' })),
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openEditModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-amber-600 hover:bg-amber-50 h-8 px-2' }, () => h(Edit, { class: 'h-4 w-4' })),
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openDeleteModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-red-600 hover:bg-red-50 h-8 px-2' }, () => h(Trash2, { class: 'h-4 w-4' }))
        ])
    }
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Manajemen Kasir & Staff' },
        { label: 'Daftar User' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Manajemen User</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola akun, role, dan hak akses (RBAC) untuk kasir dan staff rumah sakit.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari nama staff..." 
                class="w-64 bg-white rounded-none border-slate-300"
             />
          </div>
          <Select :model-value="roleFilter" @update:model-value="val => { roleFilter = val; handleSearch(); }">
            <SelectTrigger class="w-[180px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Semua Role" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Role</SelectItem>
              <SelectItem value="admin_rs">Admin</SelectItem>
              <SelectItem value="kasir">Kasir</SelectItem>
              <SelectItem value="farmasi">Farmasi</SelectItem>
              <SelectItem value="nurse">Perawat</SelectItem>
            </SelectContent>
          </Select>
          <Button @click="openCreateModal" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Tambah User
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="staffs"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchStaffs"
        />
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-indigo-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <ShieldCheck class="h-5 w-5 text-indigo-600" /> Tambah User & Hak Akses
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Buat akun baru dan tentukan role beserta menu yang dapat diakses (RBAC).</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Info Akun Dasar -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Informasi Akun</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap</Label>
                        <Input v-model="form.name" placeholder="John Doe" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Role Utama</Label>
                        <Select :model-value="form.role" @update:model-value="val => form.role = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                                <SelectValue placeholder="Pilih Role" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="admin_rs">Admin</SelectItem>
                                <SelectItem value="kasir">Kasir</SelectItem>
                                <SelectItem value="farmasi">Farmasi</SelectItem>
                                <SelectItem value="nurse">Perawat</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Email (Untuk Login)</Label>
                        <Input v-model="form.email" type="email" placeholder="john@rs.com" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Password</Label>
                        <Input v-model="form.password" type="password" placeholder="Minimal 8 karakter" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon (Opsional)</Label>
                        <Input v-model="form.phone" placeholder="08123456789" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
                    </div>
                </div>

                <!-- Role & Permission -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Hak Akses Menu (RBAC)</h3>
                    <p class="text-xs text-slate-500 mb-2">Pilih menu apa saja yang akan muncul di sidebar akun ini.</p>
                    
                    <div class="space-y-3 bg-slate-50 p-4 border border-slate-200 h-[280px] overflow-y-auto">
                        <div v-for="menu in availableMenus" :key="menu.value" class="flex items-center space-x-3 bg-white p-2 border border-slate-100">
                            <input 
                                type="checkbox" 
                                :id="'menu-' + menu.value" 
                                :checked="form.menus.includes(menu.value)"
                                @change="toggleMenu(menu.value)"
                                class="rounded-none border-slate-300 text-indigo-600 focus:ring-indigo-600 w-4 h-4"
                            >
                            <label :for="'menu-' + menu.value" class="text-sm font-bold text-slate-700 cursor-pointer select-none w-full">
                                {{ menu.label }}
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit User & Hak Akses
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Perbarui informasi dan hak akses dari {{ currentStaff?.name }}</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Info Akun Dasar -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Informasi Akun</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap</Label>
                        <Input v-model="form.name" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Role Utama</Label>
                        <Select :model-value="form.role" @update:model-value="val => form.role = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                <SelectValue placeholder="Pilih Role" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="admin_rs">Admin</SelectItem>
                                <SelectItem value="kasir">Kasir</SelectItem>
                                <SelectItem value="farmasi">Farmasi</SelectItem>
                                <SelectItem value="nurse">Perawat</SelectItem>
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
                        <p class="text-[10px] text-amber-600 font-bold uppercase tracking-wider mt-1">Isi hanya jika ingin mengubah password user ini.</p>
                    </div>
                    <div class="space-y-2 mt-4">
                        <div class="flex items-center gap-2 bg-slate-50 p-3 border border-slate-200">
                            <input type="checkbox" id="edit_is_active" v-model="form.is_active" class="rounded-none border-slate-300 text-amber-600 focus:ring-amber-600 w-4 h-4">
                            <Label for="edit_is_active" class="text-sm font-bold text-slate-700 cursor-pointer">Status Akun Aktif</Label>
                        </div>
                    </div>
                </div>

                <!-- Role & Permission -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Hak Akses Menu (RBAC)</h3>
                    <p class="text-xs text-slate-500 mb-2">Pilih menu apa saja yang dapat diakses.</p>
                    
                    <div class="space-y-2 bg-slate-50 p-4 border border-slate-200 h-[280px] overflow-y-auto">
                        <div v-for="menu in availableMenus" :key="menu.value" class="flex items-center space-x-3 bg-white p-2 border border-slate-100">
                            <input 
                                type="checkbox" 
                                :id="'edit-menu-' + menu.value" 
                                :checked="form.menus.includes(menu.value)"
                                @change="toggleMenu(menu.value)"
                                class="rounded-none border-slate-300 text-amber-600 focus:ring-amber-600 w-4 h-4"
                            >
                            <label :for="'edit-menu-' + menu.value" class="text-sm font-bold text-slate-700 cursor-pointer select-none w-full">
                                {{ menu.label }}
                            </label>
                        </div>
                    </div>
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

    <!-- Delete Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[425px] rounded-none p-0 overflow-hidden border-t-4 border-t-red-500">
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
                <span v-else>Ya, Hapus Data</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Detail Modal -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[600px] rounded-none p-0 overflow-hidden border-t-4 border-t-blue-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
            <div class="h-16 w-16 bg-blue-100 flex items-center justify-center shrink-0 border border-blue-200">
                <ShieldCheck class="h-8 w-8 text-blue-600" />
            </div>
            <div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">{{ currentStaff?.name }}</DialogTitle>
                <div class="flex flex-wrap gap-2 mt-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-slate-200 text-slate-700">
                        {{ currentStaff ? getRoleLabel(currentStaff.role).toUpperCase() : '' }}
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
        
        <div class="p-6">
            <div class="grid grid-cols-2 gap-y-6 gap-x-4 mb-6 pb-6 border-b border-slate-100">
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Mail class="h-3 w-3" /> Email</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentStaff?.email }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Phone class="h-3 w-3" /> Telepon</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentStaff?.phone || '-' }}</p>
                </div>
            </div>

            <div class="space-y-3">
                <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Akses Menu ({{ currentStaff?.menus?.length || 0 }})</p>
                <div class="flex flex-wrap gap-2">
                    <span v-for="menu in currentStaff?.menus" :key="menu.id" class="px-3 py-1 bg-indigo-50 border border-indigo-100 text-indigo-700 text-xs font-bold rounded-full">
                        {{ availableMenus.find(m => m.value === menu.menu_path)?.label || menu.menu_path }}
                    </span>
                    <span v-if="!currentStaff?.menus?.length" class="text-sm text-slate-500 italic">Belum ada akses menu yang diberikan.</span>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-xs font-bold">Tutup</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Notification Modal -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden" :class="notification.type === 'success' ? 'border-t-4 border-t-teal-500' : 'border-t-4 border-t-red-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="notification.type === 'success' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-red-50 text-red-500 border-red-100'">
                <CheckCircle2 v-if="notification.type === 'success'" class="h-8 w-8" />
                <XCircle v-else class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ notification.title }}</DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                {{ notification.message }}
            </DialogDescription>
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
