<script setup>
import { ref, onMounted, computed, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import cashierReportService from '@/services/cashierReportService';
import { 
    Calendar, 
    FileText, 
    DollarSign, 
    CreditCard, 
    Activity, 
    TrendingUp, 
    Printer,
    Download,
    RefreshCw
} from "lucide-vue-next";

// State
const filter = ref({
    type: 'daily', // 'daily' or 'monthly'
    date: new Date().toISOString().slice(0, 10), // Default to today YYYY-MM-DD
});

const reportData = ref(null);
const loading = ref(false);
const error = ref(null);

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    setTimeout(() => {
        notification.value.show = false;
    }, 3000);
};

// Formatters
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
        year: 'numeric', month: 'long', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
};

// Handle Date Input changes
const onDateTypeChange = (e) => {
    if (filter.value.type === 'monthly') {
        // change to YYYY-MM
        filter.value.date = new Date().toISOString().slice(0, 7);
    } else {
        // change to YYYY-MM-DD
        filter.value.date = new Date().toISOString().slice(0, 10);
    }
    fetchReport();
};

const fetchReport = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await cashierReportService.getFinancialReport({
            type: filter.value.type,
            date: filter.value.date
        });
        reportData.value = response.data.data;
    } catch (err) {
        error.value = err.response?.data?.message || 'Gagal memuat data laporan.';
        showNotification('error', 'Error', error.value);
    } finally {
        loading.value = false;
    }
};

const printReport = () => {
    window.print();
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'id',
        header: 'ID Tagihan',
        cell: ({ row }) => h('div', { class: 'font-black text-slate-700 uppercase tracking-widest' }, `INV-${row.original.id}`)
    },
    {
        accessorKey: 'patient.name',
        header: 'Pasien',
        cell: ({ row }) => h('div', { class: 'text-sm font-black text-slate-800 uppercase tracking-tight' }, row.original.patient?.name || 'Umum')
    },
    {
        accessorKey: 'paid_at',
        header: 'Waktu Pembayaran',
        cell: ({ row }) => h('div', { class: 'text-xs font-bold text-slate-600' }, formatDate(row.original.paid_at))
    },
    {
        accessorKey: 'payment_method',
        header: 'Metode',
        cell: ({ row }) => {
            const method = row.original.payment_method || '-';
            return h('span', { class: 'inline-flex px-2 py-1 bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-black uppercase tracking-widest' }, method);
        }
    },
    {
        accessorKey: 'total_amount',
        header: () => h('div', { class: 'text-right' }, 'Total'),
        cell: ({ row }) => h('div', { class: 'text-right text-sm font-black text-slate-800' }, formatCurrency(row.original.total_amount))
    }
];

onMounted(() => {
    fetchReport();
});

