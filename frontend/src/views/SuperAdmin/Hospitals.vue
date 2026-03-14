<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import AlertMessage from "@/components/notification/AlertMessage.vue";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, Building2, Phone, Mail, Calendar as CalendarIcon, Loader2 } from "lucide-vue-next";
import api from '@/services/api';

const hospitals = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const alert = ref({ show: false, type: 'success', title: '', message: '' });
const showAlert = (type, title, message) => {
    alert.value = { show: true, type, title, message };
    setTimeout(() => { alert.value.show = false; }, 5000);
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);

const currentHospital = ref(null);

const form = ref({
    name: '',
    email: '',
    phone: '',
    address: '',
    is_premium: false,
    status: 'active',
    subscription_active_until: ''
});

const resetForm = () => {
    form.value = {
        name: '',
        email: '',
        phone: '',
        address: '',
        is_premium: false,
        status: 'active',
        subscription_active_until: ''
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
        showAlert('error', 'Gagal', 'Gagal memuat daftar rumah sakit dari server.');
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
    form.value = { ...hospital, is_premium: !!hospital.is_premium };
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

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/superadmin/hospitals', form.value);
        showCreateModal.value = false;
        showAlert('success', 'Berhasil', 'Rumah sakit berhasil ditambahkan.');
        fetchHospitals();
    } catch (error) {
        showAlert('error', 'Gagal Tambah', 'Mohon periksa kembali isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/superadmin/hospitals/${currentHospital.value.id}`, form.value);
        showEditModal.value = false;
        showAlert('success', 'Berhasil', 'Data rumah sakit berhasil diperbarui.');
        fetchHospitals();
    } catch (error) {
        showAlert('error', 'Gagal Edit', 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/superadmin/hospitals/${currentHospital.value.id}`);
        showDeleteModal.value = false;
        showAlert('success', 'Berhasil', 'Rumah sakit telah dihapus dari sistem.');
        fetchHospitals();
    } catch (error) {
        showAlert('error', 'Gagal Hapus', 'Data tidak dapat dihapus saat ini.');
    } finally {
        isSubmitting.value = false;
    }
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
        h('span', { class: 'text-slate-600 font-medium' }, row.original.email || 'Belum ada email'),
        h('span', { class: 'text-slate-400' }, row.original.phone || '-'),
    ]),
  },
  {
    accessorKey: 'status',
    header: 'Status & Lisensi',
    cell: ({ row }) => h('div', { class: 'flex flex-wrap gap-2 items-center' }, [
      h('span', { 
        class: row.original.status === 'active' 
          ? 'text-teal-700 bg-teal-50 px-2.5 py-1 rounded-full text-xs font-bold border border-teal-100' 
          : 'text-rose-700 bg-rose-50 px-2.5 py-1 rounded-full text-xs font-bold border border-rose-100' 
      }, row.original.status === 'active' ? 'AKTIF' : 'NON-AKTIF'),
      row.original.is_premium ? h('span', { class: 'text-amber-700 bg-amber-50 px-2.5 py-1 rounded-full text-xs font-extrabold border border-amber-200/60 shadow-sm shadow-amber-100 uppercase tracking-wider' }, '⭐ Premium') : null
    ]),
  },
  {
    accessorKey: 'subscription_active_until',
    header: 'Masa Aktif',
    cell: ({ row }) => h('div', { class: 'text-slate-500 font-medium text-sm' }, row.original.subscription_active_until || 'Selamanya'),
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 text-teal-600 hover:bg-teal-50', onClick: () => openDetailModal(row.original) }, () => h(Eye, { class: 'h-4 w-4' })),
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 text-slate-600 hover:bg-slate-100', onClick: () => openEditModal(row.original) }, () => h(Edit, { class: 'h-4 w-4' })),
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 text-rose-600 hover:bg-rose-50', onClick: () => openDeleteModal(row.original) }, () => h(Trash2, { class: 'h-4 w-4' })),
    ])
  }
];

</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-8 w-full px-2">
      
      <!-- Notifications -->
      <AlertMessage 
        v-if="alert.show"
        :type="alert.type"
        :title="alert.title"
        :message="alert.message"
        @close="alert.show = false"
      />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
          <!-- Breadcrumb placeholder -->
          <div class="flex items-center gap-2 text-sm text-slate-500 mb-2 font-medium">
             <span class="hover:text-teal-600 transition-colors cursor-pointer">Super Admin</span>
             <span>/</span>
             <span class="text-slate-800 font-bold">Manajemen Rumah Sakit</span>
          </div>
          <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 flex items-center gap-3">
            <Building2 class="h-8 w-8 text-teal-600" />
            Manajemen Rumah Sakit
          </h1>
          <p class="text-slate-500 mt-2 text-[15px]">
            Kelola data dan status lisensi untuk semua rumah sakit atau klinik yang menggunakan layanan sistem Medicore.
          </p>
        </div>
        <div class="flex items-center shrink-0">
          <Button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white shadow-md shadow-teal-500/20 font-bold h-11 px-6 rounded-xl">
            <Plus class="mr-2 h-5 w-5" /> Daftarkan Rumah Sakit
          </Button>
        </div>
      </div>

      <!-- Data Table -->
      <div v-if="isLoading" class="flex flex-col items-center justify-center py-20 bg-white border border-slate-200 rounded-2xl shadow-sm">
         <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
         <p class="text-slate-500 font-medium">Memuat data rumah sakit...</p>
      </div>
      
      <div v-else class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
         <DataTable :data="hospitals" :columns="columns" searchPlaceholder="Cari nama atau email RS..." />
      </div>

    </div>

    <!-- CREATE MODAL -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[550px] p-0 overflow-hidden rounded-2xl border-0 shadow-2xl">
        <DialogHeader class="p-6 bg-slate-50 border-b border-slate-100">
          <DialogTitle class="text-xl font-bold flex items-center gap-2 text-slate-800">
            <Building2 class="h-5 w-5 text-teal-600" /> Tambah Rumah Sakit Baru
          </DialogTitle>
          <DialogDescription>
            Masukkan rincian identitas dan preferensi lisensi rumah sakit.
          </DialogDescription>
        </DialogHeader>
        <form @submit.prevent="submitCreate" class="p-6 space-y-5">
           <div class="space-y-2">
             <Label for="name" class="font-bold text-slate-700">Nama Rumah Sakit <span class="text-rose-500">*</span></Label>
             <Input id="name" v-model="form.name" required class="h-11 rounded-xl bg-slate-50 border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-teal-500" placeholder="Contoh: RS. Citra Medika Utama" />
           </div>
           
           <div class="grid grid-cols-2 gap-4">
             <div class="space-y-2">
               <Label for="email" class="font-bold text-slate-700">Alamat Email</Label>
               <Input id="email" type="email" v-model="form.email" class="h-11 rounded-xl bg-slate-50 border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-teal-500" placeholder="rs@klinik.com" />
             </div>
             <div class="space-y-2">
               <Label for="phone" class="font-bold text-slate-700">Nomor Telepon / HP</Label>
               <Input id="phone" v-model="form.phone" class="h-11 rounded-xl bg-slate-50 border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-teal-500" placeholder="0812..." />
             </div>
           </div>

           <div class="space-y-2">
             <Label for="address" class="font-bold text-slate-700">Alamat Lengkap</Label>
             <textarea id="address" v-model="form.address" rows="3" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-sm focus:bg-white focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500 placeholder:text-slate-400" placeholder="Jl. Raya Kemerdekaan No. 45..."></textarea>
           </div>

           <div class="grid grid-cols-2 gap-4 p-4 bg-slate-50 rounded-xl border border-slate-100">
             <div class="space-y-1 relative flex items-start gap-3">
               <div class="flex h-5 items-center mt-1">
                 <input id="is_premium" type="checkbox" v-model="form.is_premium" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600" />
               </div>
               <div>
                  <Label for="is_premium" class="font-bold cursor-pointer text-slate-800">Lisensi Premium</Label>
                  <p class="text-xs text-slate-500 font-medium">Berikan akses fitur tanpa batas</p>
               </div>
             </div>
             <div class="space-y-2">
               <Label class="font-bold text-slate-700 text-xs">Masa Aktif Sampai (Opsional)</Label>
               <Input type="date" v-model="form.subscription_active_until" class="h-9 rounded-lg" />
             </div>
           </div>

           <DialogFooter class="pt-4 border-t border-slate-100 mt-2 gap-2 sm:gap-0">
             <Button type="button" variant="outline" @click="showCreateModal = false" class="rounded-xl h-11 font-bold">Batal</Button>
             <Button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white rounded-xl h-11 font-bold px-8 shadow-md shadow-teal-500/20" :disabled="isSubmitting">
               <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
               Simpan Data
             </Button>
           </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- EDIT MODAL -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[550px] p-0 overflow-hidden rounded-2xl border-0 shadow-2xl">
        <DialogHeader class="p-6 bg-slate-50 border-b border-slate-100">
          <DialogTitle class="text-xl font-bold flex items-center gap-2 text-slate-800">
            <Edit class="h-5 w-5 text-teal-600" /> Perbarui Data Rumah Sakit
          </DialogTitle>
          <DialogDescription>
            Ubah informasi, status operasional, atau masa aktif lisensi.
          </DialogDescription>
        </DialogHeader>
        <form @submit.prevent="submitEdit" class="p-6 space-y-5">
           <div class="space-y-2">
             <Label for="edit-name" class="font-bold text-slate-700">Nama Rumah Sakit <span class="text-rose-500">*</span></Label>
             <Input id="edit-name" v-model="form.name" required class="h-11 rounded-xl bg-slate-50 border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-teal-500" />
           </div>
           
           <div class="grid grid-cols-2 gap-4">
             <div class="space-y-2">
               <Label for="edit-email" class="font-bold text-slate-700">Alamat Email</Label>
               <Input id="edit-email" type="email" v-model="form.email" class="h-11 rounded-xl bg-slate-50 border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-teal-500" />
             </div>
             <div class="space-y-2">
               <Label for="edit-phone" class="font-bold text-slate-700">Nomor Telepon / HP</Label>
               <Input id="edit-phone" v-model="form.phone" class="h-11 rounded-xl bg-slate-50 border-slate-200 focus:bg-white focus:border-teal-500 focus:ring-teal-500" />
             </div>
           </div>

           <div class="space-y-2">
             <Label for="edit-address" class="font-bold text-slate-700">Alamat Lengkap</Label>
             <textarea id="edit-address" v-model="form.address" rows="3" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-sm focus:bg-white focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
           </div>

           <div class="grid grid-cols-2 gap-4 p-4 bg-slate-50 rounded-xl border border-slate-100">
             <div class="space-y-1 relative flex items-start gap-3">
               <div class="flex h-5 items-center mt-1">
                 <input id="edit-is_premium" type="checkbox" v-model="form.is_premium" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600" />
               </div>
               <div>
                  <Label for="edit-is_premium" class="font-bold cursor-pointer text-slate-800">Lisensi Premium</Label>
                  <p class="text-xs text-slate-500 font-medium">Berikan akses fitur tanpa batas</p>
               </div>
             </div>
             <div class="space-y-2">
               <Label class="font-bold text-slate-700 text-xs">Status Sistem</Label>
               <select v-model="form.status" class="w-full rounded-lg border-slate-200 bg-white h-9 text-sm font-medium focus:ring-teal-500 focus:border-teal-500">
                  <option value="active">Aktif beroperasi</option>
                  <option value="inactive">Non-Aktif (Diblokir)</option>
               </select>
             </div>
           </div>

           <DialogFooter class="pt-4 border-t border-slate-100 mt-2 gap-2 sm:gap-0">
             <Button type="button" variant="outline" @click="showEditModal = false" class="rounded-xl h-11 font-bold">Batal</Button>
             <Button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white rounded-xl h-11 font-bold px-8 shadow-md shadow-teal-500/20" :disabled="isSubmitting">
               <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
               Simpan Perubahan
             </Button>
           </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- DELETE CONFIRMATION MODAL -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[425px] p-6 rounded-2xl overflow-hidden border-0 shadow-2xl items-center text-center">
        <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-rose-100 mb-2">
            <Trash2 class="h-8 w-8 text-rose-600" />
        </div>
        <DialogTitle class="text-2xl font-bold text-slate-800">Peringatan Penghapusan!</DialogTitle>
        <DialogDescription class="text-base text-slate-600 mt-2">
          Anda sangat yakin ingin menghapus data rumah sakit <span class="font-bold text-rose-600 decoration-rose-300 underline underline-offset-4">{{ currentHospital?.name }}</span>? Tindakan ini tidak dapat dibatalkan!
        </DialogDescription>
        <DialogFooter class="mt-8 flex gap-3 sm:justify-center">
             <Button type="button" variant="outline" @click="showDeleteModal = false" class="rounded-xl h-11 w-full font-bold">Batal</Button>
             <Button type="button" @click="submitDelete" class="w-full bg-rose-600 hover:bg-rose-700 text-white rounded-xl h-11 font-bold shadow-md shadow-rose-500/20" :disabled="isSubmitting">
               <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
               Ya, Hapus Data!
             </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
    
    <!-- DETAIL/VIEW MODAL -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[500px] p-0 overflow-hidden rounded-2xl border-0 shadow-2xl">
        <DialogHeader class="p-6 bg-teal-600 border-b border-teal-700 text-left relative">
           <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-bl-[100px] pointer-events-none"></div>
           <Badge v-if="currentHospital?.is_premium" class="absolute top-6 right-6 bg-amber-400 text-amber-900 border-0 font-extrabold hover:bg-amber-400 shadow-md">⭐ PREMIUM</Badge>
           <DialogTitle class="text-2xl font-bold text-white pr-20">{{ currentHospital?.name }}</DialogTitle>
           <DialogDescription class="text-teal-100 font-medium">
             Informasi detail mengenai rumah sakit ini.
           </DialogDescription>
        </DialogHeader>
        <div class="p-6 space-y-6">
           <div class="grid grid-cols-2 gap-6">
              <div>
                 <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-2"><Mail class="w-3.5 h-3.5"/> Alamat Surel</p>
                 <p class="text-[15px] font-semibold text-slate-800">{{ currentHospital?.email || 'N/A' }}</p>
              </div>
              <div>
                 <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-2"><Phone class="w-3.5 h-3.5"/> Telepon</p>
                 <p class="text-[15px] font-semibold text-slate-800">{{ currentHospital?.phone || 'N/A' }}</p>
              </div>
           </div>
           <div>
              <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Alamat Terdaftar</p>
              <p class="text-[15px] font-semibold text-slate-800 leading-relaxed">{{ currentHospital?.address || 'Alamat belum diatur dalam sistem logistik.' }}</p>
           </div>
           <div class="grid grid-cols-2 gap-6 p-4 bg-slate-50 rounded-xl border border-slate-100">
              <div>
                 <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-2"><CalendarIcon class="w-3.5 h-3.5"/> Dibuat Pada</p>
                 <p class="text-sm font-semibold text-slate-700">{{ new Date(currentHospital?.created_at).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' }) }}</p>
              </div>
              <div>
                 <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">Berlaku Sampai</p>
                 <p class="text-sm font-semibold text-slate-700">{{ currentHospital?.subscription_active_until ? new Date(currentHospital?.subscription_active_until).toLocaleDateString('id-ID') : 'Lisensi Abadi (Selamanya)' }}</p>
              </div>
           </div>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-100 sm:justify-start">
             <Button type="button" variant="outline" @click="showDetailModal = false" class="rounded-xl font-bold bg-white">Tutup</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

  </DashboardLayout>
</template>
