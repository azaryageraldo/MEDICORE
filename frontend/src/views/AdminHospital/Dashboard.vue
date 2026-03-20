<script setup>
import { ref, onMounted, computed } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import api from '@/services/api';
import VueApexCharts from 'vue3-apexcharts';
import { 
  Users, 
  Calendar, 
  Activity, 
  Pill, 
  DollarSign, 
  TrendingUp,
  UserPlus,
  Clock,
  AlertTriangle,
  Info,
  CheckCircle2,
  ChevronRight,
  Stethoscope,
  ArrowUpRight,
  ArrowDownRight,
  Mail,
  Phone,
  MapPin,
  Globe,
  Building
} from 'lucide-vue-next';

const loading = ref(true);
const dashboardData = ref({
  hospital: null,
  stats: {
    patients: { today: 0, monthly: 0, yearly: 0 },
    active_doctors: 0,
    appointments_today: 0,
    outpatient: 0,
    inpatient: 0,
    revenue: { today: 0, monthly: 0 }
  },
  charts: {
    visits: [],
    revenue: []
  },
  notifications: [],
  recent_activities: []
});

const fetchDashboardData = async () => {
  try {
    loading.value = true;
    const response = await api.get('/admin-hospital/dashboard');
    dashboardData.value = response.data;
  } catch (error) {
    console.error('Failed to fetch dashboard data:', error);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  fetchDashboardData();
});

