<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from "@/components/ui/card";
import { Building2, TrendingUp, CheckCircle2, Loader2, BarChart3, PieChart } from "lucide-vue-next";
import api from '@/services/api';

const report = ref({
    summary: { active: 0, total: 0 },
    trend: [],
    status_distribution: []
});
const isLoading = ref(true);

const fetchReport = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/reports/hospitals');
        report.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat laporan rumah sakit:", error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchReport);

const statusLabels = {
    active: 'AKTIF',
    inactive: 'NON-AKTIF',
    suspended: 'DITANGGUHKAN',
};

const statusClasses = {
    active: 'text-teal-600 bg-teal-50',
    inactive: 'text-slate-600 bg-slate-50',
    suspended: 'text-rose-600 bg-rose-50',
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
             <span class="text-slate-800">Rumah Sakit</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <Building2 class="h-7 w-7 text-teal-600" />
            LAPORAN RUMAH SAKIT
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Analisis pertumbuhan dan status operasional seluruh rumah sakit yang terintegrasi.
          </p>
        </div>
      </div>

      <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
          <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
          <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Menyusun Laporan...</p>
      </div>

      <div v-else class="space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-teal-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Rumah Sakit Aktif</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ report.summary.active }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-teal-600">
                <CheckCircle2 class="h-8 w-8 opacity-20" />
                <span class="text-xs font-bold bg-teal-50 px-2 py-1 rounded-sm uppercase tracking-tighter">Status Operasional</span>
              </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-slate-800">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Total Registrasi</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ report.summary.total }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-slate-800">
                <Building2 class="h-8 w-8 opacity-20" />
                <span class="text-xs font-bold bg-slate-50 px-2 py-1 rounded-sm uppercase tracking-tighter">Kumulatif Sistem</span>
              </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-blue-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Pertumbuhan 12 Bulan</CardDescription>
              <CardTitle class="text-3xl font-black text-slate-900">{{ report.trend.length > 0 ? report.trend[report.trend.length - 1].count : 0 }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-blue-600">
                <TrendingUp class="h-8 w-8 opacity-20" />
                <span class="text-xs font-bold bg-blue-50 px-2 py-1 rounded-sm uppercase tracking-tighter">Registrasi Terbaru</span>
              </div>
            </CardContent>
          </Card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Trend Table -->
          <Card class="rounded-sm border-slate-200 shadow-sm">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <CardTitle class="text-sm font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <BarChart3 class="h-4 w-4 text-teal-600" /> Tren Registrasi Rumah Sakit Baru
              </CardTitle>
            </CardHeader>
            <CardContent class="p-0">
               <div class="overflow-x-auto">
                 <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 tracking-widest border-b border-slate-100">
                      <tr>
                        <th class="px-6 py-3">Bulan</th>
                        <th class="px-6 py-3 text-right">Jumlah RS Baru</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="item in report.trend" :key="item.month" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-slate-700">{{ item.month }}</td>
                        <td class="px-6 py-4 text-right font-black text-slate-900">{{ item.count }}</td>
                      </tr>
                      <tr v-if="report.trend.length === 0">
                        <td colspan="2" class="px-6 py-10 text-center text-slate-400 font-medium italic">Data tren belum tersedia.</td>
                      </tr>
                    </tbody>
                 </table>
               </div>
            </CardContent>
          </Card>

          <!-- Status Distribution -->
          <Card class="rounded-sm border-slate-200 shadow-sm">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <CardTitle class="text-sm font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <PieChart class="h-4 w-4 text-blue-600" /> Distribusi Status Rumah Sakit
              </CardTitle>
            </CardHeader>
            <CardContent class="p-6">
               <div class="space-y-4">
                  <div v-for="item in report.status_distribution" :key="item.status" class="flex items-center justify-between p-4 border border-slate-100 rounded-sm">
                    <div class="flex items-center gap-3">
                      <div :class="`w-3 h-3 rounded-full ${statusClasses[item.status]?.split(' ')[0].replace('text', 'bg')}`"></div>
                      <span class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ statusLabels[item.status] || item.status }}</span>
                    </div>
                    <div class="flex items-center gap-4">
                      <span class="text-lg font-black text-slate-800">{{ item.count }}</span>
                      <span class="text-[10px] font-bold text-slate-400">RS</span>
                    </div>
                  </div>
                  <div v-if="report.status_distribution.length === 0" class="text-center py-10 text-slate-400 italic">Belum ada data distribusi.</div>
               </div>
            </CardContent>
          </Card>
        </div>
      </div>

    </div>
  </DashboardLayout>
</template>
