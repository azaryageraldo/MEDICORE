<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from "@/components/ui/card";
import { Activity, MousePointer2, Box, TrendingUp, Loader2, UserCheck } from "lucide-vue-next";
import api from '@/services/api';

const report = ref({
    summary: { total_logs: 0 },
    by_action: [],
    by_feature: [],
    trend: []
});
const isLoading = ref(true);

const fetchReport = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/reports/activity');
        report.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat laporan aktivitas:", error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchReport);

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
             <span class="text-slate-800">Laporan Platform</span>
             <span>/</span>
             <span class="text-slate-800">Aktivitas Sistem</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <Activity class="h-7 w-7 text-teal-600" />
            LAPORAN AKTIVITAS SISTEM
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Analisis penggunaan fitur dan intensitas interaksi user pada platform.
          </p>
        </div>
      </div>

      <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
          <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
          <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Menganalisis Aktivitas...</p>
      </div>

      <div v-else class="space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-teal-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Total Interaksi</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ formatNumber(report.summary.total_logs) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-teal-600">
                <MousePointer2 class="h-8 w-8 opacity-20" />
                <span class="text-[10px] font-bold bg-teal-50 px-2 py-1 rounded-sm uppercase tracking-tighter">Seluruh Waktu</span>
              </div>
            </CardContent>
          </Card>
          
          <!-- Quick Action Stats -->
          <div v-for="(action, index) in report.by_action.slice(0, 3)" :key="index" class="bg-white border border-slate-200 p-4 rounded-sm shadow-sm flex flex-col justify-between">
             <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest">{{ action.action }}</span>
             <div class="flex items-end justify-between mt-2">
                <span class="text-2xl font-black text-slate-800">{{ formatNumber(action.count) }}</span>
                <span class="text-[10px] font-bold text-slate-400 mb-1">LOGS</span>
             </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- By Action -->
          <Card class="rounded-sm border-slate-200 shadow-sm">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <CardTitle class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <UserCheck class="h-4 w-4 text-blue-600" /> Berdasarkan Jenis Aktivitas
              </CardTitle>
            </CardHeader>
            <CardContent class="p-0">
               <ul class="divide-y divide-slate-100">
                  <li v-for="item in report.by_action" :key="item.action" class="px-6 py-4 flex items-center justify-between hover:bg-slate-50 transition-colors">
                    <span class="text-xs font-bold text-slate-600 uppercase">{{ item.action }}</span>
                    <span class="text-sm font-black text-slate-900">{{ formatNumber(item.count) }}</span>
                  </li>
               </ul>
            </CardContent>
          </Card>

          <!-- By Feature -->
          <Card class="rounded-sm border-slate-200 shadow-sm">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <CardTitle class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <Box class="h-4 w-4 text-teal-600" /> Penggunaan Fitur (Model)
              </CardTitle>
            </CardHeader>
            <CardContent class="p-0">
               <ul class="divide-y divide-slate-100">
                  <li v-for="item in report.by_feature" :key="item.model" class="px-6 py-4 flex items-center justify-between hover:bg-slate-50 transition-colors">
                    <span class="text-xs font-bold text-slate-600">{{ item.model }}</span>
                    <span class="text-sm font-black text-slate-900">{{ formatNumber(item.count) }}</span>
                  </li>
               </ul>
            </CardContent>
          </Card>

          <!-- Activity Trend -->
          <Card class="rounded-sm border-slate-200 shadow-sm">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <CardTitle class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <TrendingUp class="h-4 w-4 text-indigo-600" /> Tren Aktivitas 30 Hari
              </CardTitle>
            </CardHeader>
            <CardContent class="p-0">
               <div class="max-h-[400px] overflow-y-auto custom-scrollbar">
                 <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 tracking-widest border-b border-slate-100 sticky top-0">
                      <tr>
                        <th class="px-6 py-3">Tanggal</th>
                        <th class="px-6 py-3 text-right">Volume</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="item in report.trend" :key="item.date" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-slate-700">{{ item.date }}</td>
                        <td class="px-6 py-4 text-right font-black text-indigo-600">{{ formatNumber(item.count) }}</td>
                      </tr>
                      <tr v-if="report.trend.length === 0">
                        <td colspan="2" class="px-6 py-10 text-center text-slate-400 font-medium italic">Data tren harian belum tersedia.</td>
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
