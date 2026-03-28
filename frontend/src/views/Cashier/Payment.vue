<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Search, Loader2, CreditCard, CheckCircle2, AlertTriangle, User, Calendar, Receipt, FileText } from "lucide-vue-next";
import cashierPaymentService from '@/services/cashierPaymentService';

// Tabs State
const activeTab = ref('pending'); // 'pending' or 'history'

// State for Pending Payments
const pending = ref({ data: [], current_page: 1, last_page: 1 });
const loadingPending = ref(false);
const filterPending = ref({ search: '' });

// State for Payment History
const history = ref({ data: [], current_page: 1, last_page: 1 });
const loadingHistory = ref(false);
const filterHistory = ref({ search: '', payment_method: '' });

// Payment Modal
const paymentModal = ref({
    show: false,
    loading: false,
    billingId: null,
    totalAmount: 0,
    patientName: '',
    form: {
        payment_method: 'Cash',
        amount_paid: 0
    }
});

const paymentMethods = [
    'Cash',
    'Transfer Bank',
    'Kartu Kredit/Debit',
    'E-Wallet'
];

// Detail Modal
const detailModal = ref({
    show: false,
    loading: false,
    data: null
});

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    setTimeout(() => { notification.value.show = false; }, 3000);
};

const extractPage = (pageVal) => typeof pageVal === 'number' ? pageVal : 1;

// Format Utilities
const formatCurrency = (value) => {
    if (value === undefined || value === null) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric', month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
};

// --- DATATABLE CONFIGS ---

const pendingColumns = [
    {
        accessorKey: 'id',
        header: 'ID Tagihan',
        cell: ({ row }) => h('div', { class: 'font-black text-slate-700 uppercase tracking-widest' }, `INV-${row.original.id}`)
    },
    {
        accessorKey: 'patient.name',
        header: 'Pasien',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-8 w-8 bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-4 w-4 text-slate-500' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase tracking-tight' }, row.original.patient?.name || 'Umum'),
            ])
        ])
    },
    {
        accessorKey: 'created_at',
        header: 'Tanggal Dibuat',
        cell: ({ row }) => h('div', { class: 'text-xs font-bold text-slate-600' }, formatDate(row.original.created_at))
    },
    {
        accessorKey: 'total_amount',
        header: 'Total',
        cell: ({ row }) => h('div', { class: 'text-sm font-black text-slate-800' }, formatCurrency(row.original.total_amount))
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => {
            const status = row.original.status;
            let badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
            let label = 'BELUM LUNAS';
            if (status === 'partial') {
                badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                label = 'SEBAGIAN';
            }
            return h('span', { class: `inline-flex px-2 py-1 border text-[10px] font-black uppercase tracking-widest ${badgeClass}` }, label);
        }
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'outline', 
                size: 'sm', 
                onClick: () => openDetail(row.original.id), 
                class: 'rounded-none border-slate-200 text-slate-700 hover:bg-slate-50 uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(FileText, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Detail']),
            h(Button, { 
                variant: 'default', 
                size: 'sm', 
                onClick: () => openPaymentModal(row.original), 
                class: 'rounded-none bg-teal-600 hover:bg-teal-700 text-white uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(CreditCard, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Proses Pembayaran'])
        ])
    }
];

const historyColumns = [
    {
        accessorKey: 'id',
        header: 'ID Tagihan',
        cell: ({ row }) => h('div', { class: 'font-black text-slate-700 uppercase tracking-widest' }, `INV-${row.original.id}`)
    },
    {
        accessorKey: 'patient.name',
        header: 'Pasien',
        cell: ({ row }) => h('p', { class: 'text-sm font-black text-slate-800 uppercase tracking-tight' }, row.original.patient?.name || '-')
    },
    {
        accessorKey: 'paid_at',
        header: 'Waktu Bayar',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
            h(Calendar, { class: 'h-4 w-4 text-slate-400' }),
            h('span', { class: 'text-xs font-bold text-slate-700' }, formatDate(row.original.paid_at))
        ])
    },
    {
        accessorKey: 'payment_method',
        header: 'Metode',
        cell: ({ row }) => h('span', { class: 'inline-flex px-2 py-1 bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-black uppercase tracking-widest' }, row.original.payment_method || '-')
    },
    {
        accessorKey: 'total_amount',
        header: 'Total Bayar',
        cell: ({ row }) => h('div', { class: 'text-sm font-black text-emerald-600' }, formatCurrency(row.original.total_amount))
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'outline', 
                size: 'sm', 
                onClick: () => openDetail(row.original.id), 
                class: 'rounded-none border-teal-200 text-teal-700 hover:bg-teal-50 hover:text-teal-800 uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(Receipt, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Kwitansi'])
        ])
    }
];

