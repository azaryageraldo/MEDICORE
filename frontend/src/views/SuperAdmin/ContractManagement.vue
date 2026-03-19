<script setup>
import { ref, onMounted, reactive, h, computed } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Plus, Edit, Trash2, Download, FileText, Loader2, CheckCircle2, XCircle } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { 
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select'
import api from '@/services/api';

const contracts = ref([]);
const hospitals = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);
const isFormDialogOpen = ref(false);
const isDeleteDialogOpen = ref(false);
const editingContract = ref(null);
const contractToDelete = ref(null);

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    setTimeout(() => {
        notification.value.show = false;
    }, 3000);
};

const form = reactive({
  hospital_id: '',
  service_type: '',
  duration_months: 12,
  start_date: '',
  end_date: '',
  notes: '',
  status: 'pending',
  document: null,
});

const fetchContracts = async () => {
  isLoading.value = true;
  try {
    const response = await api.get('/superadmin/contracts');
    contracts.value = response.data.data;
  } catch (error) {
    console.error('Error fetching contracts:', error);
    showNotification('error', 'Gagal Memuat', 'Tidak dapat mengambil data kontrak dari server.');
  } finally {
    isLoading.value = false;
  }
};

const fetchHospitals = async () => {
  try {
    const response = await api.get('/superadmin/hospitals/list');
    hospitals.value = response.data;
  } catch (error) {
    console.error('Error fetching hospitals:', error);
  }
};

const resetForm = () => {
    editingContract.value = null;
    form.hospital_id = '';
    form.service_type = '';
    form.duration_months = 12;
    form.start_date = '';
    form.end_date = '';
    form.notes = '';
    form.status = 'pending';
    form.document = null;
    const fileInput = document.querySelector('input[type="file"]');
    if (fileInput) fileInput.value = '';
};

const openFormDialog = (contract = null) => {
  resetForm();
  if (contract) {
    editingContract.value = { ...contract };
    form.hospital_id = contract.hospital_id;
    form.service_type = contract.service_type;
    form.duration_months = contract.duration_months;
    form.start_date = contract.start_date.split('T')[0];
    form.end_date = contract.end_date.split('T')[0];
    form.notes = contract.notes;
    form.status = contract.status;
  }
  isFormDialogOpen.value = true;
};

const handleFileUpload = (event) => {
  const file = event.target.files[0];
  if (file) {
    form.document = file;
  }
};

