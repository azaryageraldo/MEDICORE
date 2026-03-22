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
import { Plus, Edit, Trash2, Eye, User, Phone, CheckCircle2, XCircle, Loader2, CreditCard, Droplets, Calendar, FileText, Activity } from "lucide-vue-next";
import api from '@/services/api';

const patients = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');
const guarantorFilter = ref('');
const statusFilter = ref('');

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

const currentPatient = ref(null);

const form = ref({
    nik: '',
    name: '',
    dob: '',
    gender: 'male',
    address: '',
    phone: '',
    blood_type: '',
    guarantor: 'umum',
    status: 'aktif'
});

const resetForm = () => {
    form.value = {
        nik: '',
        name: '',
        dob: '',
        gender: 'male',
        address: '',
        phone: '',
        blood_type: '',
        guarantor: 'umum',
        status: 'aktif'
    };
};

const fetchPatients = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/patients?page=${page}&search=${searchQuery.value}`;
        if (guarantorFilter.value && guarantorFilter.value !== 'all') {
            url += `&guarantor=${guarantorFilter.value}`;
        }
        if (statusFilter.value && statusFilter.value !== 'all') {
            url += `&status=${statusFilter.value}`;
        }
        const response = await api.get(url);
        patients.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data pasien:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar pasien dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchPatients());

const handleSearch = () => {
    fetchPatients(1);
};

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (patient) => {
    currentPatient.value = patient;
    form.value = { 
        nik: patient.nik || '',
        name: patient.name || '',
        dob: patient.dob || '',
        gender: patient.gender || 'male',
        address: patient.address || '',
        phone: patient.phone || '',
        blood_type: patient.blood_type || '',
        guarantor: patient.guarantor || 'umum',
        status: patient.status || 'aktif'
    };
    showEditModal.value = true;
};

const openDeleteModal = (patient) => {
    currentPatient.value = patient;
    showDeleteModal.value = true;
};

const openDetailModal = (patient) => {
    currentPatient.value = patient;
    showDetailModal.value = true;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/patients', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Pasien baru berhasil diregistrasi.');
        fetchPatients(1);
    } catch (error) {
        showNotification('error', 'Gagal Registrasi', error.response?.data?.message || 'Mohon periksa kembali isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/patients/${currentPatient.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data pasien berhasil diperbarui.');
        fetchPatients(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/patients/${currentPatient.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Pasien telah dihapus dari sistem.');
        fetchPatients(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

const getGuarantorLabel = (guarantor) => {
    const map = {
        'umum': 'Umum / Pribadi',
        'bpjs': 'BPJS Kesehatan',
        'asuransi': 'Asuransi Swasta'
    };
    return map[guarantor] || guarantor;
};

const getStatusBadge = (status) => {
    if (status === 'aktif') return 'bg-teal-50 text-teal-700 border-teal-200';
    if (status === 'nonaktif') return 'bg-amber-50 text-amber-700 border-amber-200';
    if (status === 'meninggal') return 'bg-slate-100 text-slate-700 border-slate-300';
    return 'bg-slate-50 text-slate-700 border-slate-200';
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'medical_record_number',
        header: 'No. RM',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
            h(FileText, { class: 'h-4 w-4 text-slate-400' }),
            h('span', { class: 'text-sm font-black text-slate-700' }, row.original.medical_record_number)
        ])
    },
    {
        accessorKey: 'name',
        header: 'Biodata Pasien',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-blue-50 border border-blue-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-blue-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.name),
                h('p', { class: 'text-[11px] font-bold text-slate-500 tracking-wider' }, `NIK: ${row.original.nik || '-'}`)
            ])
        ])
    },
    {
        accessorKey: 'guarantor',
        header: 'Penjamin',
        cell: ({ row }) => h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-indigo-50 text-indigo-700 border border-indigo-200' }, [
            h(CreditCard, { class: 'h-3 w-3' }),
            ` ${getGuarantorLabel(row.original.guarantor)}`
        ])
    },
    {
        accessorKey: 'phone',
        header: 'Kontak',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-1.5 text-sm text-slate-600 font-medium' }, [
            h(Phone, { class: 'h-3.5 w-3.5' }),
            ` ${row.original.phone || '-'}`
        ])
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => h('span', { class: `inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest border ${getStatusBadge(row.original.status)}` }, [
            h(Activity, { class: 'h-3 w-3' }),
            ` ${row.original.status}`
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
        { label: 'Manajemen Pasien' },
        { label: 'Daftar Pasien' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Manajemen Pasien</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola data rekam medis, biodata, dan status penjamin pasien.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari Nama, NIK, atau No. RM..." 
                class="w-64 bg-white rounded-none border-slate-300"
             />
          </div>
          <Select :model-value="guarantorFilter" @update:model-value="val => { guarantorFilter = val; handleSearch(); }">
            <SelectTrigger class="w-[160px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Semua Penjamin" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Penjamin</SelectItem>
              <SelectItem value="umum">Umum / Pribadi</SelectItem>
              <SelectItem value="bpjs">BPJS Kesehatan</SelectItem>
              <SelectItem value="asuransi">Asuransi Swasta</SelectItem>
            </SelectContent>
          </Select>
          <Select :model-value="statusFilter" @update:model-value="val => { statusFilter = val; handleSearch(); }">
            <SelectTrigger class="w-[150px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Status Pasien" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Status</SelectItem>
              <SelectItem value="aktif">Aktif</SelectItem>
              <SelectItem value="nonaktif">Nonaktif</SelectItem>
              <SelectItem value="meninggal">Meninggal</SelectItem>
            </SelectContent>
          </Select>
          <Button @click="openCreateModal" class="bg-blue-600 hover:bg-blue-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Registrasi Pasien
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="patients"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchPatients"
        />
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-blue-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Plus class="h-5 w-5 text-blue-600" /> Registrasi Pasien Baru
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">No. Rekam Medis (RM) akan di-generate otomatis oleh sistem setelah disimpan.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Info Biodata Dasar -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Biodata Dasar</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Induk Kependudukan (NIK)</Label>
                        <Input v-model="form.nik" placeholder="16 Digit NIK" class="rounded-none border-slate-300 focus-visible:ring-blue-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap Pasien</Label>
                        <Input v-model="form.name" placeholder="Sesuai KTP" class="rounded-none border-slate-300 focus-visible:ring-blue-500" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tanggal Lahir</Label>
                            <Input v-model="form.dob" type="date" class="rounded-none border-slate-300 focus-visible:ring-blue-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Jenis Kelamin</Label>
                            <Select :model-value="form.gender" @update:model-value="val => form.gender = val">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-blue-500">
                                    <SelectValue placeholder="Pilih..." />
                                </SelectTrigger>
                                <SelectContent class="rounded-none">
                                    <SelectItem value="male">Laki-laki</SelectItem>
                                    <SelectItem value="female">Perempuan</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Golongan Darah</Label>
                        <Select :model-value="form.blood_type" @update:model-value="val => form.blood_type = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-blue-500">
                                <SelectValue placeholder="Tidak Diketahui" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="A">A</SelectItem>
                                <SelectItem value="B">B</SelectItem>
                                <SelectItem value="AB">AB</SelectItem>
                                <SelectItem value="O">O</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Kontak & Administrasi -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Kontak & Administrasi</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon / HP</Label>
                        <Input v-model="form.phone" placeholder="08..." class="rounded-none border-slate-300 focus-visible:ring-blue-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Alamat Lengkap</Label>
                        <textarea v-model="form.address" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tipe Penjamin (Asuransi)</Label>
                        <Select :model-value="form.guarantor" @update:model-value="val => form.guarantor = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-blue-500 bg-indigo-50 border-indigo-200 text-indigo-800 font-bold">
                                <SelectValue placeholder="Pilih Penjamin" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="umum">Umum / Pribadi</SelectItem>
                                <SelectItem value="bpjs">BPJS Kesehatan</SelectItem>
                                <SelectItem value="asuransi">Asuransi Swasta</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Pasien</Label>
                        <Select :model-value="form.status" @update:model-value="val => form.status = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-blue-500">
                                <SelectValue placeholder="Status Pasien" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="aktif">Aktif</SelectItem>
                                <SelectItem value="nonaktif">Nonaktif</SelectItem>
                                <SelectItem value="meninggal">Meninggal</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-blue-600 hover:bg-blue-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Registrasi Pasien</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <div>
                <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                    <Edit class="h-5 w-5 text-amber-600" /> Edit Data Pasien
                </DialogTitle>
                <DialogDescription class="text-slate-500 mt-1 font-medium">Perbarui biodata dan informasi penjamin pasien.</DialogDescription>
            </div>
            <div class="bg-amber-100 border border-amber-200 px-3 py-1.5">
                <span class="text-xs font-black uppercase tracking-widest text-amber-800">NO. RM: {{ currentPatient?.medical_record_number }}</span>
            </div>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Info Biodata Dasar -->
                <div class="space-y-4">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Induk Kependudukan (NIK)</Label>
                        <Input v-model="form.nik" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap Pasien</Label>
                        <Input v-model="form.name" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tanggal Lahir</Label>
                            <Input v-model="form.dob" type="date" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Jenis Kelamin</Label>
                            <Select :model-value="form.gender" @update:model-value="val => form.gender = val">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                    <SelectValue placeholder="Pilih..." />
                                </SelectTrigger>
                                <SelectContent class="rounded-none">
                                    <SelectItem value="male">Laki-laki</SelectItem>
                                    <SelectItem value="female">Perempuan</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Golongan Darah</Label>
                        <Select :model-value="form.blood_type" @update:model-value="val => form.blood_type = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                <SelectValue placeholder="Tidak Diketahui" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="A">A</SelectItem>
                                <SelectItem value="B">B</SelectItem>
                                <SelectItem value="AB">AB</SelectItem>
                                <SelectItem value="O">O</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Kontak & Administrasi -->
                <div class="space-y-4">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon / HP</Label>
                        <Input v-model="form.phone" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Alamat Lengkap</Label>
                        <textarea v-model="form.address" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tipe Penjamin (Asuransi)</Label>
                        <Select :model-value="form.guarantor" @update:model-value="val => form.guarantor = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                <SelectValue placeholder="Pilih Penjamin" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="umum">Umum / Pribadi</SelectItem>
                                <SelectItem value="bpjs">BPJS Kesehatan</SelectItem>
                                <SelectItem value="asuransi">Asuransi Swasta</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Pasien</Label>
                        <Select :model-value="form.status" @update:model-value="val => form.status = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                <SelectValue placeholder="Status Pasien" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="aktif">Aktif</SelectItem>
                                <SelectItem value="nonaktif">Nonaktif</SelectItem>
                                <SelectItem value="meninggal">Meninggal</SelectItem>
                            </SelectContent>
                        </Select>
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
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Hapus Pasien?</DialogTitle>
            <DialogDescription class="text-slate-500 font-medium">
                Tindakan ini tidak dapat dibatalkan. Semua data terkait rekam medis <strong class="text-slate-800">{{ currentPatient?.name }}</strong> akan terhapus.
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
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-blue-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
            <div class="h-20 w-20 bg-blue-100 flex items-center justify-center shrink-0 border border-blue-200">
                <User class="h-10 w-10 text-blue-600" />
            </div>
            <div class="flex-1">
                <div class="flex justify-between items-start">
                    <div>
                        <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">{{ currentPatient?.name }}</DialogTitle>
                        <p class="text-sm font-bold text-slate-500 mt-1">NIK: {{ currentPatient?.nik || '-' }}</p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-black uppercase tracking-widest bg-slate-800 text-white">
                            <FileText class="h-4 w-4" /> {{ currentPatient?.medical_record_number }}
                        </span>
                    </div>
                </div>
                
                <div class="flex flex-wrap gap-2 mt-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-indigo-50 text-indigo-700 border border-indigo-200">
                        <CreditCard class="h-3 w-3" /> PENJAMIN: {{ currentPatient ? getGuarantorLabel(currentPatient.guarantor) : '' }}
                    </span>
                    <span :class="`inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest border ${currentPatient ? getStatusBadge(currentPatient.status) : ''}`">
                        <Activity class="h-3 w-3" /> STATUS: {{ currentPatient?.status }}
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="grid grid-cols-2 md:grid-cols-3 gap-y-6 gap-x-4 mb-6 pb-6 border-b border-slate-100">
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Calendar class="h-3 w-3" /> Tanggal Lahir</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentPatient?.dob }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><User class="h-3 w-3" /> Jenis Kelamin</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentPatient?.gender === 'male' ? 'Laki-Laki' : 'Perempuan' }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Droplets class="h-3 w-3" /> Gol. Darah</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentPatient?.blood_type || 'Tidak Diketahui' }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Phone class="h-3 w-3" /> Telepon</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentPatient?.phone || '-' }}</p>
                </div>
                <div class="col-span-2 space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Alamat Lengkap</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentPatient?.address || '-' }}</p>
                </div>
            </div>

            <div class="bg-slate-50 border border-slate-200 p-4 text-center">
                <p class="text-sm font-medium text-slate-500">Riwayat kunjungan & penyakit akan diintegrasikan dengan modul Rekam Medis (EMR).</p>
                <Button variant="outline" class="mt-3 rounded-none uppercase tracking-widest text-xs font-bold border-slate-300">
                    Buka Modul EMR Pasien
                </Button>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-xs font-bold">Tutup Detail</Button>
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
