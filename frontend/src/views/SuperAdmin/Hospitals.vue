<script setup>
import { ref, onMounted, h, computed } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, Building2, Phone, Mail, Globe, CheckCircle2, XCircle, Loader2, ShieldCheck, Play, Pause, Ban } from "lucide-vue-next";
import api from '@/services/api';

const hospitals = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    if(type === 'success') {
        setTimeout(() => {
            notification.value.show = false;
        }, 3000);
    }
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);
const showStatusModal = ref(false);

const currentHospital = ref(null);

const form = ref({
    name: '',
    email: '',
    phone: '',
    address: '',
    domain: '',
    status: 'active',
    admin_name: '',
    admin_email: '',
    admin_password: '',
});

const resetForm = () => {
    form.value = {
        name: '',
        email: '',
        phone: '',
        address: '',
        domain: '',
        status: 'active',
        admin_name: '',
        admin_email: '',
        admin_password: '',
    };
};

// Fetch API
const fetchHospitals = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/hospitals');
        hospitals.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat data rumah sakit:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar rumah sakit dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchHospitals);

// Actions
const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (hospital) => {
    currentHospital.value = hospital;
    form.value = { 
        name: hospital.name || '',
        email: hospital.email || '',
        phone: hospital.phone || '',
        address: hospital.address || '',
        domain: hospital.domain || '',
        status: hospital.status || 'active',
        admin_name: hospital.admin?.name || '',
        admin_email: hospital.admin?.email || '',
        admin_password: '',
    };
    showEditModal.value = true;
};

const openDeleteModal = (hospital) => {
    currentHospital.value = hospital;
    showDeleteModal.value = true;
};

const openDetailModal = (hospital) => {
    currentHospital.value = hospital;
    showDetailModal.value = true;
};

const openStatusModal = (hospital) => {
    currentHospital.value = hospital;
    form.value.status = hospital.status;
    showStatusModal.value = true;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/superadmin/hospitals', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Rumah sakit dan Admin berhasil ditambahkan.');
        fetchHospitals();
    } catch (error) {
        showNotification('error', 'Gagal Tambah', error.response?.data?.message || 'Mohon periksa kembali isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/superadmin/hospitals/${currentHospital.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data rumah sakit berhasil diperbarui.');
        fetchHospitals();
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/superadmin/hospitals/${currentHospital.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Rumah sakit telah dihapus dari sistem.');
        fetchHospitals();
    } catch (error) {
        showNotification('error', 'Gagal Hapus', 'Data tidak dapat dihapus saat ini.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitStatus = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/superadmin/hospitals/${currentHospital.value.id}`, {
            ...currentHospital.value,
            status: form.value.status,
            admin_name: currentHospital.value.admin?.name || '',
            admin_email: currentHospital.value.admin?.email || '',
        });
        showStatusModal.value = false;
        showNotification('success', 'Berhasil', 'Status rumah sakit berhasil diubah.');
        fetchHospitals();
    } catch (error) {
        showNotification('error', 'Gagal Status', error.response?.data?.message || 'Ada masalah saat mengubah status.');
    } finally {
        isSubmitting.value = false;
    }
};

const statusClasses = {
    active: 'text-teal-700 bg-teal-50 border-teal-200',
    inactive: 'text-slate-700 bg-slate-100 border-slate-300',
    suspended: 'text-rose-700 bg-rose-50 border-rose-200',
};

const statusLabels = {
    active: 'AKTIF',
    inactive: 'NON-AKTIF',
    suspended: 'DITANGGUHKAN',
};