const handleSubmit = async () => {
  isSubmitting.value = true;
  const formData = new FormData();
  Object.keys(form).forEach(key => {
    if (form[key] !== null) {
      formData.append(key, form[key]);
    }
  });

  if (editingContract.value) {
    formData.append('_method', 'PUT');
  }

  const url = editingContract.value 
    ? `/superadmin/contracts/${editingContract.value.id}` 
    : '/superadmin/contracts';
  
  try {
    await api.post(url, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    
    showNotification('success', 'Berhasil', `Kontrak berhasil ${editingContract.value ? 'diperbarui' : 'ditambahkan'}.`);
    fetchContracts();
    isFormDialogOpen.value = false;
  } catch (error) {
    showNotification('error', 'Gagal', error.response?.data?.message || 'Terjadi kesalahan saat menyimpan data.');
  } finally {
    isSubmitting.value = false;
  }
};

const confirmDelete = (contract) => {
  contractToDelete.value = contract;
  isDeleteDialogOpen.value = true;
};

const deleteContract = async () => {
    if (!contractToDelete.value) return;
    isSubmitting.value = true;
    try {
        await api.delete(`/superadmin/contracts/${contractToDelete.value.id}`);
        showNotification('success', 'Berhasil', 'Kontrak telah dihapus dari sistem.');
        fetchContracts();
    } catch (error) {
        showNotification('error', 'Gagal Hapus', 'Data tidak dapat dihapus saat ini.');
    } finally {
        isDeleteDialogOpen.value = false;
        isSubmitting.value = false;
        contractToDelete.value = null;
    }
};

const downloadDocument = async (contract) => {
    try {
        const response = await api.get(`/superadmin/contracts/${contract.id}/download`, {
            responseType: 'blob',
        });
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        const contentDisposition = response.headers['content-disposition'];
        let fileName = 'kontrak.pdf';
        if (contentDisposition) {
            const fileNameMatch = contentDisposition.match(/filename="(.+)"/);
            if (fileNameMatch && fileNameMatch.length === 2)
                fileName = fileNameMatch[1];
        }
        link.href = url;
        link.setAttribute('download', fileName);
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch (error)
        {
        showNotification('error', 'Gagal Unduh', 'Tidak dapat mengunduh dokumen saat ini.');
    }
};

const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = { day: '2-digit', month: 'short', year: 'numeric' };
  return new Date(dateString).toLocaleDateString('id-ID', options);
};

const statusClasses = {
    active: 'text-teal-700 bg-teal-50 border-teal-200',
    pending: 'text-amber-700 bg-amber-50 border-amber-200',
    expired: 'text-rose-700 bg-rose-50 border-rose-200',
};

const statusLabels = {
    active: 'AKTIF',
    pending: 'PENDING',
    expired: 'KEDALUWARSA',
};

const columns = [
  {
    accessorKey: 'hospital.name',
    header: 'Nama Rumah Sakit',
    cell: ({ row }) => h('div', { class: 'font-bold text-slate-800' }, row.original.hospital.name),
  },
  {
    id: 'period',
    header: 'Masa Kontrak',
    cell: ({ row }) => h('div', { class: 'flex flex-col text-sm' }, [
        h('span', { class: 'font-semibold text-slate-600' }, `${formatDate(row.original.start_date)}`),
        h('span', { class: 'text-xs text-slate-400' }, `s/d ${formatDate(row.original.end_date)}`),
    ]),
  },
  {
    accessorKey: 'service_type',
    header: 'Jenis Layanan',
    cell: ({ row }) => h('span', { class: 'text-sm text-slate-600' }, row.original.service_type),
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }) => h('span', { 
        class: `px-3 py-1 rounded-sm text-xs font-bold border ${statusClasses[row.original.status] || ''}` 
      }, statusLabels[row.original.status] || row.original.status.toUpperCase()),
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-1' }, [
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-teal-600 hover:bg-teal-50', onClick: () => openFormDialog(row.original), title: 'Edit' }, () => h(Edit, { class: 'h-4 w-4' })),
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-blue-600 hover:bg-blue-50', disabled: !row.original.document_path, onClick: () => downloadDocument(row.original), title: 'Download Dokumen' }, () => h(Download, { class: 'h-4 w-4' })),
       h(Button, { variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-rose-600 hover:bg-rose-50', onClick: () => confirmDelete(row.original), title: 'Hapus' }, () => h(Trash2, { class: 'h-4 w-4' })),
    ])
  }
];

const statusFilter = ref('all');
const filteredContracts = computed(() => {
    if (statusFilter.value === 'all') return contracts.value;
    return contracts.value.filter(c => c.status === statusFilter.value);
});


