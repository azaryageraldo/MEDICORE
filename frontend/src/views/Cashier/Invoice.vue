<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Search, Loader2, Printer, FileText, User, Calendar, Receipt, Download, Building2 } from "lucide-vue-next";
import cashierInvoiceService from '@/services/cashierInvoiceService';

// State
const invoices = ref({ data: [], current_page: 1, last_page: 1 });
const loading = ref(false);
const filter = ref({ search: '', date: '' });

// Detail/Preview Modal
const previewModal = ref({
    show: false,
    loading: false,
    data: null
});

// Format Utilities
const formatCurrency = (value) => {
    if (value === undefined || value === null) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', minimumFractionDigits: 0
    }).format(value);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric', month: 'long', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
};

const extractPage = (pageVal) => typeof pageVal === 'number' ? pageVal : 1;

// --- DATATABLE CONFIG ---

const columns = [
    {
        accessorKey: 'id',
        header: 'Nomor Invoice',
        cell: ({ row }) => h('div', { class: 'font-black text-slate-700 uppercase tracking-widest' }, `INV-${row.original.id}`)
    },
    {
        accessorKey: 'patient.name',
        header: 'Nama Pasien',
        cell: ({ row }) => h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.patient?.name || 'Umum')
    },
    {
        accessorKey: 'paid_at',
        header: 'Tanggal Bayar',
        cell: ({ row }) => h('div', { class: 'text-xs font-bold text-slate-600' }, formatDate(row.original.paid_at))
    },
    {
        accessorKey: 'payment_method',
        header: 'Metode',
        cell: ({ row }) => h('span', { class: 'text-[10px] font-black uppercase tracking-widest bg-slate-100 px-2 py-1 border border-slate-200' }, row.original.payment_method || '-')
    },
    {
        accessorKey: 'total_amount',
        header: 'Total Pembayaran',
        cell: ({ row }) => h('p', { class: 'text-sm font-black text-emerald-600' }, formatCurrency(row.original.total_amount))
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'outline', 
                size: 'sm', 
                onClick: () => openPreview(row.original.id), 
                class: 'rounded-none border-teal-200 text-teal-700 hover:bg-teal-50 uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(Printer, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Cetak Invoice'])
        ])
    }
];

// --- ACTIONS ---

const fetchInvoices = async (page = 1) => {
    loading.value = true;
    try {
        const params = {
            page,
            search: filter.value.search,
            date: filter.value.date,
            per_page: 10
        };
        const response = await cashierInvoiceService.getInvoices(params);
        invoices.value = response.data.data;
    } catch (error) {
        console.error('Error fetching invoices:', error);
    } finally {
        loading.value = false;
    }
};

const openPreview = async (id) => {
    previewModal.value.show = true;
    previewModal.value.loading = true;
    previewModal.value.data = null;
    
    try {
        const response = await cashierInvoiceService.getInvoiceDetails(id);
        previewModal.value.data = response.data.data;
    } catch (error) {
        previewModal.value.show = false;
        alert('Gagal memuat detail invoice');
    } finally {
        previewModal.value.loading = false;
    }
};

const printInvoice = () => {
    const printContent = document.getElementById('printable-invoice');
    const originalContents = document.body.innerHTML;
    
    // Simple print hack for demonstration
    // In a real app, you might want to use a dedicated printing library or a hidden iframe
    window.print();
};

let searchTimeout = null;
const debounceSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => fetchInvoices(1), 500);
};