// --- DATA FETCHING ---

const fetchPending = async (page = 1) => {
    loadingPending.value = true;
    try {
        const params = {
            page,
            search: filterPending.value.search,
            per_page: 10
        };
        const response = await cashierPaymentService.getPendingPayments(params);
        pending.value = response.data.data;
    } catch (error) {
        showNotification('error', 'Gagal Memuat Data', 'Terjadi kesalahan saat memuat tagihan tertunda.');
    } finally {
        loadingPending.value = false;
    }
};

const fetchHistory = async (page = 1) => {
    loadingHistory.value = true;
    try {
        const params = {
            page,
            search: filterHistory.value.search,
            payment_method: filterHistory.value.payment_method,
            per_page: 10
        };
        const response = await cashierPaymentService.getPaymentHistory(params);
        history.value = response.data.data;
    } catch (error) {
        showNotification('error', 'Gagal Memuat Data', 'Terjadi kesalahan saat memuat riwayat pembayaran.');
    } finally {
        loadingHistory.value = false;
    }
};

// --- ACTIONS ---

let searchTimeoutPending = null;
const debounceSearchPending = () => {
    if (searchTimeoutPending) clearTimeout(searchTimeoutPending);
    searchTimeoutPending = setTimeout(() => fetchPending(1), 500);
};

let searchTimeoutHistory = null;
const debounceSearchHistory = () => {
    if (searchTimeoutHistory) clearTimeout(searchTimeoutHistory);
    searchTimeoutHistory = setTimeout(() => fetchHistory(1), 500);
};

const switchTab = (tab) => {
    activeTab.value = tab;
    if (tab === 'pending' && pending.value.data.length === 0) fetchPending();
    if (tab === 'history' && history.value.data.length === 0) fetchHistory();
};

const openPaymentModal = (billing) => {
    paymentModal.value = {
        show: true,
        loading: false,
        billingId: billing.id,
        totalAmount: billing.total_amount,
        patientName: billing.patient?.name || 'Umum',
        form: {
            payment_method: 'Cash',
            amount_paid: billing.total_amount
        }
    };
};

const submitPayment = async () => {
    if (paymentModal.value.form.amount_paid < paymentModal.value.totalAmount) {
        showNotification('error', 'Gagal', 'Jumlah bayar tidak boleh kurang dari total tagihan.');
        return;
    }

    paymentModal.value.loading = true;
    try {
        const payload = {
            payment_method: paymentModal.value.form.payment_method,
            amount_paid: paymentModal.value.form.amount_paid
        };
        await cashierPaymentService.processPayment(paymentModal.value.billingId, payload);
        
        showNotification('success', 'Berhasil', 'Pembayaran berhasil diproses.');
        paymentModal.value.show = false;
        fetchPending(pending.value.current_page);
        history.value.data = []; // Reset history so it refetches next time tab is opened
    } catch (error) {
        showNotification('error', 'Gagal', error.response?.data?.message || 'Terjadi kesalahan saat memproses pembayaran.');
    } finally {
        paymentModal.value.loading = false;
    }
};

const openDetail = async (id) => {
    detailModal.value.show = true;
    detailModal.value.loading = true;
    detailModal.value.data = null;
    
    try {
        const response = await cashierPaymentService.getBillingDetails(id);
        detailModal.value.data = response.data.data;
    } catch (error) {
        detailModal.value.show = false;
        showNotification('error', 'Gagal', 'Tidak dapat memuat detail tagihan.');
    } finally {
        detailModal.value.loading = false;
    }
};