onMounted(() => {
  fetchContracts();
  fetchHospitals();
});
</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6 w-full">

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
             <span class="text-slate-800">Manajemen Kontrak</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <FileText class="h-7 w-7 text-teal-600" />
            Manajemen Kontrak RS
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Kelola data kontrak kerjasama layanan dengan semua rumah sakit partner.
          </p>
        </div>
        <div class="flex items-center shrink-0">
          <Button @click="openFormDialog()" class="bg-teal-600 hover:bg-teal-700 text-white font-bold h-10 px-6 rounded-sm uppercase tracking-wider text-xs">
            <Plus class="mr-2 h-4 w-4" /> Tambah Kontrak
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
                    <option value="pending">Pending</option>
                    <option value="expired">Kedaluwarsa</option>
                </select>
            </div>
            <div class="text-xs font-bold text-slate-400">Total: {{ filteredContracts.length }} Kontrak</div>
        </div>

        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
            <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Memuat Data...</p>
        </div>
        
        <div v-else class="p-4">
            <DataTable :data="filteredContracts" :columns="columns" searchPlaceholder="Cari nama RS atau layanan..." />
        </div>
      </div>

      <!-- Form Dialog -->
      <Dialog :open="isFormDialogOpen" @update:open="isFormDialogOpen = $event">
        <DialogContent class="sm:max-w-[700px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
          <DialogHeader class="p-6 bg-white border-b border-slate-100">
            <DialogTitle class="text-lg font-black flex items-center gap-2 text-slate-800 uppercase tracking-wide">
              <Edit v-if="editingContract" class="h-5 w-5 text-teal-600" />
              <FileText v-else class="h-5 w-5 text-teal-600" />
              {{ editingContract ? 'Edit Detail Kontrak' : 'Registrasi Kontrak Baru' }}
            </DialogTitle>
            <DialogDescription class="text-xs font-medium text-slate-500 uppercase tracking-wider mt-1">
              {{ editingContract ? 'Perbarui informasi kontrak di bawah ini.' : 'Lengkapi semua detail yang diperlukan untuk kontrak baru.' }}
            </DialogDescription>
          </DialogHeader>
          <form @submit.prevent="handleSubmit" class="p-6 bg-slate-50/50">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-slate-700 uppercase">Rumah Sakit <span class="text-rose-500">*</span></Label>
                    <Select v-model="form.hospital_id">
                        <SelectTrigger class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm">
                            <SelectValue placeholder="Pilih Rumah Sakit" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="hospital in hospitals" :key="hospital.id" :value="hospital.id">
                            {{ hospital.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-slate-700 uppercase">Jenis Layanan <span class="text-rose-500">*</span></Label>
                    <Input v-model="form.service_type" required class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" placeholder="Contoh: Sistem Manajemen Pasien" />
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-slate-700 uppercase">Tanggal Mulai <span class="text-rose-500">*</span></Label>
                    <Input type="date" v-model="form.start_date" required class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" />
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-slate-700 uppercase">Tanggal Berakhir <span class="text-rose-500">*</span></Label>
                    <Input type="date" v-model="form.end_date" required class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" />
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-slate-700 uppercase">Status Kontrak</Label>
                    <Select v-model="form.status">
                        <SelectTrigger class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm">
                            <SelectValue placeholder="Pilih Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="active">Aktif</SelectItem>
                            <SelectItem value="pending">Pending</SelectItem>
                            <SelectItem value="expired">Kedaluwarsa</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold text-slate-700 uppercase">Dokumen Kontrak (.pdf)</Label>
                    <Input type="file" @change="handleFileUpload" accept=".pdf" class="text-sm file:mr-4 file:py-2 file:px-4 file:rounded-sm file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100" />
                    <p v-if="editingContract && editingContract.document_path" class="text-xs text-slate-500 mt-1">Kosongkan jika tidak ingin mengubah dokumen.</p>
                </div>

                <div class="md:col-span-2 space-y-1.5">
                    <Label class="text-xs font-bold text-slate-700 uppercase">Catatan</Label>
                    <Textarea v-model="form.notes" rows="3" class="w-full rounded-sm bg-white border border-slate-200 px-3 py-2 text-sm focus:border-teal-500 outline-none focus:ring-1 focus:ring-teal-500" placeholder="Catatan internal atau detail penting lainnya..."></Textarea>
                </div>
            </div>

            <DialogFooter class="pt-6 mt-6 border-t border-slate-200 flex justify-end gap-3">
                <Button type="button" variant="outline" @click="isFormDialogOpen = false" class="rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
                <Button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs px-8" :disabled="isSubmitting">
                <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                {{ editingContract ? 'Simpan Perubahan' : 'Simpan Kontrak' }}
                </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
      
      <!-- Confirmation Dialog for Delete -->
      <Dialog :open="isDeleteDialogOpen" @update:open="isDeleteDialogOpen = $event">
        <DialogContent class="sm:max-w-[400px] p-6 rounded-sm border border-slate-200 shadow-xl items-center text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-rose-100 mb-4">
                <Trash2 class="h-8 w-8 text-rose-600" />
            </div>
            <DialogTitle class="text-xl font-black text-slate-800 uppercase tracking-wide">Anda Yakin?</DialogTitle>
            <DialogDescription class="text-sm text-slate-600 mt-2 font-medium">
            Tindakan ini akan menghapus kontrak untuk <span class="font-bold text-rose-600 uppercase">{{ contractToDelete?.hospital.name }}</span> secara permanen.
            </DialogDescription>
            <div class="mt-8 flex gap-3 w-full">
                <Button type="button" variant="outline" @click="isDeleteDialogOpen = false" class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
                <Button type="button" @click="deleteContract" class="flex-1 bg-rose-600 hover:bg-rose-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs" :disabled="isSubmitting">
                <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                Hapus Permanen
                </Button>
            </div>
        </DialogContent>
      </Dialog>
    </div>
  </DashboardLayout>
</template>
