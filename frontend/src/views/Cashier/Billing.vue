<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Search, Loader2, FileText, CheckCircle2, Receipt, AlertTriangle, PlusCircle, User, Calendar } from "lucide-vue-next";
import cashierBillingService from '@/services/cashierBillingService';

// Tabs State
const activeTab = ref('list'); // 'list' or 'unbilled'

// State for Billings (list)
const billings = ref({ data: [], current_page: 1, last_page: 1 });
const loadingList = ref(false);
const filterList = ref({ search: '', status: '' });

// State for Unbilled Appointments
const unbilled = ref({ data: [], current_page: 1, last_page: 1 });
const loadingUnbilled = ref(false);
const filterUnbilled = ref({ search: '' });

// Detail Modal
const detailModal = ref({
    show: false,
    loading: false,
    data: null
});

// State for Confirmation Modal
const confirmModal = ref({
    show: false,
    appointmentId: null,
    loading: false
});

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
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

const listColumns = [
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
            let badgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
            let label = status;
            
            if (status === 'paid') {
                badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                label = 'LUNAS';
            } else if (status === 'unpaid') {
                badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                label = 'BELUM LUNAS';
            } else if (status === 'partial') {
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
                class: 'rounded-none border-teal-200 text-teal-700 hover:bg-teal-50 hover:text-teal-800 uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(FileText, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Detail'])
        ])
    }
];

const unbilledColumns = [
    {
        accessorKey: 'appointment_date',
        header: 'Waktu Kunjungan',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
            h(Calendar, { class: 'h-4 w-4 text-slate-400' }),
            h('span', { class: 'text-xs font-bold text-slate-700' }, formatDate(row.original.appointment_date))
        ])
    },
    {
        accessorKey: 'patient.name',
        header: 'Pasien',
        cell: ({ row }) => h('p', { class: 'text-sm font-black text-slate-800 uppercase tracking-tight' }, row.original.patient?.name || '-')
    },
    {
        accessorKey: 'doctor.name',
        header: 'Dokter',
        cell: ({ row }) => h('p', { class: 'text-xs font-bold text-slate-600' }, row.original.doctor?.name || '-')
    },
    {
        id: 'status_emr',
        header: 'Status',
        cell: () => h('span', { class: 'inline-flex px-2 py-1 bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-black uppercase tracking-widest' }, 'MENUNGGU TAGIHAN')
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'default', 
                size: 'sm', 
                onClick: () => openGenerateConfirmation(row.original.id), 
                class: 'rounded-none bg-teal-600 hover:bg-teal-700 text-white uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(PlusCircle, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Buat Tagihan'])
        ])
    }
];

// --- DATA FETCHING ---

const fetchBillings = async (page = 1) => {
    loadingList.value = true;
    try {
        const params = {
            page,
            search: filterList.value.search,
            status: filterList.value.status,
            per_page: 10
        };
        const response = await cashierBillingService.getAllBillings(params);
        billings.value = response.data.data;
    } catch (error) {
        showNotification('error', 'Gagal Memuat Data', 'Terjadi kesalahan saat memuat daftar tagihan.');
    } finally {
        loadingList.value = false;
    }
};

const fetchUnbilled = async (page = 1) => {
    loadingUnbilled.value = true;
    try {
        const params = {
            page,
            search: filterUnbilled.value.search,
            per_page: 10
        };
        const response = await cashierBillingService.getUnbilledAppointments(params);
        unbilled.value = response.data.data;
    } catch (error) {
        showNotification('error', 'Gagal Memuat Data', 'Terjadi kesalahan saat memuat janji temu yang belum ditagihkan.');
    } finally {
        loadingUnbilled.value = false;
    }
};

// --- ACTIONS ---

let searchTimeoutList = null;
const debounceSearchList = () => {
    if (searchTimeoutList) clearTimeout(searchTimeoutList);
    searchTimeoutList = setTimeout(() => fetchBillings(1), 500);
};

let searchTimeoutUnbilled = null;
const debounceSearchUnbilled = () => {
    if (searchTimeoutUnbilled) clearTimeout(searchTimeoutUnbilled);
    searchTimeoutUnbilled = setTimeout(() => fetchUnbilled(1), 500);
};

