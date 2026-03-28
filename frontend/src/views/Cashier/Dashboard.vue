<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import cashierDashboardService from '@/services/cashierDashboardService';
import { 
  Activity, 
  DollarSign, 
  Wallet, 
  TrendingUp, 
  AlertCircle, 
  RefreshCcw,
  Receipt,
  Clock,
  CheckCircle2,
  Users,
  ChevronRight
} from 'lucide-vue-next';

// State
const loading = ref(true);
const error = ref(null);
const dashboardData = ref({
  daily_transactions_count: 0,
  daily_revenue: 0,
  monthly_revenue: 0,
  total_revenue: 0,
  recent_transactions: []
});

// Fetch Data
const fetchDashboardData = async () => {
  loading.value = true;
  error.value = null;
  try {
    const response = await cashierDashboardService.getDashboardData();
    dashboardData.value = response.data.data;
  } catch (err) {
    console.error('Error fetching dashboard data:', err);
    error.value = err.response?.data?.message || 'Gagal memuat data dashboard.';
  } finally {
    loading.value = false;
  }
};

// Formatting utilities
const formatCurrency = (value) => {
  if (value === undefined || value === null) return 'Rp 0';
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(value);
};

const formatDate = (dateString) => {
  if (!dateString) return '-';
  const date = new Date(dateString);
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  }).format(date);
};

onMounted(() => {
  fetchDashboardData();
});
</script>

