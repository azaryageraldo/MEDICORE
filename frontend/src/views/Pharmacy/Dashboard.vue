<script setup>
import { ref, onMounted, computed } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from '@/components/layout/Breadcrumb.vue';
import VueApexCharts from 'vue3-apexcharts';
import api from '@/services/api';
import {
    Pill, FileText, CheckCircle2, AlertTriangle, Clock, AlertCircle,
    Package, TrendingUp, Activity, Users, ChevronRight, Info,
    CalendarX, ShieldAlert, Loader2
} from 'lucide-vue-next';

const loading = ref(true);
const data = ref({
    stats: {
        prescriptions_today:   0,
        dispensed_today:       0,
        medicines_out_today:   0,
        pending_prescriptions: 0,
        total_medicines:       0,
        low_stock_count:       0,
        near_expiry_count:     0,
    },
    charts: {
        medicine_usage: [],
        prescriptions:  [],
    },
    notifications:         [],
    recent_prescriptions:  [],
    recent_activities:     [],
    low_stock_medicines:   [],
    near_expiry_medicines: [],
});

const fetchDashboard = async () => {
    loading.value = true;
    try {
        const response = await api.get('/pharmacy-panel/dashboard');
        data.value = response.data;
    } catch (error) {
        console.error('Gagal memuat dashboard farmasi:', error);
    } finally {
        loading.value = false;
    }
};

onMounted(() => fetchDashboard());

// ── Chart: Medicine Usage 7 Hari ─────────────────────────────
const usageChartOptions = computed(() => ({
    chart: { toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' },
    stroke: { curve: 'smooth', width: 3 },
    colors: ['#14b8a6'],
    fill: {
        type: 'gradient',
        gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.05, stops: [50, 100, 100] }
    },
    xaxis: {
        categories: data.value.charts.medicine_usage.map(v => v.date),
        axisBorder: { show: false }, axisTicks: { show: false },
        labels: { style: { colors: '#94a3b8', fontSize: '11px', fontWeight: 700 } }
    },
    yaxis: { show: false },
    grid: { show: false },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light', y: { formatter: val => `${val} item` } },
}));

const usageChartSeries = computed(() => [{
    name: 'Obat Keluar',
    data: data.value.charts.medicine_usage.map(v => v.count),
}]);

// ── Chart: Resep Masuk 7 Hari ────────────────────────────────
const prescriptionChartOptions = computed(() => ({
    chart: { toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' },
    stroke: { curve: 'smooth', width: 3 },
    colors: ['#6366f1'],
    fill: {
        type: 'gradient',
        gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.05, stops: [50, 100, 100] }
    },
    xaxis: {
        categories: data.value.charts.prescriptions.map(v => v.date),
        axisBorder: { show: false }, axisTicks: { show: false },
        labels: { style: { colors: '#94a3b8', fontSize: '11px', fontWeight: 700 } }
    },
    yaxis: { show: false },
    grid: { show: false },
    dataLabels: { enabled: false },
    tooltip: { theme: 'light', y: { formatter: val => `${val} resep` } },
}));

const prescriptionChartSeries = computed(() => [{
    name: 'Resep Masuk',
    data: data.value.charts.prescriptions.map(v => v.count),
}]);