const switchTab = (tab) => {
    activeTab.value = tab;
    if (tab === 'list' && billings.value.data.length === 0) fetchBillings();
    if (tab === 'unbilled' && unbilled.value.data.length === 0) fetchUnbilled();
};

const openGenerateConfirmation = (appointmentId) => {
    confirmModal.value = {
        show: true,
        appointmentId: appointmentId,
        loading: false
    };
};

const proceedGenerateBilling = async () => {
    if (!confirmModal.value.appointmentId) return;
    
    confirmModal.value.loading = true;
    try {
        await cashierBillingService.generateBilling(confirmModal.value.appointmentId);
        showNotification('success', 'Berhasil', 'Tagihan berhasil dibuat secara otomatis dari data rekam medis.');
        confirmModal.value.show = false;
        fetchUnbilled(unbilled.value.current_page);
        // Reset list tab so it fetches latest data next time
        billings.value.data = []; 
    } catch (error) {
        confirmModal.value.show = false;
        showNotification('error', 'Gagal', error.response?.data?.message || 'Terjadi kesalahan saat membuat tagihan.');
    } finally {
        confirmModal.value.loading = false;
    }
};

const openDetail = async (id) => {
    detailModal.value.show = true;
    detailModal.value.loading = true;
    detailModal.value.data = null;
    
    try {
        const response = await cashierBillingService.getBillingDetails(id);
        detailModal.value.data = response.data.data;
    } catch (error) {
        detailModal.value.show = false;
        showNotification('error', 'Gagal', 'Tidak dapat memuat detail tagihan.');
    } finally {
        detailModal.value.loading = false;
    }
};

