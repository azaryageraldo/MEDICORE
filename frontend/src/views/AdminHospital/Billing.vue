<script setup>
import { ref, onMounted, h, computed } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, Receipt, CheckCircle2, XCircle, Loader2, DollarSign, CreditCard, Banknote, CalendarDays, User, PlusCircle, MinusCircle } from "lucide-vue-next";
import api from '@/services/api';

const billings = ref([]);
const patients = ref([]);
const appointments = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');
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

const currentBilling = ref(null);

const form = ref({
    patient_id: '',
    appointment_id: '',
    status: 'unpaid',
    payment_method: '',
    items: [
        { description: 'Biaya Konsultasi', amount: 0 }
    ]
});

const resetForm = () => {
    form.value = {
        patient_id: '',
        appointment_id: '',
        status: 'unpaid',
        payment_method: '',
        items: [
            { description: 'Biaya Konsultasi', amount: 0 }
        ]
    };
};

const addItem = () => {
    form.value.items.push({ description: '', amount: 0 });
};

const removeItem = (index) => {
    if (form.value.items.length > 1) {
        form.value.items.splice(index, 1);
    }
};

const formTotal = computed(() => {
    return form.value.items.reduce((sum, item) => sum + Number(item.amount || 0), 0);
});

const fetchDependencies = async () => {
    try {
        const [patientsRes, apptRes] = await Promise.all([
            api.get('/admin-hospital/patients?per_page=100'),
            api.get('/admin-hospital/appointments?per_page=100&status=completed') // Completed appts logic
        ]);
        patients.value = patientsRes.data.data;
        appointments.value = apptRes.data.data;
    } catch (error) {
        console.error("Gagal memuat data referensi:", error);
    }
};