onMounted(() => {
    fetchInvoices();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Manajemen Kasir', path: '/kasir/dashboard' },
        { label: 'Invoice' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Invoice</h1>
          <p class="text-slate-500 font-medium mt-1">Generate dan cetak invoice resmi untuk pasien.</p>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        <!-- Toolbar -->
        <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row gap-4 w-full md:w-auto">
                <div class="relative w-full md:w-80">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                    <Input 
                        v-model="filter.search" 
                        @keyup.enter="debounceSearch"
                        @input="debounceSearch"
                        placeholder="Cari nama pasien..." 
                        class="w-full bg-white rounded-none border-slate-300 h-10 pl-9 font-medium"
                    />
                </div>
                <Input 
                    type="date"
                    v-model="filter.date"
                    @change="fetchInvoices(1)"
                    class="h-10 border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 rounded-none w-full sm:w-48 font-bold text-slate-700"
                />
            </div>
            <Button @click="fetchInvoices(1)" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10 w-full sm:w-auto">
                <Search class="mr-2 h-4 w-4" /> Filter
            </Button>
        </div>

        <!-- Data Table -->
        <DataTable 
            :data="invoices.data || []"
            :columns="columns"
            :loading="loading"
            :pagination="{
                currentPage: extractPage(invoices.current_page) || 1,
                totalPages: extractPage(invoices.last_page) || 1
            }"
            @page-change="fetchInvoices"
        />
      </div>

      <!-- MODAL PREVIEW INVOICE -->
      <Dialog :open="previewModal.show" @update:open="val => previewModal.show = val">
        <DialogContent class="sm:max-w-4xl rounded-none border-0 shadow-2xl p-0 overflow-hidden">
            <!-- Modal Header (Non-Printable) -->
            <div class="bg-slate-800 p-4 text-white flex items-center justify-between no-print">
                <div class="flex items-center gap-2">
                    <FileText class="h-5 w-5 text-teal-400" />
                    <span class="text-sm font-black uppercase tracking-widest">Preview Invoice</span>
                </div>
                <div class="flex gap-2">
                    <Button @click="printInvoice" class="bg-teal-600 hover:bg-teal-700 h-9 rounded-none text-xs font-bold uppercase tracking-widest">
                        <Printer class="h-4 w-4 mr-2" /> Cetak
                    </Button>
                    <Button variant="outline" @click="previewModal.show = false" class="border-slate-600 text-white hover:bg-slate-700 h-9 rounded-none text-xs font-bold uppercase tracking-widest">Tutup</Button>
                </div>
            </div>

            <!-- Invoice Content (Printable Area) -->
            <div class="p-12 bg-white min-h-[70vh] text-slate-800" id="printable-invoice">
                <div v-if="previewModal.loading" class="flex flex-col items-center justify-center py-24 gap-4">
                    <Loader2 class="h-10 w-10 animate-spin text-teal-600" />
                    <p class="text-xs font-black uppercase tracking-widest text-slate-400">Menyiapkan Dokumen...</p>
                </div>
                
                <div v-else-if="previewModal.data">
                    <!-- Invoice Header -->
                    <div class="flex justify-between items-start border-b-4 border-slate-800 pb-8">
                        <div class="flex items-center gap-4">
                            <div class="h-16 w-16 bg-slate-800 flex items-center justify-center">
                                <Building2 class="h-10 w-10 text-white" />
                            </div>
                            <div>
                                <h2 class="text-2xl font-black uppercase tracking-tighter text-slate-900">{{ previewModal.data.hospital?.name || 'MediCore Hospital' }}</h2>
                                <p class="text-[10px] font-bold text-slate-500 uppercase max-w-xs">{{ previewModal.data.hospital?.address || 'Jl. Kesehatan No. 123, Jakarta' }}</p>
                                <p class="text-[10px] font-bold text-slate-500 uppercase">Telp: {{ previewModal.data.hospital?.phone || '(021) 555-0123' }}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <h1 class="text-5xl font-black text-slate-200 uppercase tracking-tighter leading-none mb-2">INVOICE</h1>
                            <p class="text-sm font-black text-slate-800 uppercase tracking-widest">#INV-{{ previewModal.data.id }}</p>
                        </div>
                    </div>

                    <!-- Client Info -->
                    <div class="grid grid-cols-2 gap-12 mt-12">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Ditujukan Kepada:</p>
                            <h3 class="text-lg font-black uppercase text-slate-900">{{ previewModal.data.patient?.name || 'Umum' }}</h3>
                            <p class="text-xs font-bold text-slate-600 uppercase mt-1">ID Pasien: {{ previewModal.data.patient_id || '-' }}</p>
                            <p class="text-xs font-bold text-slate-600 uppercase mt-1">{{ previewModal.data.patient?.address || '-' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Informasi Pembayaran:</p>
                            <div class="space-y-1">
                                <p class="text-xs font-bold text-slate-700">Tanggal: <span class="font-black">{{ formatDate(previewModal.data.paid_at) }}</span></p>
                                <p class="text-xs font-bold text-slate-700">Metode: <span class="font-black uppercase">{{ previewModal.data.payment_method }}</span></p>
                                <p class="text-xs font-bold text-slate-700">Status: <span class="font-black uppercase text-emerald-600">LUNAS</span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div class="mt-12">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-y-2 border-slate-800">
                                    <th class="py-3 px-4 text-[10px] font-black uppercase tracking-widest">Deskripsi Layanan / Obat</th>
                                    <th class="py-3 px-4 text-[10px] font-black uppercase tracking-widest text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in previewModal.data.items" :key="item.id" class="border-b border-slate-100">
                                    <td class="py-4 px-4">
                                        <p class="text-sm font-bold text-slate-800 uppercase">{{ item.description }}</p>
                                    </td>
                                    <td class="py-4 px-4 text-right">
                                        <p class="text-sm font-black text-slate-800">{{ formatCurrency(item.amount) }}</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary -->
                    <div class="mt-12 flex justify-end">
                        <div class="w-full md:w-64 space-y-3">
                            <div class="flex justify-between items-center py-2 border-b border-slate-100">
                                <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Total Tagihan</span>
                                <span class="text-sm font-bold text-slate-800">{{ formatCurrency(previewModal.data.total_amount) }}</span>
                            </div>
                            <div class="flex justify-between items-center py-4 bg-slate-900 px-4 text-white">
                                <span class="text-[10px] font-black uppercase tracking-widest">TOTAL BAYAR</span>
                                <span class="text-xl font-black">{{ formatCurrency(previewModal.data.total_amount) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="mt-24 pt-8 border-t border-slate-100 flex justify-between items-end">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Dicetak Oleh:</p>
                            <p class="text-xs font-bold text-slate-800 uppercase">Kasir MediCore</p>
                        </div>
                        <div class="text-center w-48">
                            <div class="h-20 border-b border-slate-300 mb-2"></div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-800">Tanda Tangan Kasir</p>
                        </div>
                    </div>
                    
                    <div class="mt-12 text-center">
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-[0.2em]">Terima Kasih Atas Kepercayaan Anda</p>
                    </div>
                </div>
            </div>
        </DialogContent>
      </Dialog>
    </div>
  </DashboardLayout>
</template>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    body * {
        visibility: hidden;
    }
    #printable-invoice, #printable-invoice * {
        visibility: visible;
    }
    #printable-invoice {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 0 !important;
        margin: 0 !important;
    }
    @page {
        size: auto;
        margin: 0mm;
    }
}
</style>
