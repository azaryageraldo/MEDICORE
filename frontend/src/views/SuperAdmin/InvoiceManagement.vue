<script setup>
import { ref, onMounted, reactive, h, computed } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Plus, CheckCircle2, XCircle, Loader2, FileText, DollarSign, UploadCloud, Eye } from 'lucide-vue-next';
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
} from '@/components/ui/select';
import api from '@/services/api';

const invoices = ref([]);
const hospitals = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);
const isFormDialogOpen = ref(false);
const isVerifyDialogOpen = ref(false);

const editingInvoice = ref(null);

const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    setTimeout(() => { notification.value.show = false; }, 3000);
};

const form = reactive({
  hospital_id: '',
  amount: '',
  description: '',
  due_date: '',
});

const verifyForm = reactive({
  status: '',
  proof: null,
});

const getStorageUrl = (path) => {
    const baseUrl = import.meta.env.VITE_API_URL?.replace('/api', '') || 'http://localhost:8000';
    return `${baseUrl}/storage/${path}`;
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
};

const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = { day: '2-digit', month: 'short', year: 'numeric' };
  return new Date(dateString).toLocaleDateString('id-ID', options);
};

const fetchInvoices = async () => {
  isLoading.value = true;
  try {
    const response = await api.get('/superadmin/invoices');
    invoices.value = response.data.data;
  } catch (error) {
    showNotification('error', 'Gagal Memuat', 'Tidak dapat mengambil data invoice dari server.');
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

const openFormDialog = () => {
  form.hospital_id = '';
  form.amount = '';
  form.description = '';
  form.due_date = '';
  isFormDialogOpen.value = true;
};

const openVerifyDialog = (invoice) => {
  editingInvoice.value = invoice;
  verifyForm.status = invoice.status;
  verifyForm.proof = null;
  const fileInput = document.getElementById('proofUpload');
  if (fileInput) fileInput.value = '';
  isVerifyDialogOpen.value = true;
};

const handleProofUpload = (event) => {
  const file = event.target.files[0];
  if (file) {
    verifyForm.proof = file;
  }
};

const handleCreateSubmit = async () => {
  isSubmitting.value = true;
  try {
    await api.post('/superadmin/invoices', form);
    showNotification('success', 'Berhasil', 'Invoice baru berhasil dibuat.');
    fetchInvoices();
    isFormDialogOpen.value = false;
  } catch (error) {
    showNotification('error', 'Gagal', error.response?.data?.message || 'Terjadi kesalahan saat menyimpan invoice.');
  } finally {
    isSubmitting.value = false;
  }
};

const handleVerifySubmit = async () => {
  isSubmitting.value = true;
  const formData = new FormData();
  formData.append('status', verifyForm.status);
  if (verifyForm.proof) {
    formData.append('proof', verifyForm.proof);
  }

  try {
    await api.post(`/superadmin/invoices/${editingInvoice.value.id}/status`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    showNotification('success', 'Berhasil', 'Status pembayaran berhasil diperbarui.');
    fetchInvoices();
    isVerifyDialogOpen.value = false;
  } catch (error) {
    showNotification('error', 'Gagal', error.response?.data?.message || 'Gagal memperbarui status invoice.');
  } finally {
    isSubmitting.value = false;
  }
};

const statusClasses = {
    'unpaid': 'text-rose-700 bg-rose-50 border-rose-200',
    'pending_verification': 'text-amber-700 bg-amber-50 border-amber-200',
    'paid': 'text-teal-700 bg-teal-50 border-teal-200',
};

const statusLabels = {
    'unpaid': 'BELUM LUNAS',
    'pending_verification': 'MENUNGGU VERIFIKASI',
    'paid': 'LUNAS',
};

const columns = [
  {
    accessorKey: 'hospital.name',
    header: 'Nama Rumah Sakit',
    cell: ({ row }) => h('div', { class: 'font-bold text-slate-800' }, row.original.hospital?.name || '-'),
  },
  {
    accessorKey: 'description',
    header: 'Deskripsi Invoice',
    cell: ({ row }) => h('span', { class: 'text-sm text-slate-600' }, row.original.description),
  },
  {
    accessorKey: 'amount',
    header: 'Nominal',
    cell: ({ row }) => h('span', { class: 'text-sm font-bold text-teal-700 bg-teal-50 px-2 py-1 rounded-sm' }, formatCurrency(row.original.amount)),
  },
  {
    accessorKey: 'due_date',
    header: 'Jatuh Tempo',
    cell: ({ row }) => h('span', { class: 'text-sm font-medium text-slate-600' }, formatDate(row.original.due_date)),
  },
  {
    accessorKey: 'status',
    header: 'Status Pembayaran',
    cell: ({ row }) => h('span', { 
        class: `px-3 py-1 rounded-sm text-xs font-bold border ${statusClasses[row.original.status] || ''}` 
      }, statusLabels[row.original.status] || row.original.status.toUpperCase()),
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: ({ row }) => {
        const actions = [];
        
        actions.push(
            h(Button, { variant: 'ghost', size: 'sm', class: 'h-8 px-2 rounded-sm text-blue-600 hover:bg-blue-50 font-semibold text-xs uppercase', onClick: () => openVerifyDialog(row.original), title: 'Verifikasi & Status' }, () => [
                h(CheckCircle2, { class: 'h-4 w-4 mr-1' }), ' Verifikasi'
            ])
        );

        if (row.original.proof_path) {
            actions.push(
                h('a', { 
                    href: getStorageUrl(row.original.proof_path), 
                    target: '_blank',
                    class: 'inline-flex items-center justify-center whitespace-nowrap rounded-sm text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 h-8 px-2 text-teal-600 hover:bg-teal-50',
                    title: 'Lihat Bukti'
                }, [h(Eye, { class: 'h-4 w-4 mr-1' }), ' Bukti'])
            );
        }

        return h('div', { class: 'flex items-center gap-2' }, actions);
    }
  }
];

const statusFilter = ref('all');
const filteredInvoices = computed(() => {
    if (statusFilter.value === 'all') return invoices.value;
    return invoices.value.filter(c => c.status === statusFilter.value);
});

onMounted(() => {
  fetchInvoices();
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
             <span class="text-slate-800">Manajemen Tagihan</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <DollarSign class="h-7 w-7 text-teal-600" />
            Daftar Invoice
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Kelola tagihan pembayaran, lihat status invoice, dan verifikasi pembayaran dari rumah sakit.
          </p>
        </div>
        <div class="flex items-center shrink-0">
          <Button @click="openFormDialog()" class="bg-teal-600 hover:bg-teal-700 text-white font-bold h-10 px-6 rounded-sm uppercase tracking-wider text-xs">
            <Plus class="mr-2 h-4 w-4" /> Buat Invoice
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
                    <option value="unpaid">Belum Lunas</option>
                    <option value="pending_verification">Menunggu Verifikasi</option>
                    <option value="paid">Lunas</option>
                </select>
            </div>
            <div class="text-xs font-bold text-slate-400">Total: {{ filteredInvoices.length }} Invoice</div>
        </div>

        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
            <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Memuat Data...</p>
        </div>
        
        <div v-else class="p-4">
            <DataTable :data="filteredInvoices" :columns="columns" searchPlaceholder="Cari invoice atau rumah sakit..." />
        </div>
      </div>

      <!-- Form Buat Invoice Dialog -->
      <Dialog :open="isFormDialogOpen" @update:open="isFormDialogOpen = $event">
        <DialogContent class="sm:max-w-[500px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
          <DialogHeader class="p-6 bg-white border-b border-slate-100">
            <DialogTitle class="text-lg font-black flex items-center gap-2 text-slate-800 uppercase tracking-wide">
              <FileText class="h-5 w-5 text-teal-600" />
              Buat Invoice Baru
            </DialogTitle>
            <DialogDescription class="text-xs font-medium text-slate-500 uppercase tracking-wider mt-1">
              Lengkapi detail tagihan yang akan dikirimkan ke rumah sakit.
            </DialogDescription>
          </DialogHeader>
          <form @submit.prevent="handleCreateSubmit" class="p-6 bg-slate-50/50 space-y-4">
            <div class="space-y-1.5">
                <Label class="text-xs font-bold text-slate-700 uppercase">Pilih Rumah Sakit <span class="text-rose-500">*</span></Label>
                <Select v-model="form.hospital_id" required>
                    <SelectTrigger class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm">
                        <SelectValue placeholder="Pilih Rumah Sakit" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="hospital in hospitals" :key="hospital.id" :value="hospital.id.toString()">
                          {{ hospital.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-bold text-slate-700 uppercase">Nominal Tagihan (Rp) <span class="text-rose-500">*</span></Label>
                <Input type="number" v-model="form.amount" required min="0" class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm font-semibold text-slate-800" placeholder="Contoh: 1500000" />
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-bold text-slate-700 uppercase">Deskripsi Tagihan <span class="text-rose-500">*</span></Label>
                <Textarea v-model="form.description" required rows="3" class="w-full rounded-sm bg-white border border-slate-200 px-3 py-2 text-sm focus:border-teal-500 outline-none focus:ring-1 focus:ring-teal-500" placeholder="Contoh: Pembayaran layanan bulan Maret 2026..."></Textarea>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-bold text-slate-700 uppercase">Tanggal Jatuh Tempo <span class="text-rose-500">*</span></Label>
                <Input type="date" v-model="form.due_date" required class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm" />
            </div>

            <DialogFooter class="pt-6 mt-6 border-t border-slate-200 flex justify-end gap-3">
                <Button type="button" variant="outline" @click="isFormDialogOpen = false" class="rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
                <Button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs px-8" :disabled="isSubmitting || !form.hospital_id">
                    <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                    Buat Invoice
                </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
      
      <!-- Form Verifikasi / Update Status Dialog -->
      <Dialog :open="isVerifyDialogOpen" @update:open="isVerifyDialogOpen = $event">
        <DialogContent class="sm:max-w-[450px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
          <DialogHeader class="p-6 bg-white border-b border-slate-100">
            <DialogTitle class="text-lg font-black flex items-center gap-2 text-slate-800 uppercase tracking-wide">
              <CheckCircle2 class="h-5 w-5 text-teal-600" />
              Verifikasi Pembayaran
            </DialogTitle>
            <DialogDescription class="text-xs font-medium text-slate-500 uppercase tracking-wider mt-1">
              Perbarui status tagihan dan unggah bukti transfer.
            </DialogDescription>
          </DialogHeader>
          <form @submit.prevent="handleVerifySubmit" class="p-6 bg-slate-50/50 space-y-4">
             <div class="p-3 bg-white border border-slate-200 rounded-sm mb-4">
                 <p class="text-xs text-slate-500 font-bold uppercase mb-1">Detail Tagihan:</p>
                 <p class="text-sm font-semibold text-slate-800">{{ editingInvoice?.hospital?.name }}</p>
                 <p class="text-xs text-slate-600 mb-2">{{ editingInvoice?.description }}</p>
                 <p class="text-lg font-black text-teal-700 bg-teal-50 px-3 py-1 inline-block rounded-sm">{{ formatCurrency(editingInvoice?.amount || 0) }}</p>
             </div>

             <div class="space-y-1.5">
                <Label class="text-xs font-bold text-slate-700 uppercase">Status Pembayaran</Label>
                <Select v-model="verifyForm.status" required>
                    <SelectTrigger class="h-9 rounded-sm bg-white border-slate-200 focus:border-teal-500 text-sm">
                        <SelectValue placeholder="Pilih Status" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="unpaid">Belum Lunas</SelectItem>
                        <SelectItem value="pending_verification">Menunggu Verifikasi</SelectItem>
                        <SelectItem value="paid">Lunas</SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-bold text-slate-700 uppercase">Unggah Bukti Transfer</Label>
                <div class="flex items-center gap-2">
                    <Input id="proofUpload" type="file" @change="handleProofUpload" accept="image/jpeg,image/png,image/jpg,application/pdf" class="text-sm file:mr-4 file:py-2 file:px-4 file:rounded-sm file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100" />
                </div>
                <p class="text-xs text-slate-500 mt-1">Kosongkan jika tidak ada bukti yang ingin diunggah.</p>
            </div>

            <DialogFooter class="pt-6 mt-6 border-t border-slate-200 flex justify-end gap-3">
                <Button type="button" variant="outline" @click="isVerifyDialogOpen = false" class="rounded-sm h-10 font-bold uppercase tracking-wider text-xs">Batal</Button>
                <Button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs px-6" :disabled="isSubmitting">
                    <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                    Simpan Perubahan
                </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  </DashboardLayout>
</template>