const columns = [
  {
    accessorKey: 'name',
    header: 'Nama Rumah Sakit',
    cell: ({ row }) => h('div', { class: 'font-bold text-slate-800 text-[15px]' }, row.original.name),
  },
  {
    accessorFn: (row) => `${row.email || '-'} ${row.phone || '-'}`,
    id: 'kontak',
    header: 'Informasi Kontak',
    cell: ({ row }) => h('div', { class: 'flex flex-col gap-1 text-sm' }, [
        h('span', { class: 'text-slate-600 font-medium flex items-center gap-1' }, [h(Mail, {class: 'w-3 h-3'}), row.original.email || '-']),
        h('span', { class: 'text-slate-400 flex items-center gap-1' }, [h(Phone, {class: 'w-3 h-3'}), row.original.phone || '-']),
    ]),
  },
  {
    id: 'admin',
    header: 'Admin Utama',
    cell: ({ row }) => h('div', { class: 'flex flex-col gap-1 text-sm' }, [
        h('span', { class: 'text-slate-700 font-semibold' }, row.original.admin?.name || 'Belum diatur'),
        h('span', { class: 'text-slate-500 text-xs' }, row.original.admin?.email || '-'),
    ]),
  },
  {
    accessorKey: 'status',
    header: 'Status Layanan',
    cell: ({ row }) => h('div', { class: 'flex items-center' }, [
      h('span', { 
        class: `px-3 py-1 rounded-sm text-xs font-bold border ${statusClasses[row.original.status] || statusClasses.inactive}` 
      }, statusLabels[row.original.status] || 'UNKNOWN'),
    ]),
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-1' }, [
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-blue-600 hover:bg-blue-50', onClick: () => openDetailModal(row.original), title: 'Detail' }, () => h(Eye, { class: 'h-4 w-4' })),
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-teal-600 hover:bg-teal-50', onClick: () => openEditModal(row.original), title: 'Edit' }, () => h(Edit, { class: 'h-4 w-4' })),
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-amber-600 hover:bg-amber-50', onClick: () => openStatusModal(row.original), title: 'Ubah Status' }, () => h(ShieldCheck, { class: 'h-4 w-4' })),
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-rose-600 hover:bg-rose-50', onClick: () => openDeleteModal(row.original), title: 'Hapus' }, () => h(Trash2, { class: 'h-4 w-4' })),
    ])
  }
];

// Optional: Filter by Status feature
const statusFilter = ref('all');
const filteredHospitals = computed(() => {
    if (statusFilter.value === 'all') return hospitals.value;
    return hospitals.value.filter(h => h.status === statusFilter.value);
});