</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen print:p-0 print:bg-white print:min-h-0">
      
      <!-- Notifications -->
      <div v-if="notification.show" class="fixed top-4 right-4 z-50 p-4 bg-white border-l-4 shadow-xl transition-all duration-300 print:hidden" :class="[notification.type === 'success' ? 'border-teal-500' : 'border-rose-500']">
        <h4 class="text-sm font-bold uppercase tracking-wider" :class="[notification.type === 'success' ? 'text-teal-700' : 'text-rose-700']">
            {{ notification.title }}
        </h4>
        <p class="text-xs text-slate-600 font-medium mt-1">{{ notification.message }}</p>
      </div>

      <!-- Header & Breadcrumb -->
      <Breadcrumb 
        :items="[
          { label: 'Manajemen Kasir', path: '/kasir/dashboard' },
          { label: 'Laporan Keuangan' }
        ]" 
        class="print:hidden"
      />
      <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 border-b border-slate-200 pb-4 print:hidden">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight flex items-center gap-3">
            <Activity class="h-8 w-8 text-teal-600" stroke-width="2.5" />
            Laporan Keuangan
          </h1>
          <p class="text-slate-500 font-medium mt-1">
            Ringkasan pendapatan kasir harian dan bulanan.
          </p>
        </div>
        
        <div class="flex items-center gap-2 w-full md:w-auto">
           <Button @click="printReport" variant="outline" class="w-full md:w-auto rounded-none border-slate-300 text-slate-700 hover:bg-slate-100 font-bold uppercase tracking-widest text-xs h-10">
              <Printer class="h-4 w-4 mr-2" />
              Cetak
           </Button>
           <Button @click="fetchReport" :disabled="loading" class="w-full md:w-auto rounded-none bg-teal-600 hover:bg-teal-700 text-white font-bold uppercase tracking-widest text-xs h-10">
              <RefreshCw v-if="loading" class="h-4 w-4 mr-2 animate-spin" />
              <TrendingUp v-else class="h-4 w-4 mr-2" />
              Refresh
           </Button>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white border border-slate-200 p-4 flex flex-col md:flex-row gap-4 items-end print:hidden">
         <div class="w-full md:w-48 space-y-2">
            <label class="text-[10px] font-black tracking-widest text-slate-500 uppercase">Tipe Laporan</label>
            <select v-model="filter.type" @change="onDateTypeChange" class="w-full h-10 px-3 border border-slate-200 bg-slate-50 text-sm font-bold text-slate-700 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 outline-none uppercase tracking-wider">
                <option value="daily">Harian</option>
                <option value="monthly">Bulanan</option>
            </select>
         </div>
         <div class="w-full md:w-48 space-y-2">
            <label class="text-[10px] font-black tracking-widest text-slate-500 uppercase">Periode Tanggal</label>
            <Input 
                v-model="filter.date" 
                :type="filter.type === 'monthly' ? 'month' : 'date'" 
                class="rounded-none border-slate-200 bg-slate-50 text-slate-700 font-bold uppercase tracking-wider h-10 focus-visible:ring-teal-500"
            />
         </div>
         <Button @click="fetchReport" class="w-full md:w-auto rounded-none bg-slate-900 hover:bg-slate-800 text-white font-bold uppercase tracking-widest text-xs h-10 px-6">
            <Calendar class="h-4 w-4 mr-2" />
            Terapkan Filter
         </Button>
      </div>

      <!-- Loading State -->
      <div v-if="loading && !reportData" class="flex flex-col items-center justify-center py-20 gap-4">
        <RefreshCw class="h-10 w-10 text-teal-600 animate-spin" stroke-width="2" />
        <p class="text-sm font-black text-slate-500 tracking-widest uppercase">Mengambil Data Laporan...</p>
      </div>

      <div v-else-if="reportData" class="space-y-6">
          
          <!-- Print Header Only -->
          <div class="hidden print:block text-center mb-8 border-b-2 border-slate-900 pb-4">
              <h2 class="text-2xl font-black uppercase tracking-widest">Laporan Keuangan Kasir</h2>
              <p class="text-sm font-bold mt-1 uppercase tracking-wider">
                  Periode: {{ filter.type === 'daily' ? formatDate(filter.date) : filter.date }}
              </p>
          </div>

          <!-- Summary Cards -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Total Revenue -->
              <div class="bg-teal-600 border border-teal-700 p-6 relative overflow-hidden group">
                  <div class="absolute -right-6 -top-6 text-teal-500/30 group-hover:scale-110 transition-transform duration-500">
                      <DollarSign class="h-32 w-32" stroke-width="2" />
                  </div>
                  <div class="relative z-10">
                      <h3 class="text-teal-100 text-xs font-black uppercase tracking-widest mb-1 flex items-center gap-2">
                          <Activity class="h-4 w-4" /> Total Pendapatan
                      </h3>
                      <p class="text-3xl md:text-4xl font-black text-white tracking-tight mt-2">
                          {{ formatCurrency(reportData.total_revenue) }}
                      </p>
                  </div>
              </div>

              <!-- Total Transactions -->
              <div class="bg-white border border-slate-200 p-6 relative overflow-hidden group">
                  <div class="absolute -right-6 -top-6 text-slate-100 group-hover:scale-110 transition-transform duration-500">
                      <FileText class="h-32 w-32" stroke-width="2" />
                  </div>
                  <div class="relative z-10">
                      <h3 class="text-slate-500 text-xs font-black uppercase tracking-widest mb-1 flex items-center gap-2">
                          <CreditCard class="h-4 w-4" /> Jumlah Transaksi
                      </h3>
                      <p class="text-3xl md:text-4xl font-black text-slate-800 tracking-tight mt-2">
                          {{ reportData.total_transactions }} <span class="text-lg text-slate-400 font-bold uppercase tracking-widest">Transaksi Lunas</span>
                      </p>
                  </div>
              </div>
          </div>

          <!-- Payment Methods Breakdown -->
          <div class="bg-white border border-slate-200 flex flex-col">
              <div class="border-b border-slate-100 bg-slate-50/50 p-4 flex items-center gap-3">
                  <div class="bg-indigo-100 p-2 text-indigo-600">
                      <CreditCard class="h-5 w-5" stroke-width="2.5" />
                  </div>
                  <div>
                      <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider">Rincian Metode Pembayaran</h3>
                      <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-0.5">Akumulasi berdasarkan tipe pembayaran</p>
                  </div>
              </div>
              <div class="p-6">
                  <div v-if="reportData.by_payment_method && reportData.by_payment_method.length > 0" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                      <div v-for="method in reportData.by_payment_method" :key="method.payment_method" class="border border-slate-200 p-4 bg-slate-50 flex items-center justify-between">
                          <div>
                              <p class="text-xs font-black text-slate-500 uppercase tracking-widest mb-1">{{ method.payment_method || 'Tidak Diketahui' }}</p>
                              <p class="text-lg font-black text-slate-800 tracking-tight">{{ formatCurrency(method.total) }}</p>
                          </div>
                          <div class="text-right">
                              <span class="inline-flex px-2 py-1 bg-white border border-slate-200 text-slate-600 text-[10px] font-black uppercase tracking-widest">
                                  {{ method.count }} TRX
                              </span>
                          </div>
                      </div>
                  </div>
                  <div v-else class="text-center py-8 text-slate-400 font-bold uppercase tracking-widest text-sm">
                      Belum ada data pembayaran
                  </div>
              </div>
          </div>

          <!-- Transaction List -->
          <div class="bg-white border border-slate-200 flex flex-col mt-6">
              <div class="border-b border-slate-100 bg-slate-50/50 p-4 flex items-center gap-3">
                  <div class="bg-teal-100 p-2 text-teal-600">
                      <FileText class="h-5 w-5" stroke-width="2.5" />
                  </div>
                  <div>
                      <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider">Daftar Transaksi Lunas</h3>
                      <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-0.5">Detail transaksi untuk periode ini</p>
                  </div>
              </div>
              
              <div class="p-0">
                  <DataTable 
                      :data="reportData.transactions || []" 
                      :columns="columns" 
                      :loading="loading" 
                  />
                  <!-- Note: Assuming DataTable handles its own empty state. We can wrap in standard if needed -->
              </div>
          </div>

      </div>

    </div>
  </DashboardLayout>
</template>

<style scoped>
/* Print overrides */
@media print {
    body * {
        visibility: hidden;
    }
    #app, #app * {
        visibility: visible;
    }
    #app {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .print\:hidden {
        display: none !important;
    }
    .print\:block {
        display: block !important;
    }
    .print\:m-0 {
        margin: 0 !important;
    }
    .print\:p-0 {
        padding: 0 !important;
    }
    .print\:max-w-full {
        max-w: 100% !important;
    }
}
</style>
