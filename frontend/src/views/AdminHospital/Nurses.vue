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
import { Plus, Edit, Trash2, Eye, User, Phone, BriefcaseMedical, CheckCircle2, XCircle, Loader2, Clock } from "lucide-vue-next";
import api from '@/services/api';

const nurses = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');
const shiftFilter = ref('');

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

const currentNurse = ref(null);

const form = ref({
    name: '',
    email: '',
    password: '',
    str_number: '',
    sip_number: '',
    phone: '',
    address: '',
    poly_assigned: '',
    shift: '',
    is_active: true,
});

const resetForm = () => {
    form.value = {
        name: '',
        email: '',
        password: '',
        str_number: '',
        sip_number: '',
        phone: '',
        address: '',
        poly_assigned: '',
        shift: '',
        is_active: true,
    };
};

const fetchNurses = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/nurses?page=${page}&search=${searchQuery.value}`;
        if (shiftFilter.value && shiftFilter.value !== 'all') {
            url += `&shift=${shiftFilter.value}`;
        }
        const response = await api.get(url);
        nurses.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data perawat:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar perawat dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchNurses());

const handleSearch = () => {
    fetchNurses(1);
};

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (nurse) => {
    currentNurse.value = nurse;
    form.value = { 
        name: nurse.name || '',
        email: nurse.email || '',
        password: '', // Leave empty unless changing
        str_number: nurse.str_number || '',
        sip_number: nurse.sip_number || '',
        phone: nurse.phone || '',
        address: nurse.address || '',
        poly_assigned: nurse.poly_assigned || '',
        shift: nurse.shift || '',
        is_active: nurse.is_active,
    };
    showEditModal.value = true;
};

const openDeleteModal = (nurse) => {
    currentNurse.value = nurse;
    showDeleteModal.value = true;
};

const openDetailModal = (nurse) => {
    currentNurse.value = nurse;
    showDetailModal.value = true;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/nurses', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Data Perawat berhasil ditambahkan.');
        fetchNurses(1);
    } catch (error) {
        showNotification('error', 'Gagal Tambah', error.response?.data?.message || 'Mohon periksa kembali isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/nurses/${currentNurse.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data perawat berhasil diperbarui.');
        fetchNurses(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/nurses/${currentNurse.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Perawat telah dihapus dari sistem.');
        fetchNurses(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'name',
        header: 'Nama Perawat',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-teal-50 border border-teal-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-teal-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800' }, row.original.name),
                h('p', { class: 'text-xs text-slate-500' }, row.original.email)
            ])
        ])
    },
    {
        accessorKey: 'poly_assigned',
        header: 'Penugasan Ruangan/Poli',
        cell: ({ row }) => h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-slate-100 text-slate-700 border border-slate-200' }, [
            h(BriefcaseMedical, { class: 'h-3 w-3' }),
            ` ${row.original.poly_assigned || '-'}`
        ])
    },
    {
        accessorKey: 'shift',
        header: 'Shift Kerja',
        cell: ({ row }) => h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-blue-50 text-blue-700 border border-blue-200' }, [
            h(Clock, { class: 'h-3 w-3' }),
            ` ${row.original.shift ? row.original.shift.toUpperCase() : '-'}`
        ])
    },
    {
        accessorKey: 'phone',
        header: 'Kontak',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-1.5 text-sm text-slate-600' }, [
            h(Phone, { class: 'h-3.5 w-3.5' }),
            ` ${row.original.phone || '-'}`
        ])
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
        { label: 'Manajemen Perawat' },
        { label: 'Daftar Perawat' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Daftar Perawat</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola data, penugasan ruangan, dan shift kerja perawat.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari nama perawat..." 
                class="w-64 bg-white rounded-none border-slate-300"
             />
          </div>
          <Select v-model="shiftFilter" @update:modelValue="handleSearch">
            <SelectTrigger class="w-[180px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Pilih Shift" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Shift</SelectItem>
              <SelectItem value="pagi">Pagi</SelectItem>
              <SelectItem value="siang">Siang</SelectItem>
              <SelectItem value="malam">Malam</SelectItem>
            </SelectContent>
          </Select>
          <Button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Tambah Perawat
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="nurses"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchNurses"
        />
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-teal-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Plus class="h-5 w-5 text-teal-600" /> Tambah Perawat Baru
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Lengkapi formulir di bawah untuk mendaftarkan perawat ke sistem.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Info Dasar -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Informasi Dasar</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap</Label>
                        <Input v-model="form.name" placeholder="Siti Nurhaliza, Amd.Kep" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Penugasan Ruangan/Poli</Label>
                        <Input v-model="form.poly_assigned" placeholder="Ruang ICU / Poli Umum" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Shift Kerja</Label>
                        <Select :model-value="form.shift" @update:model-value="val => form.shift = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-teal-500">
                                <SelectValue placeholder="Pilih Shift" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="pagi">Pagi</SelectItem>
                                <SelectItem value="siang">Siang</SelectItem>
                                <SelectItem value="malam">Malam</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Legalitas & Kontak -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Legalitas & Kontak</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. STR</Label>
                            <Input v-model="form.str_number" placeholder="123456789" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. SIP</Label>
                            <Input v-model="form.sip_number" placeholder="987654321" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Email</Label>
                        <Input v-model="form.email" type="email" placeholder="siti@rs.com" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Password</Label>
                        <Input v-model="form.password" type="password" placeholder="Minimal 8 karakter" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon</Label>
                        <Input v-model="form.phone" placeholder="08123456789" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                </div>

                <!-- Alamat -->
                <div class="col-span-2 space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Alamat Lengkap</Label>
                    <textarea v-model="form.address" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit Data Perawat
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Perbarui informasi perawat {{ currentNurse?.name }}</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Info Dasar -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap</Label>
                        <Input v-model="form.name" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Penugasan Ruangan/Poli</Label>
                        <Input v-model="form.poly_assigned" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Shift Kerja</Label>
                        <Select :model-value="form.shift" @update:model-value="val => form.shift = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                <SelectValue placeholder="Pilih Shift" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="pagi">Pagi</SelectItem>
                                <SelectItem value="siang">Siang</SelectItem>
                                <SelectItem value="malam">Malam</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Legalitas & Kontak -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. STR</Label>
                            <Input v-model="form.str_number" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. SIP</Label>
                            <Input v-model="form.sip_number" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Email</Label>
                        <Input v-model="form.email" type="email" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Password (Kosongkan jika tidak diubah)</Label>
                        <Input v-model="form.password" type="password" placeholder="Minimal 8 karakter" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon</Label>
                        <Input v-model="form.phone" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                </div>

                <!-- Alamat -->
                <div class="col-span-2 space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Alamat Lengkap</Label>
                    <textarea v-model="form.address" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                </div>
                
                <div class="col-span-2 flex items-center gap-2">
                    <input type="checkbox" id="is_active" v-model="form.is_active" class="rounded border-slate-300 text-teal-600 focus:ring-teal-600">
                    <Label for="is_active" class="text-sm font-bold text-slate-700">Perawat Aktif</Label>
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
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Hapus Perawat?</DialogTitle>
            <DialogDescription class="text-slate-500 font-medium">
                Tindakan ini tidak dapat dibatalkan. Data perawat <strong class="text-slate-800">{{ currentNurse?.name }}</strong> akan dihapus permanen dari sistem.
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
                <User class="h-8 w-8 text-blue-600" />
            </div>
            <div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">{{ currentNurse?.name }}</DialogTitle>
                <div class="flex flex-wrap gap-2 mt-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-slate-200 text-slate-700">
                        <BriefcaseMedical class="h-3 w-3" /> {{ currentNurse?.poly_assigned || 'Belum Ditugaskan' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-blue-100 text-blue-700 border border-blue-200">
                        <Clock class="h-3 w-3" /> SHIFT: {{ currentNurse?.shift ? currentNurse?.shift.toUpperCase() : 'BELUM DIATUR' }}
                    </span>
                    <span v-if="currentNurse?.is_active" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-teal-100 text-teal-700">
                        <CheckCircle2 class="h-3 w-3" /> AKTIF
                    </span>
                    <span v-else class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-red-100 text-red-700">
                        <XCircle class="h-3 w-3" /> NONAKTIF
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="grid grid-cols-2 gap-y-6 gap-x-4">
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Email</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentNurse?.email }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Nomor Telepon</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentNurse?.phone || '-' }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Nomor STR</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentNurse?.str_number || '-' }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Nomor SIP</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentNurse?.sip_number || '-' }}</p>
                </div>
                <div class="col-span-2 space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Alamat</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentNurse?.address || '-' }}</p>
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