onMounted(() => {
    fetchBillings();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Manajemen Kasir', path: '/kasir/dashboard' },
        { label: 'Billing & Tagihan' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Billing & Tagihan</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola tagihan pasien dan buat tagihan baru dari rekam medis (EMR).</p>
        </div>
      </div>

      <!-- Main Content Area -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        
        <!-- Tabs Header -->
        <div class="flex border-b border-slate-200 bg-slate-50/50">
            <button 
                @click="switchTab('list')"
                :class="['px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', 
                         activeTab === 'list' ? 'border-teal-600 text-teal-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100']"
            >
                <Receipt class="h-4 w-4" /> Daftar Tagihan
            </button>
            <button 
                @click="switchTab('unbilled')"
                :class="['px-6 py-4 text-sm font-black uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', 
                         activeTab === 'unbilled' ? 'border-amber-500 text-amber-700 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100']"
            >
                <AlertTriangle class="h-4 w-4" /> Pending / Buat Tagihan
            </button>
        </div>

        <!-- TAB CONTENT: DAFTAR TAGIHAN -->
        <div v-show="activeTab === 'list'">
            <!-- Toolbar -->
            <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex flex-col sm:flex-row gap-4 w-full md:w-auto">
                    <div class="relative w-full md:w-80">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                        <Input 
                            v-model="filterList.search" 
                            @keyup.enter="debounceSearchList"
                            @input="debounceSearchList"
                            placeholder="Cari nama pasien..." 
                            class="w-full bg-white rounded-none border-slate-300 h-10 pl-9 font-medium"
                        />
                    </div>
                    <select 
                        v-model="filterList.status" 
                        @change="fetchBillings(1)"
                        class="h-10 border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 rounded-none w-full sm:w-48 font-bold text-slate-700"
                    >
                        <option value="">Semua Status</option>
                        <option value="unpaid">Belum Lunas</option>
                        <option value="partial">Sebagian</option>
                        <option value="paid">Lunas</option>
                    </select>
                </div>
                <Button @click="fetchBillings(1)" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10 w-full sm:w-auto">
                    <Search class="mr-2 h-4 w-4" /> Cari
                </Button>
            </div>

            <!-- Data Table -->
            <DataTable 
                :data="billings.data || []"
                :columns="listColumns"
                :loading="loadingList"
                :pagination="{
                    currentPage: extractPage(billings.current_page) || 1,
                    totalPages: extractPage(billings.last_page) || 1
                }"
                @page-change="fetchBillings"
            />
        </div>

        <!-- TAB CONTENT: PENDING / BUAT TAGIHAN -->
        <div v-show="activeTab === 'unbilled'">
            <!-- Toolbar -->
            <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="relative w-full md:w-96">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                    <Input 
                        v-model="filterUnbilled.search" 
                        @keyup.enter="debounceSearchUnbilled"
                        @input="debounceSearchUnbilled"
                        placeholder="Cari nama pasien..." 
                        class="w-full bg-white rounded-none border-slate-300 h-10 pl-9 font-medium"
                    />
                </div>
                <Button @click="fetchUnbilled(1)" class="bg-amber-500 hover:bg-amber-600 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10 w-full sm:w-auto">
                    <Search class="mr-2 h-4 w-4" /> Cari
                </Button>
            </div>

            <!-- Alert Info -->
            <div class="px-6 pt-6">
                <div class="bg-amber-50 border border-amber-200 border-l-4 border-l-amber-500 p-4 flex gap-3 text-amber-800 text-sm">
                    <AlertTriangle class="h-5 w-5 shrink-0" />
                    <div>
                        <p class="font-bold">Informasi Tagihan Otomatis</p>
                        <p class="mt-1">Daftar di bawah ini adalah janji temu pasien yang telah selesai (memiliki rekam medis) namun belum diterbitkan tagihannya. Klik "Buat Tagihan" untuk mengkalkulasi biaya konsultasi dan obat secara otomatis.</p>
                    </div>
                </div>
            </div>

            <!-- Data Table -->
            <DataTable 
                :data="unbilled.data || []"
                :columns="unbilledColumns"
                :loading="loadingUnbilled"
                :pagination="{
                    currentPage: extractPage(unbilled.current_page) || 1,
                    totalPages: extractPage(unbilled.last_page) || 1
                }"
                @page-change="fetchUnbilled"
                class="mt-4"
            />
        </div>

      </div>
    </div>

    <!-- Billing Detail Modal -->
    <Dialog :open="detailModal.show" @update:open="detailModal.show = $event">
      <DialogContent class="sm:max-w-[700px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4 border-t-teal-500 flex flex-col">
        <DialogHeader class="p-6 border-b border-slate-100 bg-white sticky top-0 z-10">
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Detail Tagihan</DialogTitle>
            <DialogDescription class="text-slate-500 font-medium mt-1">
                Rincian item tagihan pasien.
            </DialogDescription>
        </DialogHeader>

        <div class="p-6 bg-slate-50 flex-1">
            <div v-if="detailModal.loading" class="flex justify-center items-center py-20">
                <Loader2 class="h-8 w-8 animate-spin text-teal-600 mb-4" />
            </div>

            <template v-else-if="detailModal.data">
                <!-- Header Info -->
                <div class="bg-white border border-slate-200 shadow-sm p-5 mb-6 flex flex-col md:flex-row justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Pasien</p>
                        <p class="text-base font-black text-slate-800 uppercase">{{ detailModal.data.patient?.name }}</p>
                        <p class="text-xs font-bold text-slate-500 mt-1">{{ detailModal.data.patient?.nik ? `NIK: ${detailModal.data.patient.nik}` : '' }}</p>
                    </div>
                    <div class="text-left md:text-right">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Invoice ID / Tanggal</p>
                        <p class="text-sm font-black text-slate-800">INV-{{ detailModal.data.id }}</p>
                        <p class="text-xs font-bold text-slate-500 mt-1">{{ formatDate(detailModal.data.created_at) }}</p>
                    </div>
                </div>

                <!-- Items List -->
                <div class="bg-white border border-slate-200 shadow-sm">
                    <div class="p-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                        <h3 class="text-xs font-black text-slate-700 uppercase tracking-widest">Rincian Biaya</h3>
                        <span class="inline-flex px-2 py-1 border text-[10px] font-black uppercase tracking-widest"
                            :class="{
                                'bg-emerald-50 text-emerald-700 border-emerald-200': detailModal.data.status === 'paid',
                                'bg-rose-50 text-rose-700 border-rose-200': detailModal.data.status === 'unpaid',
                                'bg-amber-50 text-amber-700 border-amber-200': detailModal.data.status === 'partial'
                            }">
                            {{ detailModal.data.status === 'paid' ? 'LUNAS' : (detailModal.data.status === 'unpaid' ? 'BELUM LUNAS' : 'SEBAGIAN') }}
                        </span>
                    </div>
                    <div class="p-0">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold text-slate-600 text-xs uppercase tracking-widest">Deskripsi</th>
                                    <th class="px-4 py-3 text-right font-bold text-slate-600 text-xs uppercase tracking-widest">Jumlah (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in detailModal.data.items" :key="item.id" class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-medium text-slate-700">{{ item.description }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-slate-800">{{ formatCurrency(item.amount) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                                <tr>
                                    <td class="px-4 py-4 text-right font-black text-slate-700 uppercase tracking-widest text-xs">Total Tagihan</td>
                                    <td class="px-4 py-4 text-right font-black text-teal-600 text-lg">{{ formatCurrency(detailModal.data.total_amount) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </template>
        </div>
        
        <DialogFooter class="p-4 bg-white border-t border-slate-200">
            <Button @click="detailModal.show = false" class="w-full sm:w-auto rounded-none font-bold uppercase tracking-widest text-xs bg-slate-800 hover:bg-slate-900 text-white">
                Tutup Jendela
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Global Notification -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden" :class="notification.type === 'error' ? 'border-t-4 border-t-red-500' : 'border-t-4 border-t-teal-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" 
                :class="notification.type === 'error' ? 'bg-red-50 text-red-500 border-red-100' : 'bg-teal-50 text-teal-500 border-teal-100'">
                <AlertTriangle v-if="notification.type === 'error'" class="h-8 w-8" />
                <CheckCircle2 v-else class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ notification.title }}</DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                {{ notification.message }}
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="notification.show = false" class="w-full rounded-none font-bold uppercase tracking-widest text-xs text-white"
                :class="notification.type === 'error' ? 'bg-red-600 hover:bg-red-700' : 'bg-teal-600 hover:bg-teal-700'">
                Tutup
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Confirmation Modal -->
    <Dialog :open="confirmModal.show" @update:open="confirmModal.show = $event">
      <DialogContent class="sm:max-w-[425px] rounded-none p-0 border-t-4 border-t-amber-500">
        <DialogHeader class="p-6 border-b border-slate-100 bg-white">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-full bg-amber-50 border border-amber-100 flex items-center justify-center shrink-0">
                    <AlertTriangle class="h-5 w-5 text-amber-600" />
                </div>
                <div>
                    <DialogTitle class="text-lg font-black uppercase tracking-tight text-slate-800">Konfirmasi Pembuatan</DialogTitle>
                    <DialogDescription class="text-slate-500 text-xs font-bold uppercase tracking-widest mt-1">
                        Buat tagihan baru
                    </DialogDescription>
                </div>
            </div>
        </DialogHeader>

        <div class="p-6 bg-slate-50 text-slate-700 text-sm font-medium leading-relaxed">
            Apakah Anda yakin ingin memproses data EMR (Rekam Medis) ini menjadi tagihan? Proses ini akan mengkalkulasi otomatis biaya dokter dan obat dari riwayat layanan pasien tersebut.
        </div>
        
        <DialogFooter class="p-4 bg-white border-t border-slate-200 flex gap-2 sm:gap-0 justify-end">
            <Button @click="confirmModal.show = false" variant="outline" class="rounded-none font-bold uppercase tracking-widest text-xs border-slate-300 text-slate-600 hover:bg-slate-50" :disabled="confirmModal.loading">
                Batal
            </Button>
            <Button @click="proceedGenerateBilling" class="rounded-none font-bold uppercase tracking-widest text-xs bg-amber-600 hover:bg-amber-700 text-white min-w-[120px]" :disabled="confirmModal.loading">
                <Loader2 v-if="confirmModal.loading" class="h-4 w-4 mr-2 animate-spin" />
                <span v-else>Ya, Proses</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

  </DashboardLayout>
</template>
