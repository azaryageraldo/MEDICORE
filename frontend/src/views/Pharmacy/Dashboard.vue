<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import { Pill, Users, AlertCircle, FileText, CheckCircle2 } from "lucide-vue-next";

// We will fetch actual stats later, placeholder for now
const stats = ref({
    pending_prescriptions: 0,
    dispensed_today: 0,
    total_medicines: 0,
    low_stock_medicines: 0
});

const loading = ref(false);

onMounted(() => {
    // Call API here to fetch stats
});

</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Dashboard Farmasi' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Dashboard Farmasi</h1>
          <p class="text-slate-500 font-medium mt-1">Pantau antrian E-Prescription dan inventaris obat Anda.</p>
        </div>
      </div>

      <!-- Stats Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-6">
        <div class="bg-white p-6 border-l-4 border-amber-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Menunggu Diproses</p>
                <h3 class="text-3xl font-black text-slate-800">{{ stats.pending_prescriptions }}</h3>
            </div>
            <div class="h-12 w-12 bg-amber-50 rounded-none flex items-center justify-center border border-amber-100">
                <AlertCircle class="h-6 w-6 text-amber-600" />
            </div>
        </div>
        
        <div class="bg-white p-6 border-l-4 border-emerald-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Selesai Ditebus Hari Ini</p>
                <h3 class="text-3xl font-black text-slate-800">{{ stats.dispensed_today }}</h3>
            </div>
            <div class="h-12 w-12 bg-emerald-50 rounded-none flex items-center justify-center border border-emerald-100">
                <CheckCircle2 class="h-6 w-6 text-emerald-600" />
            </div>
        </div>

        <div class="bg-white p-6 border-l-4 border-indigo-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Item Obat</p>
                <h3 class="text-3xl font-black text-slate-800">{{ stats.total_medicines }}</h3>
            </div>
            <div class="h-12 w-12 bg-indigo-50 rounded-none flex items-center justify-center border border-indigo-100">
                <Pill class="h-6 w-6 text-indigo-600" />
            </div>
        </div>

        <div class="bg-white p-6 border-l-4 border-rose-500 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Stok Obat Menipis</p>
                <h3 class="text-3xl font-black text-slate-800">{{ stats.low_stock_medicines }}</h3>
            </div>
            <div class="h-12 w-12 bg-rose-50 rounded-none flex items-center justify-center border border-rose-100">
                <FileText class="h-6 w-6 text-rose-600" />
            </div>
        </div>
      </div>
      
      <!-- Placeholder content for Dashboard -->
      <div class="bg-white border border-slate-200 shadow-sm p-8 text-center mt-6">
        <Pill class="h-16 w-16 text-slate-300 mx-auto mb-4" />
        <h2 class="text-xl font-black text-slate-700 uppercase tracking-tight">Selamat Datang di Panel Farmasi</h2>
        <p class="text-slate-500 font-medium mt-2 max-w-md mx-auto">Anda dapat mulai mengelola daftar resep obat yang masuk (E-Prescription) dari dokter melalui menu di sebelah kiri.</p>
      </div>

    </div>
  </DashboardLayout>
</template>