onMounted(() => {
    fetchPending();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Manajemen Kasir', path: '/kasir/dashboard' },
        { label: 'Pembayaran' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Pembayaran</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola proses pembayaran dan riwayat transaksi pasien.</p>
        </div>
      </div>

      <!-- Notification Toast -->
      <div v-if="notification.show" 
           class="fixed top-4 right-4 z-50 p-4 border rounded-none shadow-lg flex items-start gap-3 w-80 animate-in slide-in-from-top-2"
           :class="notification.type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
        <CheckCircle2 v-if="notification.type === 'success'" class="h-5 w-5 shrink-0 mt-0.5" />
        <AlertTriangle v-else class="h-5 w-5 shrink-0 mt-0.5" />
        <div>
            <p class="text-sm font-bold uppercase tracking-wide">{{ notification.title }}</p>
            <p class="text-xs mt-1">{{ notification.message }}</p>
        </div>
      </div>

      <!-- Main Content Area -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        
        <!-- Tabs Header -->
        <div class="flex border-b border-slate-200 bg-slate-50/50">
            <button 
                @click="switchTab('pending')"
                :class="['px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', 
                         activeTab === 'pending' ? 'border-teal-600 text-teal-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100']"
            >
                <AlertTriangle class="h-4 w-4" /> Menunggu Pembayaran
            </button>
            <button 
                @click="switchTab('history')"
                :class="['px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', 
                         activeTab === 'history' ? 'border-indigo-600 text-indigo-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100']"
            >
                <CheckCircle2 class="h-4 w-4" /> Riwayat Transaksi
            </button>
        </div>

        <!-- TAB CONTENT: MENUNGGU PEMBAYARAN -->
        <div v-show="activeTab === 'pending'">
            <!-- Toolbar -->
            <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="relative w-full md:w-96">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                    <Input 
                        v-model="filterPending.search" 
                        @keyup.enter="debounceSearchPending"
                        @input="debounceSearchPending"
                        placeholder="Cari nama pasien..." 
                        class="w-full bg-white rounded-none border-slate-300 h-10 pl-9 font-medium"
                    />
                </div>
                <Button @click="fetchPending(1)" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10 w-full sm:w-auto">
                    <Search class="mr-2 h-4 w-4" /> Cari
                </Button>
            </div>

            <!-- Data Table -->
            <DataTable 
                :data="pending.data || []"
                :columns="pendingColumns"
                :loading="loadingPending"
                :pagination="{
                    currentPage: extractPage(pending.current_page) || 1,
                    totalPages: extractPage(pending.last_page) || 1
                }"
                @page-change="fetchPending"
            />
        </div>

        <!-- TAB CONTENT: RIWAYAT TRANSAKSI -->
        <div v-show="activeTab === 'history'">
            <!-- Toolbar -->
            <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex flex-col sm:flex-row gap-4 w-full md:w-auto">
                    <div class="relative w-full md:w-80">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                        <Input 
                            v-model="filterHistory.search" 
                            @keyup.enter="debounceSearchHistory"
                            @input="debounceSearchHistory"
                            placeholder="Cari nama pasien..." 
                            class="w-full bg-white rounded-none border-slate-300 h-10 pl-9 font-medium"
                        />
                    </div>
                    <select 
                        v-model="filterHistory.payment_method" 
                        @change="fetchHistory(1)"
                        class="h-10 border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 rounded-none w-full sm:w-48 font-bold text-slate-700"
                    >
                        <option value="">Semua Metode</option>
                        <option v-for="method in paymentMethods" :key="method" :value="method">{{ method }}</option>
                    </select>
                </div>
                <Button @click="fetchHistory(1)" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10 w-full sm:w-auto">
                    <Search class="mr-2 h-4 w-4" /> Cari
                </Button>
            </div>

            <!-- Data Table -->
            <DataTable 
                :data="history.data || []"
                :columns="historyColumns"
                :loading="loadingHistory"
                :pagination="{
                    currentPage: extractPage(history.current_page) || 1,
                    totalPages: extractPage(history.last_page) || 1
                }"
                @page-change="fetchHistory"
            />
        </div>

      </div>
      
      <!-- MODAL PROSES PEMBAYARAN -->
      <Dialog :open="paymentModal.show" @update:open="val => paymentModal.show = val">
        <DialogContent class="sm:max-w-md rounded-none border-0 shadow-2xl p-0 overflow-hidden">
            <div class="bg-teal-600 p-6 text-white flex items-center gap-4">
                <div class="h-12 w-12 bg-white/20 flex items-center justify-center rounded-full shrink-0">
                    <CreditCard class="h-6 w-6" />
                </div>
                <div>
                    <DialogTitle class="text-xl font-black uppercase tracking-tight text-white">Proses Pembayaran</DialogTitle>
                    <DialogDescription class="text-teal-100 text-xs mt-1 font-medium">Selesaikan transaksi pembayaran pasien.</DialogDescription>
                </div>
            </div>
            
            <div class="p-6 space-y-6">
                <!-- Info Summary -->
                <div class="bg-slate-50 border border-slate-200 p-4 space-y-3">
                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Pasien</span>
                        <span class="text-sm font-black text-slate-800 uppercase">{{ paymentModal.patientName }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Tagihan</span>
                        <span class="text-lg font-black text-rose-600">{{ formatCurrency(paymentModal.totalAmount) }}</span>
                    </div>
                </div>

                <!-- Payment Form -->
                <div class="space-y-4">
                    <div class="space-y-2">
                        <label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Metode Pembayaran</label>
                        <select 
                            v-model="paymentModal.form.payment_method" 
                            class="w-full h-10 border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 rounded-none font-bold text-slate-700"
                        >
                            <option v-for="method in paymentMethods" :key="method" :value="method">{{ method }}</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Jumlah Uang Diterima</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">Rp</span>
                            <Input 
                                type="number" 
                                v-model.number="paymentModal.form.amount_paid" 
                                class="w-full bg-white rounded-none border-slate-300 h-10 pl-10 font-black text-lg text-slate-800"
                                :min="paymentModal.totalAmount"
                            />
                        </div>
                        <p class="text-[10px] font-bold text-slate-500 flex justify-between">
                            <span>Kembalian:</span>
                            <span class="text-emerald-600" v-if="(paymentModal.form.amount_paid - paymentModal.totalAmount) > 0">
                                {{ formatCurrency(paymentModal.form.amount_paid - paymentModal.totalAmount) }}
                            </span>
                            <span v-else>Rp 0</span>
                        </p>
                    </div>
                </div>
            </div>

            <DialogFooter class="p-6 bg-slate-50 border-t border-slate-100 flex gap-2">
                <Button variant="outline" @click="paymentModal.show = false" class="rounded-none border-slate-300 text-slate-700 font-bold uppercase tracking-widest text-xs h-10">Batal</Button>
                <Button @click="submitPayment" :disabled="paymentModal.loading" class="rounded-none bg-teal-600 hover:bg-teal-700 text-white font-bold uppercase tracking-widest text-xs h-10">
                    <Loader2 v-if="paymentModal.loading" class="h-4 w-4 mr-2 animate-spin" />
                    Konfirmasi Bayar
                </Button>
            </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- MODAL DETAIL -->
      <Dialog :open="detailModal.show" @update:open="val => detailModal.show = val">
        <DialogContent class="sm:max-w-2xl rounded-none border-0 shadow-2xl p-0 overflow-hidden">
            <div class="bg-slate-800 p-6 text-white flex items-center justify-between">
                <div>
                    <DialogTitle class="text-xl font-black uppercase tracking-tight text-white flex items-center gap-2">
                        <FileText class="h-5 w-5" /> Detail Tagihan
                    </DialogTitle>
                    <p class="text-slate-300 text-xs mt-1 font-medium">Informasi rincian biaya</p>
                </div>
                <div v-if="detailModal.data" class="text-right">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">ID Tagihan</p>
                    <p class="text-lg font-black text-white">INV-{{ detailModal.data.id }}</p>
                </div>
            </div>

            <div class="p-6 max-h-[60vh] overflow-y-auto" v-if="detailModal.loading">
                <div class="flex flex-col items-center justify-center py-12 text-slate-400 gap-3">
                    <Loader2 class="h-8 w-8 animate-spin" />
                    <p class="text-sm font-bold uppercase tracking-widest">Memuat Detail...</p>
                </div>
            </div>
            
            <div class="p-6 space-y-6" v-else-if="detailModal.data">
                <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 border border-slate-100">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Pasien:</p>
                        <p class="text-sm font-bold text-slate-800 uppercase">{{ detailModal.data.patient?.name || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Dokter:</p>
                        <p class="text-sm font-bold text-slate-800 uppercase">{{ detailModal.data.appointment?.doctor?.name || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Tanggal Buat:</p>
                        <p class="text-sm font-bold text-slate-800 uppercase">{{ formatDate(detailModal.data.created_at) }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Status:</p>
                        <span v-if="detailModal.data.status === 'paid'" class="text-xs font-black uppercase tracking-widest text-emerald-600 bg-emerald-50 px-2 py-1 border border-emerald-200">LUNAS</span>
                        <span v-else class="text-xs font-black uppercase tracking-widest text-rose-600 bg-rose-50 px-2 py-1 border border-rose-200">BELUM LUNAS</span>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-700 mb-3 border-b border-slate-200 pb-2">Rincian Item</h3>
                    <div class="space-y-2">
                        <div v-for="item in detailModal.data.items" :key="item.id" class="flex justify-between items-center py-2 border-b border-slate-50 last:border-0">
                            <span class="text-sm font-bold text-slate-700">{{ item.description }}</span>
                            <span class="text-sm font-black text-slate-800">{{ formatCurrency(item.amount) }}</span>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t-2 border-slate-800 flex justify-between items-center">
                        <span class="text-sm font-black text-slate-800 uppercase tracking-widest">Total</span>
                        <span class="text-xl font-black text-emerald-600">{{ formatCurrency(detailModal.data.total_amount) }}</span>
                    </div>
                </div>
            </div>

            <div class="p-6 bg-slate-50 border-t border-slate-100 text-right">
                <Button @click="detailModal.show = false" variant="outline" class="rounded-none border-slate-300 text-slate-700 font-bold uppercase tracking-widest text-xs h-10 w-full sm:w-auto">
                    Tutup
                </Button>
            </div>
        </DialogContent>
      </Dialog>
    </div>
  </DashboardLayout>
</template>