<template>
  <DashboardLayout>
    <div v-if="loading" class="flex items-center justify-center min-h-[60vh]">
      <div class="animate-spin h-12 w-12 border-4 border-teal-600 border-t-transparent rounded-full"></div>
    </div>

    <div v-else class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Dashboard Kasir</h1>
          <p class="text-slate-500 font-medium mt-1">Monitoring transaksi dan pendapatan rumah sakit.</p>
        </div>
        <div class="flex items-center gap-4">
          <button 
            @click="fetchDashboardData" 
            class="flex items-center gap-2 text-xs font-bold text-slate-600 bg-white border border-slate-200 px-3 py-2 shadow-sm hover:shadow transition-all uppercase tracking-widest"
          >
            <RefreshCcw class="h-4 w-4" :class="{ 'animate-spin': loading }" />
            Refresh
          </button>
          <div class="flex items-center gap-2 text-sm font-bold text-slate-700 bg-white px-4 py-3 rounded-none shadow-sm border border-slate-200 border-l-4 border-l-teal-500">
            <Clock class="h-4 w-4 text-teal-600" />
            {{ new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}
          </div>
        </div>
      </div>

      <!-- Error State -->
      <div v-if="error" class="bg-red-50 text-red-600 p-4 border border-red-200 border-l-4 border-l-red-500 flex items-center shadow-sm">
        <AlertCircle class="w-5 h-5 mr-3" />
        <span class="text-sm font-bold">{{ error }}</span>
      </div>

      <!-- Main Stats Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Transaksi Harian -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-blue-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-blue-50 text-blue-600 p-3 rounded-none border border-blue-100">
              <Activity class="h-6 w-6" />
            </div>
            <div class="flex flex-col items-end bg-slate-50 px-2 py-1 border border-slate-100">
              <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Aktivitas</span>
            </div>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Transaksi Harian</p>
            <h3 class="text-4xl font-black text-slate-800">{{ dashboardData.daily_transactions_count }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Hari Ini</p>
          </div>
        </div>

        <!-- Pendapatan Harian -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-teal-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-teal-50 text-teal-600 p-3 rounded-none border border-teal-100">
              <DollarSign class="h-6 w-6" />
            </div>
            <span class="flex items-center gap-1.5 text-xs font-black text-teal-600 bg-teal-50 border border-teal-100 px-3 py-1.5">
              <CheckCircle2 class="h-3.5 w-3.5" /> LUNAS
            </span>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Pendapatan Harian</p>
            <h3 class="text-3xl font-black text-slate-800 truncate" :title="formatCurrency(dashboardData.daily_revenue)">{{ formatCurrency(dashboardData.daily_revenue) }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Hari Ini</p>
          </div>
        </div>

        <!-- Pendapatan Bulanan -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-amber-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-amber-50 text-amber-600 p-3 rounded-none border border-amber-100">
              <Wallet class="h-6 w-6" />
            </div>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Pendapatan Bulanan</p>
            <h3 class="text-3xl font-black text-slate-800 truncate" :title="formatCurrency(dashboardData.monthly_revenue)">{{ formatCurrency(dashboardData.monthly_revenue) }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Bulan Ini</p>
          </div>
        </div>

        <!-- Total Pendapatan -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-indigo-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-indigo-50 text-indigo-600 p-3 rounded-none border border-indigo-100">
              <TrendingUp class="h-6 w-6" />
            </div>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Total Pendapatan</p>
            <h3 class="text-3xl font-black text-slate-800 truncate" :title="formatCurrency(dashboardData.total_revenue)">{{ formatCurrency(dashboardData.total_revenue) }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Keseluruhan</p>
          </div>
        </div>
      </div>

      <!-- Detail & Activities Section -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Transaksi Terbaru -->
        <div class="lg:col-span-2 bg-white rounded-none shadow-md border border-slate-200">
          <div class="p-5 border-b-2 border-slate-100 flex items-center justify-between bg-slate-50">
            <div class="flex items-center gap-3">
              <div class="w-1.5 h-6 bg-teal-500"></div>
              <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest">Transaksi Terbaru</h2>
            </div>
            <router-link to="/kasir/billing" class="text-xs font-bold text-slate-600 hover:text-slate-900 uppercase tracking-widest bg-white border border-slate-200 px-3 py-1.5 shadow-sm hover:shadow transition-all">Lihat Semua</router-link>
          </div>
          
          <div class="divide-y divide-slate-100">
            <div v-if="!dashboardData.recent_transactions?.length" class="p-12 text-center">
              <Receipt class="h-12 w-12 text-slate-200 mx-auto mb-4" />
              <p class="text-slate-400 font-bold uppercase text-xs tracking-widest">Belum ada transaksi</p>
            </div>
            
            <div v-for="txn in dashboardData.recent_transactions" :key="txn.id" class="p-5 flex gap-4 hover:bg-slate-50 transition-colors">
              <div class="mt-0.5">
                <div class="h-10 w-10 rounded-none bg-teal-50 border border-teal-100 flex items-center justify-center">
                  <Receipt class="h-4 w-4 text-teal-600" />
                </div>
              </div>
              <div class="flex-1 flex flex-col md:flex-row md:items-center justify-between gap-2">
                <div>
                  <div class="flex items-center gap-2 mb-1">
                    <p class="text-[13px] font-black text-slate-800">{{ txn.patient?.name || 'Pasien Umum' }}</p>
                    <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 border border-emerald-100 uppercase tracking-widest" v-if="txn.status === 'paid'">Lunas</span>
                  </div>
                  <p class="text-[12px] font-medium text-slate-600">{{ formatDate(txn.paid_at) }}</p>
                  <div class="mt-2">
                    <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 border border-slate-200 uppercase tracking-widest">{{ txn.payment_method || 'Tunai' }}</span>
                  </div>
                </div>
                <div class="text-right">
                  <p class="text-lg font-black text-teal-600">+{{ formatCurrency(txn.total_amount) }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Quick Actions & Info -->
        <div class="space-y-6">
          <!-- Quick Access -->
          <div class="bg-slate-900 rounded-none shadow-md border border-slate-800 border-t-4 border-t-teal-500 p-6 text-white relative overflow-hidden">
            <div class="relative z-10">
              <h3 class="text-sm font-black uppercase tracking-widest mb-2 flex items-center gap-2">
                <Activity class="h-4 w-4 text-teal-400" /> Layanan Cepat
              </h3>
              <p class="text-slate-400 text-xs font-medium leading-relaxed mb-6">Akses menu kasir dengan cepat.</p>
              <div class="space-y-3">
                <router-link to="/kasir/billing" class="flex items-center justify-between p-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors group">
                  <span class="text-xs font-bold uppercase tracking-widest text-slate-200 group-hover:text-white">Billing & Tagihan</span>
                  <ChevronRight class="h-4 w-4 text-teal-500 group-hover:text-teal-400 group-hover:translate-x-1 transition-transform" />
                </router-link>
                <router-link to="/kasir/payments" class="flex items-center justify-between p-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors group">
                  <span class="text-xs font-bold uppercase tracking-widest text-slate-200 group-hover:text-white">Proses Pembayaran</span>
                  <ChevronRight class="h-4 w-4 text-teal-500 group-hover:text-teal-400 group-hover:translate-x-1 transition-transform" />
                </router-link>
              </div>
            </div>
            <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
          </div>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
