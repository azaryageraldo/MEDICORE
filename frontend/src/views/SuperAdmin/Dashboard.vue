<script setup>
import { ref, computed, onMounted } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import { Card, CardContent } from "@/components/ui/card";
import {
  Hospital, Users, Stethoscope, UserRound, Building2,
  TrendingUp, Clock, AlertTriangle, CheckCircle2, XCircle,
  Activity
} from "lucide-vue-next";
import VueApexCharts from 'vue3-apexcharts';
import api from '@/services/api';

// ─── State ────────────────────────────────────────────────────────────────
const isLoading = ref(true);
const data = ref(null);

// ─── Fetch ─────────────────────────────────────────────────────────────────
const fetchDashboard = async () => {
  try {
    const res = await api.get('/superadmin/dashboard');
    data.value = res.data.data;
  } catch (e) {
    console.error('Gagal memuat dashboard', e);
  } finally {
    isLoading.value = false;
  }
};

onMounted(fetchDashboard);

// ─── Stat Cards ────────────────────────────────────────────────────────────
const statCards = computed(() => {
  if (!data.value) return [];
  return [
    {
      label: 'Total Rumah Sakit',
      value: data.value.total_hospitals ?? 0,
      icon: Hospital,
      color: 'teal',
      sub: `${data.value.active_hospitals ?? 0} Aktif`,
    },
    {
      label: 'RS Aktif',
      value: data.value.active_hospitals ?? 0,
      icon: CheckCircle2,
      color: 'green',
      sub: 'Status Aktif',
    },
    {
      label: 'RS Nonaktif / Suspend',
      value: data.value.inactive_hospitals ?? 0,
      icon: XCircle,
      color: 'rose',
      sub: 'Perlu Tindakan',
    },
    {
      label: 'Total User Sistem',
      value: data.value.total_users ?? 0,
      icon: Users,
      color: 'blue',
      sub: 'Semua Role',
    },
    {
      label: 'Total Dokter',
      value: data.value.total_doctors ?? 0,
      icon: Stethoscope,
      color: 'violet',
      sub: 'Terdaftar',
    },
    {
      label: 'Total Pasien',
      value: data.value.total_patients ?? 0,
      icon: UserRound,
      color: 'amber',
      sub: 'Seluruh RS',
    },
  ];
});


const colorMap = {
  teal:   { bg: 'bg-teal-500',   text: 'text-teal-600',   light: 'bg-teal-50',   border: 'border-teal-200' },
  green:  { bg: 'bg-emerald-500', text: 'text-emerald-600', light: 'bg-emerald-50', border: 'border-emerald-200' },
  rose:   { bg: 'bg-rose-500',   text: 'text-rose-600',   light: 'bg-rose-50',   border: 'border-rose-200' },
  blue:   { bg: 'bg-blue-500',   text: 'text-blue-600',   light: 'bg-blue-50',   border: 'border-blue-200' },
  violet: { bg: 'bg-violet-500', text: 'text-violet-600', light: 'bg-violet-50', border: 'border-violet-200' },
  amber:  { bg: 'bg-amber-500',  text: 'text-amber-600',  light: 'bg-amber-50',  border: 'border-amber-200' },
};

// ─── Hospital Chart Options ─────────────────────────────────────────────────
const hospitalChartOptions = computed(() => ({
  chart: {
    type: 'area',
    toolbar: { show: false },
    sparkline: { enabled: false },
    fontFamily: 'Inter, sans-serif',
    background: 'transparent',
    animations: { enabled: true, speed: 800 },
  },
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 2.5 },
  fill: {
    type: 'gradient',
    gradient: {
      shadeIntensity: 1,
      opacityFrom: 0.35,
      opacityTo: 0.0,
      stops: [0, 100],
    },
  },
  colors: ['#0d9488'],
  xaxis: {
    categories: data.value?.chart_months ?? [],
    labels: { style: { fontSize: '11px', fontWeight: 700, colors: '#94a3b8' } },
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  yaxis: {
    labels: {
      style: { fontSize: '11px', colors: '#94a3b8' },
      formatter: (v) => Math.round(v),
    },
    min: 0,
  },
  grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
  tooltip: {
    theme: 'light',
    style: { fontSize: '12px' },
  },
}));