// Chart Options
const visitChartOptions = computed(() => ({
  chart: {
    id: 'visit-chart',
    toolbar: { show: false },
    fontFamily: 'inherit',
  },
  stroke: { curve: 'smooth', width: 3 },
  colors: ['#0d9488'],
  fill: {
    type: 'gradient',
    gradient: {
      shadeIntensity: 1,
      opacityFrom: 0.45,
      opacityTo: 0.05,
      stops: [50, 100, 100]
    }
  },
  xaxis: {
    categories: dashboardData.value.charts.visits.map(v => v.date),
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  yaxis: { show: false },
  grid: { show: false },
  dataLabels: { enabled: false },
  tooltip: { theme: 'light' }
}));

const visitChartSeries = computed(() => [{
  name: 'Kunjungan',
  data: dashboardData.value.charts.visits.map(v => v.count)
}]);

const revenueChartOptions = computed(() => ({
  chart: {
    id: 'revenue-chart',
    toolbar: { show: false },
    fontFamily: 'inherit',
  },
  stroke: { curve: 'smooth', width: 3 },
  colors: ['#3b82f6'],
  fill: {
    type: 'gradient',
    gradient: {
      shadeIntensity: 1,
      opacityFrom: 0.45,
      opacityTo: 0.05,
      stops: [50, 100, 100]
    }
  },
  xaxis: {
    categories: dashboardData.value.charts.revenue.map(r => r.date),
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  yaxis: { show: false },
  grid: { show: false },
  dataLabels: { enabled: false },
  tooltip: { 
    theme: 'light',
    y: {
      formatter: (val) => `Rp ${val.toLocaleString('id-ID')}`
    }
  }
}));

const revenueChartSeries = computed(() => [{
  name: 'Pendapatan',
  data: dashboardData.value.charts.revenue.map(r => r.amount)
}]);

const formatCurrency = (value) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(value);
};
</script>

<template>
  <DashboardLayout>
    <div v-if="loading" class="flex items-center justify-center min-h-[60vh]">
      <div class="animate-spin h-12 w-12 border-4 border-teal-600 border-t-transparent"></div>
    </div>

    <div v-else class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none">
      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Dashboard Admin RS</h1>
          <p class="text-slate-500 font-medium mt-1">Monitoring operasional rumah sakit secara real-time.</p>
        </div>
        <div class="flex items-center gap-2 text-sm font-bold text-slate-700 bg-white px-4 py-3 rounded-none shadow-sm border border-slate-200 border-l-4 border-l-teal-500">
          <Clock class="h-4 w-4 text-teal-600" />
          {{ new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}
        </div>
      </div>

      <!-- Hospital Info Card -->
      <div v-if="dashboardData.hospital" class="bg-slate-900 rounded-none p-6 text-white shadow-lg relative overflow-hidden border-b-4 border-teal-500">
        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center gap-6">
          <div class="h-24 w-24 bg-slate-800 rounded-none flex items-center justify-center border border-slate-700 shrink-0 shadow-inner">
            <Building class="h-12 w-12 text-teal-400" />
          </div>
          <div class="flex-1">
            <h2 class="text-3xl font-black tracking-tight mb-3 text-white">{{ dashboardData.hospital.name }}</h2>
            <div class="flex flex-wrap items-center gap-y-3 gap-x-6 text-sm font-medium text-slate-300">
              <span v-if="dashboardData.hospital.email" class="flex items-center gap-2 bg-slate-800 px-3 py-1.5 border border-slate-700"><Mail class="h-4 w-4 text-teal-400" /> {{ dashboardData.hospital.email }}</span>
              <span v-if="dashboardData.hospital.phone" class="flex items-center gap-2 bg-slate-800 px-3 py-1.5 border border-slate-700"><Phone class="h-4 w-4 text-teal-400" /> {{ dashboardData.hospital.phone }}</span>
              <span v-if="dashboardData.hospital.address" class="flex items-center gap-2 bg-slate-800 px-3 py-1.5 border border-slate-700"><MapPin class="h-4 w-4 text-teal-400" /> {{ dashboardData.hospital.address }}</span>
              <span v-if="dashboardData.hospital.domain" class="flex items-center gap-2 bg-slate-800 px-3 py-1.5 border border-slate-700"><Globe class="h-4 w-4 text-teal-400" /> {{ dashboardData.hospital.domain }}</span>
            </div>
          </div>
        </div>
        <div class="absolute right-0 top-0 h-full w-1/3 bg-gradient-to-l from-teal-900/40 to-transparent pointer-events-none"></div>
        <Building class="absolute -right-10 -bottom-10 h-72 w-72 text-slate-800 opacity-50" />
      </div>

      <!-- Main Stats Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Total Pasien -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-blue-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-blue-50 text-blue-600 p-3 rounded-none border border-blue-100">
              <Users class="h-6 w-6" />
            </div>
            <div class="flex flex-col items-end bg-slate-50 px-2 py-1 border border-slate-100">
              <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Tahun Ini</span>
              <span class="text-xs font-black text-blue-600">+{{ dashboardData.stats.patients.yearly }}</span>
            </div>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Total Pasien</p>
            <h3 class="text-4xl font-black text-slate-800">{{ dashboardData.stats.patients.monthly }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Bulan Ini</p>
          </div>
        </div>

        <!-- Dokter Aktif -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-teal-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-teal-50 text-teal-600 p-3 rounded-none border border-teal-100">
              <Stethoscope class="h-6 w-6" />
            </div>
            <span class="flex items-center gap-1.5 text-xs font-black text-teal-600 bg-teal-50 border border-teal-100 px-3 py-1.5">
              <CheckCircle2 class="h-3.5 w-3.5" /> AKTIF
            </span>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Dokter Aktif</p>
            <h3 class="text-4xl font-black text-slate-800">{{ dashboardData.stats.active_doctors }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Siap Melayani</p>
          </div>
        </div>

        <!-- Appointment Hari Ini -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-amber-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-amber-50 text-amber-600 p-3 rounded-none border border-amber-100">
              <Calendar class="h-6 w-6" />
            </div>
            <div class="text-right bg-slate-50 px-2 py-1 border border-slate-100">
              <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Antrian</span>
              <span class="text-xs font-black text-amber-600">{{ dashboardData.stats.appointments_today }} Total</span>
            </div>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Janji Temu</p>
            <h3 class="text-4xl font-black text-slate-800">{{ dashboardData.stats.appointments_today }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Hari Ini</p>
          </div>
        </div>

        <!-- Pendapatan Hari Ini -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200 border-t-4 border-t-indigo-500 relative overflow-hidden group hover:shadow-lg transition-all">
          <div class="flex items-center justify-between mb-6">
            <div class="bg-indigo-50 text-indigo-600 p-3 rounded-none border border-indigo-100">
              <DollarSign class="h-6 w-6" />
            </div>
            <div class="text-right bg-slate-50 px-2 py-1 border border-slate-100">
              <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Bulan Ini</span>
              <span class="text-xs font-black text-indigo-600">{{ formatCurrency(dashboardData.stats.revenue.monthly) }}</span>
            </div>
          </div>
          <div>
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">Pendapatan</p>
            <h3 class="text-3xl font-black text-slate-800 truncate" :title="formatCurrency(dashboardData.stats.revenue.today)">{{ formatCurrency(dashboardData.stats.revenue.today) }}</h3>
            <p class="text-[11px] font-bold text-slate-400 mt-2 uppercase tracking-wide bg-slate-100 inline-block px-2 py-0.5 border border-slate-200">Hari Ini</p>
          </div>
        </div>
      </div>

      <!-- Charts Section -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Visit Chart -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200">
          <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
              <div class="w-2 h-8 bg-teal-500"></div>
              <div>
                <h2 class="text-lg font-black text-slate-800 uppercase tracking-tight">Grafik Kunjungan</h2>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">7 Hari Terakhir</p>
              </div>
            </div>
            <div class="flex items-center gap-2 text-xs font-black text-teal-700 bg-teal-50 border border-teal-100 px-3 py-1.5">
              <ArrowUpRight class="h-3 w-3" /> +12% vs minggu lalu
            </div>
          </div>
          <VueApexCharts 
            type="area" 
            height="300" 
            :options="visitChartOptions" 
            :series="visitChartSeries" 
          />
        </div>

        <!-- Revenue Chart -->
        <div class="bg-white p-6 rounded-none shadow-md border border-slate-200">
          <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
              <div class="w-2 h-8 bg-blue-500"></div>
              <div>
                <h2 class="text-lg font-black text-slate-800 uppercase tracking-tight">Grafik Pendapatan</h2>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">7 Hari Terakhir</p>
              </div>
            </div>
            <div class="flex items-center gap-2 text-xs font-black text-blue-700 bg-blue-50 border border-blue-100 px-3 py-1.5">
              <ArrowUpRight class="h-3 w-3" /> +8.4% vs minggu lalu
            </div>
          </div>
          <VueApexCharts 
            type="area" 
            height="300" 
            :options="revenueChartOptions" 
            :series="revenueChartSeries" 
          />
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Activities -->
        <div class="lg:col-span-2 bg-white rounded-none shadow-md border border-slate-200">
          <div class="p-5 border-b-2 border-slate-100 flex items-center justify-between bg-slate-50">
            <div class="flex items-center gap-3">
              <div class="w-1.5 h-6 bg-slate-800"></div>
              <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest">Aktivitas Terakhir User</h2>
            </div>
            <button class="text-xs font-bold text-slate-600 hover:text-slate-900 uppercase tracking-widest bg-white border border-slate-200 px-3 py-1.5 shadow-sm hover:shadow transition-all">Lihat Semua</button>
          </div>
          <div class="divide-y divide-slate-100">
            <div v-if="dashboardData.recent_activities.length === 0" class="p-12 text-center">
              <Activity class="h-12 w-12 text-slate-200 mx-auto mb-4" />
              <p class="text-slate-400 font-bold uppercase text-xs tracking-widest">Belum ada aktivitas</p>
            </div>
            <div v-for="activity in dashboardData.recent_activities" :key="activity.id" class="p-5 flex gap-4 hover:bg-slate-50 transition-colors">
              <div class="mt-0.5">
                <div class="h-10 w-10 rounded-none bg-slate-100 border border-slate-200 flex items-center justify-center">
                  <Users class="h-4 w-4 text-slate-600" />
                </div>
              </div>
              <div class="flex-1">
                <div class="flex items-center justify-between mb-1">
                  <p class="text-[13px] font-black text-slate-800">{{ activity.user?.name || 'Sistem' }}</p>
                  <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 border border-slate-200 uppercase tracking-widest">{{ new Date(activity.created_at).toLocaleTimeString() }}</span>
                </div>
                <p class="text-[12px] font-medium text-slate-600">{{ activity.description }}</p>
                <div class="mt-3 flex items-center gap-2">
                  <span class="text-[9px] font-black px-2 py-1 bg-slate-800 text-white uppercase tracking-widest">{{ activity.action }}</span>
                  <span class="text-[10px] font-bold text-slate-400 bg-slate-50 border border-slate-100 px-2 py-0.5 uppercase tracking-widest">{{ activity.model || 'General' }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Notifications -->
        <div class="space-y-6">
          <div class="bg-white rounded-none shadow-md border border-slate-200">
            <div class="p-5 border-b-2 border-slate-100 bg-slate-50 flex items-center gap-3">
              <div class="w-1.5 h-6 bg-amber-500"></div>
              <h2 class="text-sm font-black text-slate-800 uppercase tracking-widest">Pusat Notifikasi</h2>
            </div>
            <div class="p-5 space-y-4">
              <div v-if="dashboardData.notifications.length === 0" class="p-8 text-center bg-slate-50 border border-slate-100">
                <CheckCircle2 class="h-10 w-10 text-emerald-400 mx-auto mb-3" />
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Semua sistem aman</p>
              </div>
              <div v-for="(notif, idx) in dashboardData.notifications" :key="idx" 
                class="flex gap-4 p-4 border transition-all hover:shadow-md bg-white"
                :class="notif.type === 'warning' ? 'border-l-4 border-l-amber-500 border-slate-200' : 'border-l-4 border-l-blue-500 border-slate-200'"
              >
                <div class="mt-0.5" :class="notif.type === 'warning' ? 'text-amber-500' : 'text-blue-500'">
                  <component :is="notif.type === 'warning' ? AlertTriangle : Info" class="h-5 w-5" />
                </div>
                <div>
                  <p class="text-[13px] font-black text-slate-800 tracking-tight">{{ notif.title }}</p>
                  <p class="text-[12px] font-medium text-slate-600 leading-relaxed mt-1">{{ notif.message }}</p>
                  <p class="text-[9px] font-black text-slate-400 mt-3 uppercase tracking-widest bg-slate-50 inline-block px-2 py-0.5 border border-slate-100">{{ new Date(notif.created_at).toLocaleDateString() }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Quick Access -->
          <div class="bg-slate-900 rounded-none shadow-md border border-slate-800 border-t-4 border-t-teal-500 p-6 text-white relative overflow-hidden">
            <div class="relative z-10">
              <h3 class="text-sm font-black uppercase tracking-widest mb-2 flex items-center gap-2">
                <Activity class="h-4 w-4 text-teal-400" /> Layanan Cepat
              </h3>
              <p class="text-slate-400 text-xs font-medium leading-relaxed mb-6">Akses fitur manajemen rumah sakit dengan mudah.</p>
              <div class="space-y-3">
                <router-link to="/admin-hospital/doctors" class="flex items-center justify-between p-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors group">
                  <span class="text-xs font-bold uppercase tracking-widest text-slate-200 group-hover:text-white">Manajemen Dokter</span>
                  <ChevronRight class="h-4 w-4 text-teal-500 group-hover:text-teal-400 group-hover:translate-x-1 transition-transform" />
                </router-link>
                <router-link to="/admin-hospital/patients" class="flex items-center justify-between p-3 bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors group">
                  <span class="text-xs font-bold uppercase tracking-widest text-slate-200 group-hover:text-white">Manajemen Pasien</span>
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

<style scoped>
.apexcharts-canvas {
  margin: 0 auto;
}
</style>