// ── Helpers ───────────────────────────────────────────────────
const statusLabel = (status) => ({
    pending:    { text: 'Menunggu', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
    dispensed:  { text: 'Selesai',  cls: 'bg-teal-50 text-teal-700 border-teal-200'   },
    cancelled:  { text: 'Batal',    cls: 'bg-red-50 text-red-700 border-red-200'       },
})[status] || { text: status, cls: 'bg-slate-100 text-slate-600 border-slate-200' };

const notifStyle = (type) => ({
    warning: { border: 'border-l-amber-500', text: 'text-amber-500', IconComp: AlertTriangle },
    danger:  { border: 'border-l-red-500',   text: 'text-red-500',   IconComp: CalendarX    },
    info:    { border: 'border-l-blue-500',  text: 'text-blue-500',  IconComp: Info         },
})[type] || { border: 'border-l-slate-400', text: 'text-slate-500', IconComp: Info };

const today = new Date().toLocaleDateString('id-ID', {
    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
});
</script>

<template>
  <DashboardLayout>

    <!-- ── Loading State ───────────────────────── -->
    <div v-if="loading" class="flex items-center justify-center min-h-[60vh]">
      <Loader2 class="h-10 w-10 animate-spin text-teal-600" />
    </div>

    <div v-else class="space-y-6 pb-12 bg-slate-50 p-6 min-h-screen">

      <!-- ── Breadcrumb ─────────────────────────── -->
      <Breadcrumb :items="[{ label: 'Panel Farmasi' }, { label: 'Dashboard' }]" />

      <!-- ── Header ────────────────────────────── -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Dashboard Farmasi</h1>
          <p class="text-slate-500 font-medium mt-1">Pantau resep, inventaris obat, dan aktivitas farmasi secara real-time.</p>
        </div>
        <div class="flex items-center gap-2 text-sm font-bold text-slate-700 bg-white px-4 py-3 shadow-sm border border-slate-200 border-l-4 border-l-teal-500">
          <Clock class="h-4 w-4 text-teal-600" />
          {{ today }}
        </div>
      </div>

      <!-- ── Stat Cards (6 cards) ───────────────── -->
      <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">

        <!-- Resep Hari Ini -->
        <div class="bg-white p-5 border border-slate-200 border-t-4 border-t-teal-500 shadow-sm hover:shadow-md transition-all col-span-1">
          <div class="flex items-center justify-between mb-4">
            <div class="h-10 w-10 bg-teal-50 border border-teal-100 flex items-center justify-center">
              <FileText class="h-5 w-5 text-teal-600" />
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-teal-600 bg-teal-50 border border-teal-100 px-2 py-1">Hari Ini</span>
          </div>
          <h3 class="text-3xl font-black text-slate-800">{{ data.stats.prescriptions_today }}</h3>
          <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Resep Masuk</p>
        </div>

        <!-- Pending -->
        <div class="bg-white p-5 border border-slate-200 border-t-4 border-t-amber-500 shadow-sm hover:shadow-md transition-all col-span-1"  >
          <div class="flex items-center justify-between mb-4">
            <div class="h-10 w-10 bg-amber-50 border border-amber-100 flex items-center justify-center">
              <AlertCircle class="h-5 w-5 text-amber-600" />
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-amber-600 bg-amber-50 border border-amber-100 px-2 py-1">Pending</span>
          </div>
          <h3 class="text-3xl font-black text-slate-800">{{ data.stats.pending_prescriptions }}</h3>
          <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Belum Diproses</p>
        </div>

        <!-- Dispensed Today -->
        <div class="bg-white p-5 border border-slate-200 border-t-4 border-t-emerald-500 shadow-sm hover:shadow-md transition-all col-span-1">
          <div class="flex items-center justify-between mb-4">
            <div class="h-10 w-10 bg-emerald-50 border border-emerald-100 flex items-center justify-center">
              <CheckCircle2 class="h-5 w-5 text-emerald-600" />
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600 bg-emerald-50 border border-emerald-100 px-2 py-1">Selesai</span>
          </div>
          <h3 class="text-3xl font-black text-slate-800">{{ data.stats.dispensed_today }}</h3>
          <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Ditebus Hari Ini</p>
        </div>

        <!-- Obat Keluar -->
        <div class="bg-white p-5 border border-slate-200 border-t-4 border-t-indigo-500 shadow-sm hover:shadow-md transition-all col-span-1">
          <div class="flex items-center justify-between mb-4">
            <div class="h-10 w-10 bg-indigo-50 border border-indigo-100 flex items-center justify-center">
              <TrendingUp class="h-5 w-5 text-indigo-600" />
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-indigo-600 bg-indigo-50 border border-indigo-100 px-2 py-1">Item</span>
          </div>
          <h3 class="text-3xl font-black text-slate-800">{{ data.stats.medicines_out_today }}</h3>
          <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Obat Keluar</p>
        </div>

        <!-- Total Obat -->
        <div class="bg-white p-5 border border-slate-200 border-t-4 border-t-violet-500 shadow-sm hover:shadow-md transition-all col-span-1">
          <div class="flex items-center justify-between mb-4">
            <div class="h-10 w-10 bg-violet-50 border border-violet-100 flex items-center justify-center">
              <Pill class="h-5 w-5 text-violet-600" />
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-violet-600 bg-violet-50 border border-violet-100 px-2 py-1">Total</span>
          </div>
          <h3 class="text-3xl font-black text-slate-800">{{ data.stats.total_medicines }}</h3>
          <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Item Obat</p>
        </div>

        <!-- Stok Menipis -->
        <div class="bg-white p-5 border border-slate-200 border-t-4 border-t-rose-500 shadow-sm hover:shadow-md transition-all col-span-1">
          <div class="flex items-center justify-between mb-4">
            <div class="h-10 w-10 bg-rose-50 border border-rose-100 flex items-center justify-center">
              <Package class="h-5 w-5 text-rose-600" />
            </div>
            <span class="text-[10px] font-black uppercase tracking-widest text-rose-600 bg-rose-50 border border-rose-100 px-2 py-1">Alert</span>
          </div>
          <h3 class="text-3xl font-black text-slate-800">{{ data.stats.low_stock_count }}</h3>
          <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Stok Menipis</p>
        </div>
      </div>

      <!-- ── Charts ──────────────────────────────── -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Grafik Obat Keluar -->
        <div class="bg-white border border-slate-200 shadow-sm p-6">
          <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
              <div class="w-2 h-8 bg-teal-500"></div>
              <div>
                <h2 class="text-lg font-black text-slate-800 uppercase tracking-tight">Penggunaan Obat</h2>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">7 Hari Terakhir (Item Keluar)</p>
              </div>
            </div>
          </div>
          <VueApexCharts type="area" height="260" :options="usageChartOptions" :series="usageChartSeries" />
        </div>

        <!-- Grafik Resep Masuk -->
        <div class="bg-white border border-slate-200 shadow-sm p-6">
          <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
              <div class="w-2 h-8 bg-indigo-500"></div>
              <div>
                <h2 class="text-lg font-black text-slate-800 uppercase tracking-tight">Resep Masuk</h2>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">7 Hari Terakhir</p>
              </div>
            </div>
          </div>
          <VueApexCharts type="area" height="260" :options="prescriptionChartOptions" :series="prescriptionChartSeries" />
        </div>
      </div>

      <!-- ── Main Bottom Section ────────────────── -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Antrian Resep Terbaru (2/3 width) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 shadow-sm">
          <div class="p-5 border-b-2 border-slate-100 bg-slate-50 flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-1.5 h-6 bg-teal-600"></div>
              <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest">Antrian Resep Terbaru</h2>
            </div>
            <router-link to="/pharmacy/prescriptions" class="text-xs font-bold text-slate-600 hover:text-teal-700 uppercase tracking-widest bg-white border border-slate-200 px-3 py-1.5 hover:border-teal-300 transition-all">
              Lihat Semua
            </router-link>
          </div>

          <div v-if="data.recent_prescriptions.length === 0" class="p-12 text-center">
            <FileText class="h-12 w-12 text-slate-200 mx-auto mb-3" />
            <p class="text-slate-400 font-bold uppercase text-xs tracking-widest">Belum ada resep masuk</p>
          </div>

          <div v-else class="divide-y divide-slate-100">
            <div v-for="rx in data.recent_prescriptions" :key="rx.id"
              class="p-4 flex items-start gap-4 hover:bg-slate-50 transition-colors">
              <!-- Icon -->
              <div class="h-10 w-10 bg-teal-50 border border-teal-100 flex items-center justify-center shrink-0">
                <Pill class="h-5 w-5 text-teal-600" />
              </div>
              <!-- Info -->
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2 mb-1">
                  <p class="text-[13px] font-black text-slate-800 truncate">
                    {{ rx.medical_record?.patient?.name || 'Pasien' }}
                  </p>
                  <span :class="`text-[10px] font-black uppercase tracking-widest border px-2 py-0.5 shrink-0 ${statusLabel(rx.status).cls}`">
                    {{ statusLabel(rx.status).text }}
                  </span>
                </div>
                <p class="text-[11px] text-slate-500 font-medium">
                  Dokter: {{ rx.medical_record?.doctor?.name || '-' }}
                </p>
                <div class="flex flex-wrap gap-1 mt-2">
                  <span v-for="item in rx.items" :key="item.id"
                    class="text-[10px] font-bold bg-indigo-50 border border-indigo-100 text-indigo-700 px-2 py-0.5">
                    {{ item.medicine?.name || '-' }} ×{{ item.quantity }}
                  </span>
                </div>
              </div>
              <!-- Time -->
              <span class="text-[10px] font-bold text-slate-400 shrink-0 bg-slate-100 border border-slate-200 px-2 py-1 uppercase tracking-widest self-start">
                {{ new Date(rx.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}
              </span>
            </div>
          </div>
        </div>

        <!-- Right Column: Notifikasi + Quick Access -->
        <div class="space-y-6">

          <!-- Notifikasi -->
          <div class="bg-white border border-slate-200 shadow-sm">
            <div class="p-5 border-b-2 border-slate-100 bg-slate-50 flex items-center gap-3">
              <div class="w-1.5 h-6 bg-amber-500"></div>
              <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest">
                Notifikasi
                <span v-if="data.notifications.length" class="ml-2 text-[10px] bg-amber-500 text-white px-2 py-0.5 font-black">
                  {{ data.notifications.length }}
                </span>
              </h2>
            </div>
            <div class="p-4 space-y-3 max-h-[340px] overflow-y-auto">
              <div v-if="data.notifications.length === 0" class="p-8 text-center bg-slate-50 border border-slate-100">
                <CheckCircle2 class="h-10 w-10 text-emerald-400 mx-auto mb-3" />
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Semua sistem aman</p>
              </div>
              <div v-for="(notif, idx) in data.notifications" :key="idx"
                class="flex gap-3 p-3 border border-slate-200 border-l-4 hover:shadow-sm transition-all bg-white"
                :class="notifStyle(notif.type).border">
                <component :is="notifStyle(notif.type).IconComp"
                  class="h-4 w-4 shrink-0 mt-0.5"
                  :class="notifStyle(notif.type).text" />
                <div>
                  <p class="text-[12px] font-black text-slate-800 leading-tight">{{ notif.title }}</p>
                  <p class="text-[11px] font-medium text-slate-600 leading-relaxed mt-1">{{ notif.message }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Quick Access -->
          <div class="bg-slate-900 border border-slate-800 border-t-4 border-t-teal-500 p-6 text-white relative overflow-hidden shadow-sm">
            <div class="relative z-10">
              <h3 class="text-sm font-black uppercase tracking-widest mb-2 flex items-center gap-2">
                <Activity class="h-4 w-4 text-teal-400" /> Akses Cepat
              </h3>
              <p class="text-slate-400 text-xs font-medium leading-relaxed mb-5">Kelola resep dan inventaris farmasi.</p>
              <div class="space-y-3">
                <router-link to="/pharmacy/prescriptions"
                  class="flex items-center justify-between p-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors group">
                  <div class="flex items-center gap-2">
                    <FileText class="h-4 w-4 text-teal-400" />
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-200 group-hover:text-white">E-Prescription</span>
                  </div>
                  <ChevronRight class="h-4 w-4 text-teal-500 group-hover:translate-x-1 transition-transform" />
                </router-link>
                <router-link to="/pharmacy/medicines"
                  class="flex items-center justify-between p-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors group">
                  <div class="flex items-center gap-2">
                    <Pill class="h-4 w-4 text-teal-400" />
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-200 group-hover:text-white">Master Data Obat</span>
                  </div>
                  <ChevronRight class="h-4 w-4 text-teal-500 group-hover:translate-x-1 transition-transform" />
                </router-link>
                <router-link to="/pharmacy/reports"
                  class="flex items-center justify-between p-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors group">
                  <div class="flex items-center gap-2">
                    <ShieldAlert class="h-4 w-4 text-teal-400" />
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-200 group-hover:text-white">Laporan / Riwayat</span>
                  </div>
                  <ChevronRight class="h-4 w-4 text-teal-500 group-hover:translate-x-1 transition-transform" />
                </router-link>
              </div>
            </div>
            <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
          </div>
        </div>
      </div>

      <!-- ── Aktivitas Terbaru ──────────────────── -->
      <div class="bg-white border border-slate-200 shadow-sm">
        <div class="p-5 border-b-2 border-slate-100 bg-slate-50 flex items-center gap-3">
          <div class="w-1.5 h-6 bg-slate-800"></div>
          <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest">Aktivitas Farmasi Terbaru</h2>
        </div>
        <div v-if="data.recent_activities.length === 0" class="p-12 text-center">
          <Activity class="h-12 w-12 text-slate-200 mx-auto mb-3" />
          <p class="text-slate-400 font-bold uppercase text-xs tracking-widest">Belum ada aktivitas tercatat</p>
        </div>
        <div v-else class="divide-y divide-slate-100">
          <div v-for="activity in data.recent_activities" :key="activity.id"
            class="p-5 flex gap-4 hover:bg-slate-50 transition-colors">
            <div class="h-10 w-10 bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0">
              <Users class="h-4 w-4 text-slate-600" />
            </div>
            <div class="flex-1">
              <div class="flex items-center justify-between mb-1">
                <p class="text-[13px] font-black text-slate-800">{{ activity.user?.name || 'Sistem' }}</p>
                <span class="text-[10px] font-bold text-slate-500 bg-slate-100 border border-slate-200 px-2 py-0.5 uppercase tracking-widest">
                  {{ new Date(activity.created_at).toLocaleString('id-ID', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: 'short' }) }}
                </span>
              </div>
              <p class="text-[12px] font-medium text-slate-600">{{ activity.description }}</p>
              <span class="mt-2 inline-block text-[9px] font-black px-2 py-1 bg-slate-800 text-white uppercase tracking-widest">
                {{ activity.action }}
              </span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </DashboardLayout>
</template>