const hospitalSeries = computed(() => [{
  name: 'Rumah Sakit',
  data: data.value?.chart_hospitals_monthly ?? [],
}]);

// ─── Patient Chart Options ──────────────────────────────────────────────────
const patientChartOptions = computed(() => ({
  chart: {
    type: 'bar',
    toolbar: { show: false },
    fontFamily: 'Inter, sans-serif',
    background: 'transparent',
    animations: { enabled: true, speed: 800 },
  },
  dataLabels: { enabled: false },
  plotOptions: {
    bar: { borderRadius: 0, columnWidth: '55%' },
  },
  colors: ['#6366f1'],
  xaxis: {
    categories: data.value?.chart_months ?? [],
    labels: { style: { fontSize: '11px', fontWeight: 700, colors: '#94a3b8' } },
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  yaxis: {
    labels: {
      style: { fontSize: '11px', colors: '#94a3b8' },
      formatter: (v) => Math.round(v),
    },
    min: 0,
  },
  grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
  tooltip: {
    theme: 'light',
    style: { fontSize: '12px' },
  },
}));

const patientSeries = computed(() => [{
  name: 'Pasien Baru',
  data: data.value?.chart_patients_monthly ?? [],
}]);

// ─── Status badge ──────────────────────────────────────────────────────────
const statusClass = (status) => {
  if (status === 'active')    return 'bg-emerald-100 text-emerald-700';
  if (status === 'suspended') return 'bg-rose-100 text-rose-700';
  return 'bg-slate-100 text-slate-600';
};
const statusLabel = (status) => {
  if (status === 'active')    return 'Aktif';
  if (status === 'suspended') return 'Suspended';
  return 'Nonaktif';
};

// ─── Date helper ───────────────────────────────────────────────────────────
const fmtDate = (d) => new Date(d).toLocaleDateString('id-ID', {
  year: 'numeric', month: 'short', day: 'numeric'
});
</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-8 pb-10">

      <!-- ══ Page Header ══════════════════════════════════════════════════ -->
      <div class="flex items-start justify-between">
        <div>
          <div class="flex items-center gap-3 mb-1">
            <div class="h-8 w-1 bg-teal-600"></div>
            <h1 class="text-2xl font-extrabold uppercase tracking-wider text-slate-900">
              Dashboard Super Admin
            </h1>
          </div>
          <p class="ml-4 text-[13px] text-slate-400 font-medium uppercase tracking-widest">
            Ringkasan statistik seluruh platform Medicore
          </p>
        </div>
        <div class="hidden md:flex items-center gap-2 bg-slate-50 border-2 border-slate-200 px-4 py-2">
          <Clock class="h-4 w-4 text-slate-400" stroke-width="2.5" />
          <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">
            {{ new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}
          </span>
        </div>
      </div>

      <!-- ══ Loading State ════════════════════════════════════════════════ -->
      <template v-if="isLoading">
        <div class="grid gap-4 md:grid-cols-3 lg:grid-cols-6">
          <div v-for="i in 6" :key="i"
            class="h-28 bg-slate-100 animate-pulse">
          </div>
        </div>
        <div class="grid gap-6 lg:grid-cols-2">
          <div class="h-64 bg-slate-100 animate-pulse"></div>
          <div class="h-64 bg-slate-100 animate-pulse"></div>
        </div>
      </template>

      <!-- ══ Loaded Content ════════════════════════════════════════════════ -->
      <template v-else-if="data">

        <!-- ── Stat Cards ────────────────────────────────────────────────── -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
          <div
            v-for="card in statCards"
            :key="card.label"
            class="group relative overflow-hidden border-2 border-slate-200 bg-white p-5 transition-all hover:border-teal-400 hover:shadow-lg hover:-translate-y-0.5"
          >
            <!-- top accent bar -->
            <div :class="['absolute top-0 left-0 right-0 h-1', colorMap[card.color].bg]"></div>

            <div class="flex items-start justify-between mt-1">
              <div>
                <p class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400 mb-2">
                  {{ card.label }}
                </p>
                <p class="text-3xl font-extrabold text-slate-800 leading-none">
                  {{ card.value.toLocaleString() }}
                </p>
                <p :class="['text-[11px] font-bold mt-2 uppercase tracking-wider', colorMap[card.color].text]">
                  {{ card.sub }}
                </p>
              </div>
              <div :class="['p-2.5 rounded-none', colorMap[card.color].light]">
                <component :is="card.icon" :class="['h-6 w-6', colorMap[card.color].text]" stroke-width="2.5" />
              </div>
            </div>
          </div>
        </div>

        <!-- ── Charts Row ─────────────────────────────────────────────────── -->
        <div class="grid gap-6 lg:grid-cols-2">

          <!-- Hospital Registrations Chart -->
          <div class="border-2 border-slate-200 bg-white">
            <div class="flex items-center justify-between border-b-2 border-slate-100 px-6 py-4">
              <div>
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Grafik Penggunaan</p>
                <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-800">Pendaftaran Rumah Sakit</h3>
              </div>
              <div class="flex items-center gap-2 bg-teal-50 px-3 py-1.5">
                <span class="h-2 w-2 bg-teal-500 rounded-full"></span>
                <span class="text-[10px] font-bold uppercase text-teal-600 tracking-wider">6 Bulan Terakhir</span>
              </div>
            </div>
            <div class="p-4">
              <VueApexCharts
                type="area"
                height="220"
                :options="hospitalChartOptions"
                :series="hospitalSeries"
              />
            </div>
          </div>

          <!-- Patient Growth Chart -->
          <div class="border-2 border-slate-200 bg-white">
            <div class="flex items-center justify-between border-b-2 border-slate-100 px-6 py-4">
              <div>
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Grafik Penggunaan</p>
                <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-800">Pertumbuhan Pasien</h3>
              </div>
              <div class="flex items-center gap-2 bg-violet-50 px-3 py-1.5">
                <span class="h-2 w-2 bg-violet-500 rounded-full"></span>
                <span class="text-[10px] font-bold uppercase text-violet-600 tracking-wider">6 Bulan Terakhir</span>
              </div>
            </div>
            <div class="p-4">
              <VueApexCharts
                type="bar"
                height="220"
                :options="patientChartOptions"
                :series="patientSeries"
              />
            </div>
          </div>

        </div>

        <!-- ── Bottom Row ─────────────────────────────────────────────────── -->
        <div class="grid gap-6 lg:grid-cols-3">

          <!-- Expiring Contracts -->
          <div class="border-2 border-slate-200 bg-white lg:col-span-1">
            <div class="flex items-center gap-3 border-b-2 border-slate-100 px-5 py-4 bg-amber-50">
              <AlertTriangle class="h-4 w-4 text-amber-600" stroke-width="2.5" />
              <div>
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-amber-500">Notifikasi</p>
                <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-800">Kontrak Akan Berakhir</h3>
              </div>
            </div>
            <div class="p-4">
              <template v-if="data.expiring_contracts?.length">
                <div v-for="c in data.expiring_contracts" :key="c.id"
                  class="flex items-start justify-between py-3 border-b border-slate-100 last:border-0">
                  <div class="flex-1 min-w-0">
                    <p class="text-[12px] font-extrabold text-slate-800 truncate uppercase">{{ c.hospital }}</p>
                    <p class="text-[10px] text-slate-400 font-bold mt-0.5 uppercase tracking-wider">{{ c.service_type }}</p>
                    <p class="text-[10px] font-bold text-slate-500 mt-1">Berakhir: {{ c.end_date }}</p>
                  </div>
                  <span
                    :class="['shrink-0 ml-3 px-2 py-1 text-[10px] font-extrabold uppercase tracking-wider', c.days_left <= 7 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700']">
                    {{ c.days_left }}H
                  </span>
                </div>
              </template>
              <div v-else class="py-10 text-center">
                <CheckCircle2 class="h-10 w-10 text-emerald-300 mx-auto mb-3" stroke-width="1.5" />
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tidak ada kontrak yang akan berakhir</p>
              </div>
            </div>
          </div>

          <!-- Recent Hospitals -->
          <div class="border-2 border-slate-200 bg-white lg:col-span-2">
            <div class="flex items-center justify-between border-b-2 border-slate-100 px-5 py-4">
              <div>
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Terbaru</p>
                <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-800">Rumah Sakit Bergabung</h3>
              </div>
              <Building2 class="h-4 w-4 text-slate-400" stroke-width="2.5" />
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-sm text-left">
                <thead>
                  <tr class="border-b border-slate-100 bg-slate-50">
                    <th class="px-5 py-3 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Nama RS</th>
                    <th class="px-5 py-3 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Domain</th>
                    <th class="px-5 py-3 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Status</th>
                    <th class="px-5 py-3 text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Tgl Daftar</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="rs in data.recent_hospitals" :key="rs.id"
                    class="border-b border-slate-100 last:border-0 hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-3.5 text-[12px] font-extrabold text-slate-800 uppercase tracking-wide">{{ rs.name }}</td>
                    <td class="px-5 py-3.5 text-[11px] text-slate-500 font-bold">{{ rs.domain ?? '—' }}</td>
                    <td class="px-5 py-3.5">
                      <span :class="['px-2 py-1 text-[10px] font-extrabold uppercase tracking-wider', statusClass(rs.status)]">
                        {{ statusLabel(rs.status) }}
                      </span>
                    </td>
                    <td class="px-5 py-3.5 text-[11px] text-slate-400 font-bold">{{ fmtDate(rs.created_at) }}</td>
                  </tr>
                  <tr v-if="!data.recent_hospitals?.length">
                    <td colspan="4" class="px-5 py-10 text-center text-[11px] text-slate-400 font-bold uppercase tracking-wider italic">
                      Belum ada rumah sakit terdaftar.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>

        <!-- ── Activity Log ───────────────────────────────────────────────── -->
        <div v-if="data.recent_activities?.length" class="border-2 border-slate-200 bg-white">
          <div class="flex items-center gap-3 border-b-2 border-slate-100 px-5 py-4">
            <Activity class="h-4 w-4 text-slate-500" stroke-width="2.5" />
            <div>
              <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Monitoring</p>
              <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-800">Aktivitas Sistem Terbaru</h3>
            </div>
          </div>
          <div class="p-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="act in data.recent_activities" :key="act.id"
              class="flex items-start gap-3 bg-slate-50 border border-slate-100 p-3">
              <div class="h-8 w-8 shrink-0 bg-teal-600 flex items-center justify-center">
                <span class="text-[10px] font-extrabold text-white uppercase">
                  {{ act.user.substring(0,2) }}
                </span>
              </div>
              <div class="min-w-0">
                <p class="text-[11px] font-extrabold text-slate-800 uppercase tracking-wide truncate">{{ act.user }}</p>
                <p class="text-[10px] text-slate-500 font-bold truncate">{{ act.description || act.action }}</p>
                <p class="text-[9px] text-slate-400 mt-1 font-bold uppercase tracking-wider">{{ act.created_at }}</p>
              </div>
            </div>
          </div>
        </div>

      </template>

      <!-- ══ Error State ═══════════════════════════════════════════════════ -->
      <template v-else>
        <div class="flex flex-col items-center justify-center border-2 border-dashed border-slate-200 py-24 bg-slate-50">
          <XCircle class="h-12 w-12 text-rose-300 mb-4" stroke-width="1.5" />
          <p class="text-sm font-extrabold text-slate-500 uppercase tracking-wider">Gagal memuat data dashboard</p>
          <button @click="fetchDashboard" class="mt-4 px-6 py-2 bg-teal-600 text-white text-xs font-extrabold uppercase tracking-wider hover:bg-teal-700 transition-colors">
            Coba Lagi
          </button>
        </div>
      </template>

    </div>
  </DashboardLayout>
</template>