</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6 w-full p-2">
      
      <!-- Notification Modal -->
      <Dialog :open="notification.show" @update:open="notification.show = $event">
        <DialogContent class="sm:max-w-[400px] p-6 rounded-none border-0 shadow-2xl items-center text-center bg-white">
          <div :class="`mx-auto flex items-center justify-center h-16 w-16 mb-4 ${notification.type === 'success' ? 'text-teal-600' : 'text-rose-600'}`">
              <CheckCircle2 v-if="notification.type === 'success'" class="h-16 w-16" stroke-width="1.5" />
              <XCircle v-else class="h-16 w-16" stroke-width="1.5" />
          </div>
          <DialogTitle class="text-xl font-bold text-slate-800 uppercase tracking-wide">{{ notification.title }}</DialogTitle>
          <DialogDescription class="text-sm text-slate-500 mt-2 font-medium">
            {{ notification.message }}
          </DialogDescription>
          <div class="mt-6 flex w-full justify-center">
               <Button type="button" @click="notification.show = false" :class="`w-full rounded-sm h-10 font-bold uppercase tracking-wider ${notification.type === 'success' ? 'bg-teal-600 hover:bg-teal-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white'}`">
                 Tutup
               </Button>
          </div>
        </DialogContent>
      </Dialog>

      <!-- Header Section -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-sm border border-slate-200 shadow-sm">
        <div>
          <div class="flex items-center gap-2 text-xs text-slate-500 mb-2 font-bold uppercase tracking-widest">
             <span class="text-teal-600">Super Admin</span>
             <span>/</span>
             <span class="text-slate-800">Manajemen Rumah Sakit</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <Building2 class="h-7 w-7 text-teal-600" />
            MANAJEMEN RUMAH SAKIT
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Kelola data institusi, admin utama, dan status operasional sistem rumah sakit.
          </p>
        </div>
        <div class="flex items-center shrink-0">
          <Button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white font-bold h-10 px-6 rounded-sm uppercase tracking-wider text-xs">
            <Plus class="mr-2 h-4 w-4" /> Tambah Rumah Sakit
          </Button>
        </div>
      </div>

      <!-- Filters & Data Table -->
      <div class="bg-white border border-slate-200 rounded-sm shadow-sm flex flex-col">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Filter Status:</span>
                <select v-model="statusFilter" class="text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-sm h-8 px-3 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    <option value="all">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Non-Aktif</option>
                    <option value="suspended">Ditangguhkan</option>
                </select>
            </div>
            <div class="text-xs font-bold text-slate-400">Total: {{ filteredHospitals.length }} Data</div>
        </div>

        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
            <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Memuat Data...</p>
        </div>
        
        <div v-else class="p-4">
            <DataTable :data="filteredHospitals" :columns="columns" searchPlaceholder="Cari nama atau email RS..." />
        </div>
      </div>

    </div>

    <!-- CREATE MODAL -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[700px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
        <DialogHeader class="p-6 bg-white border-b border-slate-100">
          <DialogTitle class="text-lg font-black flex items-center gap-2 text-slate-800 uppercase tracking-wide">
            <Building2 class="h-5 w-5 text-teal-600" /> Registrasi Rumah Sakit Baru
          </DialogTitle>
          <DialogDescription class="text-xs font-medium text-slate-500 uppercase tracking-wider mt-1">
            Lengkapi data institusi dan akun admin utama.
          </DialogDescription>
        </DialogHeader>
        <form @submit.prevent="submitCreate" class="p-6 bg-slate-50/50">
           <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
               <!-- Kolom Kiri: Data RS -->
               <div class="space-y-4">
                   <h3 class="text-xs font-bold text-teal-700 uppercase tracking-widest border-b border-teal-100 pb-2 mb-4">Data Institusi</h3>
                   
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Nama Rumah Sakit <span class="text-rose-500">*</span></Label>
                     <Input v-model="form.name" required class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="RS. Contoh Medika" />
                   </div>
                   
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Email Institusi</Label>
                     <Input type="email" v-model="form.email" class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="info@rscontoh.com" />
                   </div>
                   
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Nomor Telepon</Label>
                     <Input v-model="form.phone" class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="021-1234567" />
                   </div>

                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Domain / Subdomain</Label>
                     <Input v-model="form.domain" class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="rscontoh.medicore.id" />
                   </div>

                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Alamat Lengkap</Label>
                     <textarea v-model="form.address" rows="2" class="w-full rounded-sm bg-white border border-slate-200 px-3 py-2 text-sm focus:border-teal-500 outline-none focus:ring-1 focus:ring-teal-500"></textarea>
                   </div>
               </div>

               <!-- Kolom Kanan: Data Admin -->
               <div class="space-y-4">
                   <h3 class="text-xs font-bold text-teal-700 uppercase tracking-widest border-b border-teal-100 pb-2 mb-4">Admin Utama</h3>
                   
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Nama Admin <span class="text-rose-500">*</span></Label>
                     <Input v-model="form.admin_name" required class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="Nama Lengkap Admin" />
                   </div>
                   
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Email Login <span class="text-rose-500">*</span></Label>
                     <Input type="email" v-model="form.admin_email" required class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="admin@rscontoh.com" />
                   </div>

                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Kata Sandi <span class="text-rose-500">*</span></Label>
                     <Input type="password" v-model="form.admin_password" required minlength="8" class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="Minimal 8 karakter" />
                   </div>

                   <div class="space-y-1.5 mt-6">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Status Awal</Label>
                     <select v-model="form.status" class="w-full h-9 rounded-sm bg-white border border-slate-200 px-3 text-sm focus:border-teal-500 outline-none">
                         <option value="active">Aktif Beroperasi</option>
                         <option value="inactive">Non-Aktif</option>
                     </select>
                   </div>
               </div>
           </div>

           <DialogFooter class="pt-6 mt-6 border-t border-slate-200 flex justify-end gap-3">
             <Button type="button" variant="outline" @click="showCreateModal = false" class="rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
             <Button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs px-8" :disabled="isSubmitting">
               <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
               Simpan Data
             </Button>
           </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- EDIT MODAL -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[700px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
        <DialogHeader class="p-6 bg-white border-b border-slate-100">
          <DialogTitle class="text-lg font-black flex items-center gap-2 text-slate-800 uppercase tracking-wide">
            <Edit class="h-5 w-5 text-teal-600" /> Perbarui Data Rumah Sakit
          </DialogTitle>
        </DialogHeader>
        <form @submit.prevent="submitEdit" class="p-6 bg-slate-50/50">
           <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
               <!-- Kolom Kiri: Data RS -->
               <div class="space-y-4">
                   <h3 class="text-xs font-bold text-teal-700 uppercase tracking-widest border-b border-teal-100 pb-2 mb-4">Data Institusi</h3>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Nama Rumah Sakit <span class="text-rose-500">*</span></Label>
                     <Input v-model="form.name" required class="h-9 rounded-sm bg-white text-sm" />
                   </div>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Email Institusi</Label>
                     <Input type="email" v-model="form.email" class="h-9 rounded-sm bg-white text-sm" />
                   </div>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Nomor Telepon</Label>
                     <Input v-model="form.phone" class="h-9 rounded-sm bg-white text-sm" />
                   </div>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Domain / Subdomain</Label>
                     <Input v-model="form.domain" class="h-9 rounded-sm bg-white text-sm" />
                   </div>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Alamat Lengkap</Label>
                     <textarea v-model="form.address" rows="2" class="w-full rounded-sm bg-white border border-slate-200 px-3 py-2 text-sm outline-none focus:border-teal-500"></textarea>
                   </div>
               </div>

               <!-- Kolom Kanan: Data Admin -->
               <div class="space-y-4">
                   <h3 class="text-xs font-bold text-teal-700 uppercase tracking-widest border-b border-teal-100 pb-2 mb-4">Admin Utama</h3>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Nama Admin <span class="text-rose-500">*</span></Label>
                     <Input v-model="form.admin_name" required class="h-9 rounded-sm bg-white text-sm" />
                   </div>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Email Login <span class="text-rose-500">*</span></Label>
                     <Input type="email" v-model="form.admin_email" required class="h-9 rounded-sm bg-white text-sm" />
                   </div>
                   <div class="space-y-1.5">
                     <Label class="text-xs font-bold text-slate-700 uppercase">Kata Sandi Baru</Label>
                     <Input type="password" v-model="form.admin_password" minlength="8" class="h-9 rounded-sm bg-white text-sm" placeholder="Kosongkan jika tidak ingin diubah" />
                   </div>
               </div>
           </div>

           <DialogFooter class="pt-6 mt-6 border-t border-slate-200 flex justify-end gap-3">
             <Button type="button" variant="outline" @click="showEditModal = false" class="rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
             <Button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs px-8" :disabled="isSubmitting">
               <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
               Simpan Perubahan
             </Button>
           </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- STATUS MODAL -->
    <Dialog :open="showStatusModal" @update:open="showStatusModal = $event">
      <DialogContent class="sm:max-w-[450px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
        <DialogHeader class="p-6 bg-slate-50 border-b border-slate-100 text-center flex flex-col items-center">
          <div class="h-12 w-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mb-2">
              <ShieldCheck class="h-6 w-6" />
          </div>
          <DialogTitle class="text-lg font-black text-slate-800 uppercase tracking-wide">Ubah Status Layanan</DialogTitle>
          <DialogDescription class="text-sm font-medium text-slate-500 mt-2">
            Pilih status layanan untuk <span class="font-bold text-slate-800">{{ currentHospital?.name }}</span>
          </DialogDescription>
        </DialogHeader>
        <form @submit.prevent="submitStatus" class="p-6">
           <div class="space-y-4">
              <!-- Active -->
              <label class="flex items-center gap-4 p-4 border rounded-sm cursor-pointer transition-colors" :class="form.status === 'active' ? 'border-teal-500 bg-teal-50/50' : 'border-slate-200 hover:bg-slate-50'">
                 <input type="radio" v-model="form.status" value="active" class="text-teal-600 focus:ring-teal-500 h-4 w-4" />
                 <div class="flex flex-col">
                    <span class="font-bold text-slate-800 flex items-center gap-2"><Play class="h-4 w-4 text-teal-600"/> Aktifkan Layanan</span>
                    <span class="text-xs text-slate-500">Akses penuh ke seluruh sistem akan dibuka.</span>
                 </div>
              </label>

              <!-- Inactive -->
              <label class="flex items-center gap-4 p-4 border rounded-sm cursor-pointer transition-colors" :class="form.status === 'inactive' ? 'border-slate-500 bg-slate-100' : 'border-slate-200 hover:bg-slate-50'">
                 <input type="radio" v-model="form.status" value="inactive" class="text-slate-600 focus:ring-slate-500 h-4 w-4" />
                 <div class="flex flex-col">
                    <span class="font-bold text-slate-800 flex items-center gap-2"><Pause class="h-4 w-4 text-slate-600"/> Nonaktifkan Layanan</span>
                    <span class="text-xs text-slate-500">Layanan dihentikan sementara waktu.</span>
                 </div>
              </label>

              <!-- Suspended -->
              <label class="flex items-center gap-4 p-4 border rounded-sm cursor-pointer transition-colors" :class="form.status === 'suspended' ? 'border-rose-500 bg-rose-50/50' : 'border-slate-200 hover:bg-slate-50'">
                 <input type="radio" v-model="form.status" value="suspended" class="text-rose-600 focus:ring-rose-500 h-4 w-4" />
                 <div class="flex flex-col">
                    <span class="font-bold text-slate-800 flex items-center gap-2"><Ban class="h-4 w-4 text-rose-600"/> Suspend Rumah Sakit</span>
                    <span class="text-xs text-slate-500">Blokir seluruh akses karena pelanggaran atau lainnya.</span>
                 </div>
              </label>
           </div>
           <DialogFooter class="mt-8 flex gap-3 sm:justify-end">
             <Button type="button" variant="outline" @click="showStatusModal = false" class="rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
             <Button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs px-6" :disabled="isSubmitting">
               <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
               Terapkan Status
             </Button>
           </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- DELETE CONFIRMATION MODAL -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[400px] p-6 rounded-sm border border-slate-200 shadow-xl items-center text-center">
        <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-rose-100 mb-4">
            <Trash2 class="h-8 w-8 text-rose-600" />
        </div>
        <DialogTitle class="text-xl font-black text-slate-800 uppercase tracking-wide">Peringatan Penghapusan!</DialogTitle>
        <DialogDescription class="text-sm text-slate-600 mt-2 font-medium">
          Menghapus rumah sakit <span class="font-bold text-rose-600 uppercase">{{ currentHospital?.name }}</span> akan menghapus seluruh data yang terkait secara permanen.
        </DialogDescription>
        <div class="mt-8 flex gap-3 w-full">
             <Button type="button" variant="outline" @click="showDeleteModal = false" class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
             <Button type="button" @click="submitDelete" class="flex-1 bg-rose-600 hover:bg-rose-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs" :disabled="isSubmitting">
               <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
               Hapus Permanen
             </Button>
        </div>
      </DialogContent>
    </Dialog>
    
    <!-- DETAIL/VIEW MODAL -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[500px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
        <DialogHeader class="p-6 bg-slate-900 border-b border-slate-800 text-left">
           <DialogTitle class="text-xl font-black text-white uppercase tracking-wider">{{ currentHospital?.name }}</DialogTitle>
           <DialogDescription class="text-slate-400 font-medium mt-1">
             Rincian lengkap data institusi rumah sakit.
           </DialogDescription>
        </DialogHeader>
        <div class="p-6 space-y-6 bg-white">
           <div class="grid grid-cols-2 gap-6">
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><Mail class="w-3 h-3"/> Email Institusi</p>
                 <p class="text-sm font-bold text-slate-800">{{ currentHospital?.email || '-' }}</p>
              </div>
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><Phone class="w-3 h-3"/> Telepon</p>
                 <p class="text-sm font-bold text-slate-800">{{ currentHospital?.phone || '-' }}</p>
              </div>
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><Globe class="w-3 h-3"/> Domain Sistem</p>
                 <p class="text-sm font-bold text-teal-600">{{ currentHospital?.domain || 'Belum diatur' }}</p>
              </div>
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Status Operasional</p>
                 <span :class="`px-2.5 py-0.5 rounded-sm text-[10px] font-black border uppercase ${statusClasses[currentHospital?.status] || statusClasses.inactive}`">
                    {{ statusLabels[currentHospital?.status] || 'UNKNOWN' }}
                 </span>
              </div>
           </div>

           <div>
              <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Alamat Terdaftar</p>
              <p class="text-sm font-semibold text-slate-700 leading-relaxed p-3 bg-slate-50 border border-slate-100 rounded-sm">
                  {{ currentHospital?.address || 'Alamat belum diatur dalam sistem.' }}
              </p>
           </div>

           <div class="border-t border-slate-100 pt-4">
              <h4 class="text-xs font-black text-slate-800 uppercase tracking-widest mb-3 flex items-center gap-2">
                 <ShieldCheck class="w-4 h-4 text-teal-600"/> Informasi Admin Utama
              </h4>
              <div class="grid grid-cols-2 gap-4">
                 <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Nama Lengkap</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentHospital?.admin?.name || '-' }}</p>
                 </div>
                 <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Email Akses</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentHospital?.admin?.email || '-' }}</p>
                 </div>
              </div>
           </div>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
             <Button type="button" variant="outline" @click="showDetailModal = false" class="rounded-sm font-bold uppercase tracking-wider text-xs px-6">Tutup Profil</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

  </DashboardLayout>
</template>
