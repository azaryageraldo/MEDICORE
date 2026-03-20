<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from "@/components/ui/card";
import { DollarSign, TrendingUp, Clock, AlertCircle, Loader2, ListOrdered } from "lucide-vue-next";
import api from '@/services/api';

const report = ref({
    summary: { paid: 0, unpaid: 0, pending_verification: 0 },
    trend: [],
    recent: []
});
const isLoading = ref(true);

const fetchReport = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/reports/revenue');
        report.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat laporan pendapatan:", error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchReport);

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const statusLabels = {
    paid: 'DIBAYAR',
    unpaid: 'MENUNGGU',
    pending_verification: 'VERIFIKASI',
};

const statusClasses = {
    paid: 'text-teal-600 bg-teal-50 border-teal-100',
    unpaid: 'text-rose-600 bg-rose-50 border-rose-100',
    pending_verification: 'text-amber-600 bg-amber-50 border-amber-100',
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
             <span class="text-slate-800">Pendapatan</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <DollarSign class="h-7 w-7 text-teal-600" />
            LAPORAN PENDAPATAN SaaS
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Monitor performa finansial platform dari pembayaran langganan rumah sakit.
          </p>
        </div>
      </div>

      <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
          <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
          <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Mengkalkulasi Pendapatan...</p>
      </div>

      <div v-else class="space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-teal-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Pendapatan Diterima</CardDescription>
              <CardTitle class="text-2xl font-black text-slate-900">{{ formatCurrency(report.summary.paid) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-teal-600">
                <DollarSign class="h-8 w-8 opacity-20" />
                <span class="text-[10px] font-bold bg-teal-50 px-2 py-1 rounded-sm uppercase tracking-tighter">Total Terverifikasi</span>
              </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-rose-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Tagihan Tertunggak</CardDescription>
              <CardTitle class="text-2xl font-black text-slate-900">{{ formatCurrency(report.summary.unpaid) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-rose-600">
                <AlertCircle class="h-8 w-8 opacity-20" />
                <span class="text-[10px] font-bold bg-rose-50 px-2 py-1 rounded-sm uppercase tracking-tighter">Belum Dibayar</span>
              </div>
            </CardContent>
          </Card>

          <Card class="rounded-sm border-slate-200 shadow-sm overflow-hidden border-l-4 border-l-amber-500">
            <CardHeader class="pb-2">
              <CardDescription class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Menunggu Verifikasi</CardDescription>
              <CardTitle class="text-2xl font-black text-slate-900">{{ formatCurrency(report.summary.pending_verification) }}</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex items-center justify-between text-amber-600">
                <Clock class="h-8 w-8 opacity-20" />
                <span class="text-[10px] font-bold bg-amber-50 px-2 py-1 rounded-sm uppercase tracking-tighter">Dalam Antrean</span>
              </div>
            </CardContent>
          </Card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Trend Table -->
          <Card class="rounded-sm border-slate-200 shadow-sm lg:col-span-1">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <CardTitle class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <TrendingUp class="h-4 w-4 text-teal-600" /> Tren Pendapatan
              </CardTitle>
            </CardHeader>
            <CardContent class="p-0">
               <div class="overflow-x-auto">
                 <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 tracking-widest border-b border-slate-100">
                      <tr>
                        <th class="px-6 py-3">Bulan</th>
                        <th class="px-6 py-3 text-right">Total</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="item in report.trend" :key="item.month" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-slate-700">{{ item.month }}</td>
                        <td class="px-6 py-4 text-right font-black text-teal-600">{{ formatCurrency(item.total) }}</td>
                      </tr>
                      <tr v-if="report.trend.length === 0">
                        <td colspan="2" class="px-6 py-10 text-center text-slate-400 font-medium italic">Data tren belum tersedia.</td>
                      </tr>
                    </tbody>
                 </table>
               </div>
            </CardContent>
          </Card>

          <!-- Recent Invoices -->
          <Card class="rounded-sm border-slate-200 shadow-sm lg:col-span-2">
            <CardHeader class="border-b border-slate-100 bg-slate-50/50">
              <CardTitle class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <ListOrdered class="h-4 w-4 text-blue-600" /> Invoice Terbaru
              </CardTitle>
            </CardHeader>
            <CardContent class="p-0">
               <div class="overflow-x-auto">
                 <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 tracking-widest border-b border-slate-100">
                      <tr>
                        <th class="px-6 py-3">Rumah Sakit</th>
                        <th class="px-6 py-3">Nominal</th>
                        <th class="px-6 py-3 text-center">Status</th>
                        <th class="px-6 py-3">Jatuh Tempo</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="item in report.recent" :key="item.id" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-slate-700">{{ item.hospital?.name }}</td>
                        <td class="px-6 py-4 font-black text-slate-900 text-xs">{{ formatCurrency(item.amount) }}</td>
                        <td class="px-6 py-4 text-center">
                            <span :class="`px-2 py-0.5 rounded-full text-[10px] font-bold border ${statusClasses[item.status]}`">
                                {{ statusLabels[item.status] }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-xs font-medium text-slate-500">{{ new Date(item.due_date).toLocaleDateString('id-ID') }}</td>
                      </tr>
                      <tr v-if="report.recent.length === 0">
                        <td colspan="4" class="px-6 py-10 text-center text-slate-400 font-medium italic">Belum ada invoice terbaru.</td>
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
