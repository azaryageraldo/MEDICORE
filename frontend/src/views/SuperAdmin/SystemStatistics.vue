<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from "@/components/ui/card";
import { Users, UserRound, Calendar, Building2, Activity, TrendingUp, ArrowUpRight, Loader2 } from "lucide-vue-next";
import api from '@/services/api';

const stats = ref({
    summary: {
        total_patients: 0,
        total_doctors: 0,
        total_appointments: 0,
        total_hospitals: 0
    },
    growth: {
        patients: [],
        appointments: []
    }
});
const isLoading = ref(true);

const fetchStatistics = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/usage/statistics');
        stats.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat statistik:", error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchStatistics);

const formatNumber = (num) => {
    return new Intl.NumberFormat('id-ID').format(num);
};

</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6 w-full p-2">
      
      <!-- Header Section -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-sm border border-slate-200 shadow-sm">
        <div>
          <div class="flex items-center gap-2 text-xs text-slate-500 mb-2 font-bold uppercase tracking-widest">
             <span class="text-teal-600">Super Admin</span>
             <span>/</span>
             <span class="text-slate-800">Monitoring Penggunaan</span>
             <span>/</span>
             <span class="text-slate-800">Statistik</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <Activity class="h-7 w-7 text-teal-600" />
            STATISTIK PENGGUNAAN SISTEM
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Ikhtisar pertumbuhan data dan penggunaan platform Medicore secara keseluruhan.
          </p>
        </div>
      </div>

      <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
          <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
          <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Menganalisis Data...</p>
      </div>

      <div v-else class="space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-teal-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Total Pasien Terdaftar</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ formatNumber(stats.summary.total_patients) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-teal-600">
                <Users class="h-8 w-8 opacity-20" />
                <span class="text-xs font-bold flex items-center gap-1 bg-teal-50 px-2 py-1 rounded-sm">
                  <TrendingUp class="h-3 w-3" /> DATA REALTIME
                </span>
              </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-blue-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Total Tenaga Medis (Dokter)</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ formatNumber(stats.summary.total_doctors) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-blue-600">
                <UserRound class="h-8 w-8 opacity-20" />
                <span class="text-xs font-bold flex items-center gap-1 bg-blue-50 px-2 py-1 rounded-sm">
                  <TrendingUp class="h-3 w-3" /> DATA REALTIME
                </span>
              </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-indigo-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Total Janji Temu</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ formatNumber(stats.summary.total_appointments) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-indigo-600">
                <Calendar class="h-8 w-8 opacity-20" />
                <span class="text-xs font-bold flex items-center gap-1 bg-indigo-50 px-2 py-1 rounded-sm">
                  <TrendingUp class="h-3 w-3" /> DATA REALTIME
                </span>
              </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-amber-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Rumah Sakit Terintegrasi</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ formatNumber(stats.summary.total_hospitals) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-amber-600">
                <Building2 class="h-8 w-8 opacity-20" />
                <span class="text-xs font-bold flex items-center gap-1 bg-amber-50 px-2 py-1 rounded-sm">
                  <TrendingUp class="h-3 w-3" /> DATA REALTIME
                </span>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Growth Tables / Trends -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <Card class="rounded-sm border-slate-200 shadow-sm">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <div class="flex items-center justify-between">
                <div>
                  <CardTitle class="text-sm font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                    <TrendingUp class="h-4 w-4 text-teal-600" /> Tren Pertumbuhan Pasien
                  </CardTitle>
                  <CardDescription class="text-xs font-medium">Data pendaftaran pasien baru 6 bulan terakhir.</CardDescription>
                </div>
              </div>
            </CardHeader>
            <CardContent class="p-0">
               <div class="overflow-x-auto">
                 <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 tracking-widest border-b border-slate-100">
                      <tr>
                        <th class="px-6 py-3">Bulan / Periode</th>
                        <th class="px-6 py-3 text-right">Jumlah Pasien Baru</th>
                        <th class="px-6 py-3">Status</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="item in stats.growth.patients" :key="item.month" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-slate-700">{{ item.month }}</td>
                        <td class="px-6 py-4 text-right font-black text-teal-600 text-lg">{{ formatNumber(item.count) }}</td>
                        <td class="px-6 py-4">
                           <span class="flex items-center gap-1 text-[10px] font-bold text-teal-600 bg-teal-50 px-2 py-0.5 rounded-full w-fit">
                             <ArrowUpRight class="w-3 h-3" /> TEREKAM
                           </span>
                        </td>
                      </tr>
                      <tr v-if="stats.growth.patients.length === 0">
                        <td colspan="3" class="px-6 py-10 text-center text-slate-400 font-medium italic">Belum ada data pertumbuhan dalam periode ini.</td>
                      </tr>
                    </tbody>
                 </table>
               </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <div class="flex items-center justify-between">
                <div>
                  <CardTitle class="text-sm font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                    <TrendingUp class="h-4 w-4 text-indigo-600" /> Tren Aktivitas Janji Temu
                  </CardTitle>
                  <CardDescription class="text-xs font-medium">Volume kunjungan pasien 6 bulan terakhir.</CardDescription>
                </div>
              </div>
            </CardHeader>
            <CardContent class="p-0">
               <div class="overflow-x-auto">
                 <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 tracking-widest border-b border-slate-100">
                      <tr>
                        <th class="px-6 py-3">Bulan / Periode</th>
                        <th class="px-6 py-3 text-right">Jumlah Appointment</th>
                        <th class="px-6 py-3">Status</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="item in stats.growth.appointments" :key="item.month" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-slate-700">{{ item.month }}</td>
                        <td class="px-6 py-4 text-right font-black text-indigo-600 text-lg">{{ formatNumber(item.count) }}</td>
                        <td class="px-6 py-4">
                           <span class="flex items-center gap-1 text-[10px] font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full w-fit">
                             <ArrowUpRight class="w-3 h-3" /> TEREKAM
                           </span>
                        </td>
                      </tr>
                      <tr v-if="stats.growth.appointments.length === 0">
                        <td colspan="3" class="px-6 py-10 text-center text-slate-400 font-medium italic">Belum ada data aktivitas dalam periode ini.</td>
                      </tr>
                    </tbody>
                 </table>
               </div>
            </CardContent>
          </Card>
        </div>
      </div>

    </div>
  </DashboardLayout>
</template>