const fetchBillings = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/billings?page=${page}&search=${searchQuery.value}`;
        if (statusFilter.value && statusFilter.value !== 'all') {
            url += `&status=${statusFilter.value}`;
        }
        const response = await api.get(url);
        billings.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat tagihan:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar tagihan dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchDependencies();
    fetchBillings();
});

const handleSearch = () => {
    fetchBillings(1);
};

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (billing) => {
    currentBilling.value = billing;
    form.value = { 
        patient_id: billing.patient_id?.toString() || '',
        appointment_id: billing.appointment_id?.toString() || '',
        status: billing.status || 'unpaid',
        payment_method: billing.payment_method || '',
        items: billing.items && billing.items.length > 0 
               ? billing.items.map(i => ({ description: i.description, amount: i.amount })) 
               : [{ description: '', amount: 0 }]
    };
    showEditModal.value = true;
};

const openDeleteModal = (billing) => {
    currentBilling.value = billing;
    showDeleteModal.value = true;
};

const openDetailModal = (billing) => {
    currentBilling.value = billing;
    showDetailModal.value = true;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/billings', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Tagihan pasien berhasil dibuat.');
        fetchBillings(1);
    } catch (error) {
        showNotification('error', 'Gagal Simpan', error.response?.data?.message || 'Mohon periksa isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/billings/${currentBilling.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Status & Data Tagihan diperbarui.');
        fetchBillings(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/billings/${currentBilling.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Tagihan telah dihapus permanen.');
        fetchBillings(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

const printInvoice = () => {
    window.print();
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};

const getStatusBadge = (status) => {
    const map = {
        'paid': 'bg-teal-50 text-teal-700 border-teal-200',
        'unpaid': 'bg-rose-50 text-rose-700 border-rose-200',
        'pending': 'bg-amber-50 text-amber-700 border-amber-200',
        'refunded': 'bg-slate-100 text-slate-700 border-slate-300'
    };
    return map[status] || 'bg-slate-50 text-slate-700 border-slate-200';
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'id',
        header: 'Invoice ID',
        cell: ({ row }) => h('span', { class: 'text-xs font-black font-mono text-slate-500' }, `INV-${row.original.id.toString().padStart(5, '0')}`)
    },
    {
        accessorKey: 'patient.name',
        header: 'Pasien & RM',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-indigo-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.patient?.name || 'Unknown'),
                h('p', { class: 'text-[11px] font-bold text-slate-500 tracking-wider' }, `RM: ${row.original.patient?.medical_record_number || '-'}`)
            ])
        ])
    },
    {
        accessorKey: 'total_amount',
        header: 'Total Tagihan',
        cell: ({ row }) => h('span', { class: 'text-sm font-black text-slate-800' }, formatCurrency(row.original.total_amount))
    },
    {
        accessorKey: 'status',
        header: 'Status & Metode',
        cell: ({ row }) => h('div', { class: 'flex flex-col gap-1' }, [
            h('span', { class: `inline-flex w-fit items-center gap-1.5 px-2 py-0.5 text-[10px] font-black uppercase tracking-widest border ${getStatusBadge(row.original.status)}` }, row.original.status),
            row.original.payment_method ? h('span', { class: 'text-[10px] font-bold text-slate-500 uppercase tracking-widest' }, `Via: ${row.original.payment_method}`) : null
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
        { label: 'Billing & Keuangan' },
        { label: 'Tagihan Pasien' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Billing & Keuangan</h1>
          <p class="text-slate-500 font-medium mt-1">Manajemen tagihan pasien, pembayaran asuransi, dan pembatalan (refund).</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari Pasien / RM..." 
                class="w-64 bg-white rounded-none border-slate-300"
             />
          </div>
          <Select v-model="statusFilter" @update:model-value="handleSearch">
            <SelectTrigger class="w-[160px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Semua Status" />
            </SelectTrigger>
            <SelectContent class="rounded-none z-[100]">
              <SelectGroup>
                <SelectItem value="all">Semua Status</SelectItem>
                <SelectItem value="unpaid">Unpaid</SelectItem>
                <SelectItem value="pending">Pending</SelectItem>
                <SelectItem value="paid">Paid</SelectItem>
                <SelectItem value="refunded">Refunded / Batal</SelectItem>
              </SelectGroup>
            </SelectContent>
          </Select>
          <Button @click="openCreateModal" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Buat Tagihan Baru
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="billings"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchBillings"
        />
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-indigo-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Receipt class="h-5 w-5 text-indigo-600" /> Buat Tagihan Pasien
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Rincian layanan akan dikalkulasi secara otomatis.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto custom-scrollbar">
            <div class="space-y-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Pasien</Label>
                        <Select v-model="form.patient_id">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                                <SelectValue placeholder="Pilih Pasien..." />
                            </SelectTrigger>
                            <SelectContent class="rounded-none max-h-[200px] z-[100]">
                                <SelectGroup>
                                    <SelectItem v-for="pt in patients" :key="pt.id" :value="pt.id.toString()">
                                        {{ pt.name }} (RM: {{ pt.medical_record_number }})
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tautkan Appointment (Opsional)</Label>
                        <Select v-model="form.appointment_id">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                                <SelectValue placeholder="Tanpa Appointment" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none max-h-[200px] z-[100]">
                                <SelectGroup>
                                    <SelectItem value="none">-- Tanpa Appointment --</SelectItem>
                                    <SelectItem v-for="apt in appointments" :key="apt.id" :value="apt.id.toString()">
                                        Antrian {{ apt.queue_number }} - {{ new Date(apt.appointment_date).toLocaleDateString('id-ID') }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Rincian Biaya -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Rincian Biaya (Item Tagihan)</h3>
                    
                    <div class="space-y-3">
                        <div v-for="(item, index) in form.items" :key="index" class="flex items-center gap-3">
                            <div class="flex-1 space-y-1">
                                <Input v-model="item.description" placeholder="Deskripsi (Konsultasi, Tindakan, Obat)" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
                            </div>
                            <div class="w-48 space-y-1">
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                    <Input v-model="item.amount" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-indigo-500 pl-8 font-mono" />
                                </div>
                            </div>
                            <Button type="button" @click="removeItem(index)" variant="ghost" size="icon" class="text-rose-500 hover:text-rose-700 hover:bg-rose-50" :disabled="form.items.length <= 1">
                                <MinusCircle class="h-5 w-5" />
                            </Button>
                        </div>
                    </div>

                    <Button type="button" @click="addItem" variant="outline" size="sm" class="mt-2 text-indigo-600 border-indigo-200 hover:bg-indigo-50 rounded-none uppercase tracking-widest text-[10px] font-bold">
                        <PlusCircle class="h-3 w-3 mr-1.5" /> Tambah Item
                    </Button>
                </div>

                <!-- Pembayaran -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50 p-6 border border-slate-200">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Tagihan</Label>
                            <Select v-model="form.status">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500 font-bold">
                                    <SelectValue placeholder="Status" />
                                </SelectTrigger>
                                <SelectContent class="rounded-none z-[100]">
                                    <SelectGroup>
                                        <SelectItem value="unpaid">Unpaid (Belum Bayar)</SelectItem>
                                        <SelectItem value="pending">Pending (Menunggu Verifikasi)</SelectItem>
                                        <SelectItem value="paid">Paid (Lunas)</SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-2" v-if="form.status === 'paid' || form.status === 'pending'">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Metode Pembayaran</Label>
                            <Select v-model="form.payment_method">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                                    <SelectValue placeholder="Pilih Metode" />
                                </SelectTrigger>
                                <SelectContent class="rounded-none z-[100]">
                                    <SelectGroup>
                                        <SelectItem value="Cash">Cash (Tunai)</SelectItem>
                                        <SelectItem value="Transfer">Bank Transfer</SelectItem>
                                        <SelectItem value="E-Wallet">E-Wallet (QRIS)</SelectItem>
                                        <SelectItem value="Asuransi">Asuransi / Penjamin</SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    
                    <!-- Grand Total Display -->
                    <div class="flex flex-col justify-center items-end bg-indigo-900 p-6 text-white">
                        <span class="text-xs font-black uppercase tracking-widest text-indigo-300 mb-1">Total Tagihan</span>
                        <span class="text-3xl font-black font-mono">{{ formatCurrency(formTotal) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Invoice</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit Tagihan / Update Pembayaran
            </DialogTitle>
            <span class="text-xs font-black font-mono text-slate-400">INV-{{ currentBilling?.id.toString().padStart(5, '0') }}</span>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto custom-scrollbar">
            <div class="space-y-8">
                <!-- Data Pasien Readonly -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-4 border border-slate-200 bg-white">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Pasien Terkait</p>
                        <p class="text-sm font-bold text-slate-800">{{ currentBilling?.patient?.name }}</p>
                    </div>
                    <div class="text-right md:text-left">
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Tanggal Dibuat</p>
                        <p class="text-sm font-bold text-slate-800">{{ new Date(currentBilling?.created_at).toLocaleDateString('id-ID') }}</p>
                    </div>
                </div>

                <!-- Rincian Biaya -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Rincian Biaya (Item Tagihan)</h3>
                    
                    <div class="space-y-3">
                        <div v-for="(item, index) in form.items" :key="index" class="flex items-center gap-3">
                            <div class="flex-1 space-y-1">
                                <Input v-model="item.description" placeholder="Deskripsi" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                            </div>
                            <div class="w-48 space-y-1">
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                    <Input v-model="item.amount" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-amber-500 pl-8 font-mono" />
                                </div>
                            </div>
                            <Button type="button" @click="removeItem(index)" variant="ghost" size="icon" class="text-rose-500 hover:text-rose-700 hover:bg-rose-50" :disabled="form.items.length <= 1">
                                <MinusCircle class="h-5 w-5" />
                            </Button>
                        </div>
                    </div>

                    <Button type="button" @click="addItem" variant="outline" size="sm" class="mt-2 text-amber-600 border-amber-200 hover:bg-amber-50 rounded-none uppercase tracking-widest text-[10px] font-bold">
                        <PlusCircle class="h-3 w-3 mr-1.5" /> Tambah Item
                    </Button>
                </div>

                <!-- Pembayaran -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50 p-6 border border-slate-200">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Pembayaran</Label>
                            <Select v-model="form.status">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500 font-bold">
                                    <SelectValue placeholder="Status" />
                                </SelectTrigger>
                                <SelectContent class="rounded-none z-[100]">
                                    <SelectGroup>
                                        <SelectItem value="unpaid">Unpaid (Belum Bayar)</SelectItem>
                                        <SelectItem value="pending">Pending (Menunggu Verifikasi)</SelectItem>
                                        <SelectItem value="paid">Paid (Lunas)</SelectItem>
                                        <SelectItem value="refunded">Refunded (Dibatalkan)</SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-2" v-if="form.status === 'paid' || form.status === 'pending' || form.status === 'refunded'">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Metode Pembayaran</Label>
                            <Select v-model="form.payment_method">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                    <SelectValue placeholder="Pilih Metode" />
                                </SelectTrigger>
                                <SelectContent class="rounded-none z-[100]">
                                    <SelectGroup>
                                        <SelectItem value="Cash">Cash (Tunai)</SelectItem>
                                        <SelectItem value="Transfer">Bank Transfer</SelectItem>
                                        <SelectItem value="E-Wallet">E-Wallet (QRIS)</SelectItem>
                                        <SelectItem value="Asuransi">Asuransi / Penjamin</SelectItem>
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    
                    <div class="flex flex-col justify-center items-end bg-amber-100 p-6 border border-amber-200 text-amber-900">
                        <span class="text-xs font-black uppercase tracking-widest text-amber-700 mb-1">Total Tagihan Baru</span>
                        <span class="text-3xl font-black font-mono">{{ formatCurrency(formTotal) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showEditModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitEdit" :disabled="isSubmitting" class="bg-amber-500 hover:bg-amber-600 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Update Status & Invoice</span>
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
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Hapus Invoice?</DialogTitle>
            <DialogDescription class="text-slate-500 font-medium">
                Apakah Anda yakin ingin menghapus permanen invoice milik <strong class="text-slate-800">{{ currentBilling?.patient?.name }}</strong>? Sebaiknya gunakan status <strong>Refunded</strong> untuk catatan audit.
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
            <Button variant="outline" @click="showDeleteModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Batal</Button>
            <Button @click="submitDelete" :disabled="isSubmitting" class="bg-red-600 hover:bg-red-700 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Ya, Hapus Permanen</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Detail Modal -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[600px] rounded-none p-0 overflow-hidden border-t-8 border-t-indigo-900 bg-white print-area">
        <!-- Invoice Header -->
        <div class="p-8 pb-4 flex justify-between items-start">
            <div>
                <h2 class="text-3xl font-black text-slate-800 tracking-tighter uppercase">INVOICE</h2>
                <p class="text-sm font-bold text-slate-500 font-mono mt-1">INV-{{ currentBilling?.id?.toString().padStart(5, '0') }}</p>
            </div>
            <div class="text-right">
                <span :class="`inline-flex items-center px-4 py-1.5 text-xs font-black uppercase tracking-widest border ${getStatusBadge(currentBilling?.status)}`">
                    {{ currentBilling?.status }}
                </span>
                <p class="text-[10px] font-bold text-slate-400 mt-2 uppercase tracking-widest">
                    Terbit: {{ currentBilling?.created_at ? new Date(currentBilling.created_at).toLocaleDateString('id-ID') : '-' }}
                </p>
            </div>
        </div>

        <div class="px-8 py-6 border-y border-slate-100 bg-slate-50">
            <div class="grid grid-cols-2 gap-6">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Ditagihkan Kepada:</p>
                    <p class="text-base font-bold text-slate-800">{{ currentBilling?.patient?.name }}</p>
                    <p class="text-xs font-medium text-slate-600">RM: {{ currentBilling?.patient?.medical_record_number }}</p>
                </div>
                <div class="text-right">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Metode Pembayaran:</p>
                    <p class="text-base font-bold text-slate-800">{{ currentBilling?.payment_method || '-' }}</p>
                    <p v-if="currentBilling?.paid_at" class="text-xs font-medium text-teal-600 mt-1">
                        Lunas pada: {{ new Date(currentBilling.paid_at).toLocaleString('id-ID') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Invoice Items -->
        <div class="px-8 py-6">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b-2 border-slate-800 text-[10px] font-black uppercase tracking-widest text-slate-500">
                        <th class="py-2 w-2/3">Deskripsi Layanan / Item</th>
                        <th class="py-2 w-1/3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <tr v-for="item in currentBilling?.items" :key="item.id" class="border-b border-slate-100 last:border-0">
                        <td class="py-4 font-medium text-slate-700">{{ item.description }}</td>
                        <td class="py-4 font-bold text-slate-800 text-right font-mono">{{ formatCurrency(item.amount) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Grand Total -->
        <div class="p-8 pt-0 flex justify-end">
            <div class="w-1/2 bg-slate-900 text-white p-4 text-right">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Total Tagihan (IDR)</p>
                <p class="text-2xl font-black font-mono">{{ formatCurrency(currentBilling?.total_amount || 0) }}</p>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 print-controls">
            <Button variant="outline" @click="showDetailModal = false" class="rounded-none uppercase tracking-widest text-xs font-bold">Tutup Invoice</Button>
            <Button @click="printInvoice" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none uppercase tracking-widest text-xs font-bold">
                Cetak / Print PDF
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </DashboardLayout>
</template>

<style>
@media print {
  body * {
    visibility: hidden !important;
  }
  .print-area, .print-area * {
    visibility: visible !important;
  }
  .print-area {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    margin: 0;
    padding: 20px;
    border: none;
    background: white;
  }
  .print-controls, .print-controls * {
    display: none !important;
  }
  [role="dialog"] button[aria-label="Close"] {
    display: none !important;
  }
}
</style>
