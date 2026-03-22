<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { useRoute } from 'vue-router';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Download, Printer, Filter, ShieldAlert } from "lucide-vue-next";
import api from '@/services/api';

const route = useRoute();
const isLoading = ref(false);
const startDate = ref('');
const endDate = ref('');

const report = ref({
    title: 'Memuat Data...',
    columns: [],
    data: [],
    summary: []
});

const currentType = computed(() => route.query.type || 'activity');

const fetchReport = async () => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/audit?type=${currentType.value}`;
        if (startDate.value) url += `&start_date=${startDate.value}`;
        if (endDate.value) url += `&end_date=${endDate.value}`;
        
        const response = await api.get(url);
        
        if (response.data.columns) {
            report.value = {
                title: response.data.title,
                summary: response.data.summary,
                data: response.data.data,
                columns: response.data.columns.map(col => ({
                    accessorKey: col.key,
                    header: col.label,
                    cell: ({ row }) => {
                        const val = row.original[col.key];
                        // format known boolean values or nulls securely
                        return val !== undefined && val !== null ? String(val) : '-';
                    }
                }))
            };
        }
    } catch (error) {
        console.error("Gagal memuat log audit:", error);
    } finally {
        isLoading.value = false;
    }
};

watch(() => route.query.type, () => {
    startDate.value = '';
    endDate.value = '';
    report.value = { title: 'Memuat Data...', columns: [], data: [], summary: [] };
    fetchReport();
});

onMounted(() => {
    fetchReport();
});

const exportCSV = () => {
    if (!report.value.data.length) return;
    
    // Header
    const headers = report.value.columns.map(c => `"${c.header}"`).join(',');
    
    // Rows
    const rows = report.value.data.map(row => {
        return report.value.columns.map(c => {
            const val = row[c.accessorKey] !== undefined && row[c.accessorKey] !== null ? String(row[c.accessorKey]) : '';
            return `"${val.replace(/"/g, '""')}"`;
        }).join(',');
    });
    
    const csvContent = "data:text/csv;charset=utf-8,\uFEFF" + headers + "\n" + rows.join("\n");
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", `${report.value.title.replace(/\s+/g, '_')}_${new Date().toISOString().split('T')[0]}.csv`);
    document.body.appendChild(link);
    link.click();
    link.remove();
};

const printPDF = () => {
    window.print();
};
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Monitoring & Audit' },
        { label: report.title }
      ]" />

      <!-- Header & Filters -->
      <div class="flex flex-col xl:flex-row xl:items-end justify-between gap-6 border-b border-slate-200 pb-6 print-hidden">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight flex items-center gap-3">
             <ShieldAlert class="h-8 w-8 text-amber-600" /> {{ report.title }}
          </h1>
          <p class="text-slate-500 font-medium mt-2 bg-white px-3 py-1.5 inline-block border border-slate-200">
             Log terekam secara real-time. Gunakan filter tanggal untuk pencarian riwayat lampau.
          </p>
        </div>
        
        <div class="flex flex-wrap items-end gap-3 bg-white p-4 border border-slate-200 shadow-sm">
          <div class="space-y-1">
             <Label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Dari Tanggal</Label>
             <Input v-model="startDate" type="date" class="rounded-none border-slate-300 w-[140px] text-sm focus-visible:ring-amber-500" />
          </div>
          <div class="space-y-1">
             <Label class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Sampai Tanggal</Label>
             <Input v-model="endDate" type="date" class="rounded-none border-slate-300 w-[140px] text-sm focus-visible:ring-amber-500" />
          </div>
          <Button @click="fetchReport" :disabled="isLoading" variant="outline" class="rounded-none border-amber-200 text-amber-700 hover:bg-amber-50 font-bold uppercase tracking-widest text-xs h-10 px-4">
            <Filter class="h-4 w-4 mr-2" /> Filter
          </Button>
          <div class="w-px h-10 bg-slate-200 mx-1 hidden sm:block"></div>
          <Button @click="exportCSV" :disabled="isLoading || !report.data.length" class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-none font-bold uppercase tracking-widest text-[11px] h-10 px-4 transition-colors">
            <Download class="h-4 w-4 mr-2" /> Excel (CSV)
          </Button>
          <Button @click="printPDF" :disabled="isLoading || !report.data.length" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none font-bold uppercase tracking-widest text-[11px] h-10 px-4 transition-colors">
            <Printer class="h-4 w-4 mr-2" /> Cetak Log
          </Button>
        </div>
      </div>

      <!-- Summary Cards -->
      <div v-if="report.summary.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pb-4 print-hidden">
        <div v-for="(sum, idx) in report.summary" :key="idx" class="bg-white p-5 border-l-4 border-amber-500 shadow-sm flex flex-col justify-center">
            <span class="text-[10px] font-black uppercase tracking-widest text-slate-500 mb-1">{{ sum.label }}</span>
            <span class="text-2xl font-black text-slate-800 tracking-tight">{{ sum.value }}</span>
        </div>
      </div>

      <!-- Main Content (Printable Area) -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none print-area">
        <!-- Print Only Header -->
        <div class="hidden print-block p-8 border-b-2 border-slate-800 mb-4 bg-white">
            <div class="flex items-center gap-4 mb-2">
                <ShieldAlert class="h-8 w-8 text-black" />
                <h2 class="text-3xl font-black uppercase tracking-tighter text-black">{{ report.title }}</h2>
            </div>
            <p class="text-sm font-bold text-slate-500 mt-1">Dicetak pada: {{ new Date().toLocaleString('id-ID') }}</p>
            <p class="text-sm font-bold text-slate-500" v-if="startDate || endDate">
                Filter Audit: {{ startDate ? new Date(startDate).toLocaleDateString('id-ID') : 'Awal' }} s/d {{ endDate ? new Date(endDate).toLocaleDateString('id-ID') : 'Sekarang' }}
            </p>
        </div>

        <div class="p-0">
            <DataTable 
            v-if="report.columns.length > 0"
            :data="report.data"
            :columns="report.columns"
            :loading="isLoading"
            />
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>

<style>
@media print {
  body * {
    visibility: hidden !important;
  }
  .print-area, .print-area * {
    visibility: visible !important;
    background-color: white !important;
    color: black !important;
  }
  .print-hidden, nav, aside {
    display: none !important;
  }
  .print-block {
    display: block !important;
  }
  .print-area {
    position: absolute;
    left: 0;
    top: 0;
    width: 100vw;
    margin: 0;
    padding: 20px;
    border: none;
    box-shadow: none;
  }
  /* Force table layouts for print */
  .print-area table {
      width: 100% !important;
      border-collapse: collapse !important;
  }
  .print-area th, .print-area td {
      border: 1px solid #ccc !important;
      padding: 8px !important;
      font-size: 11px !important;
      word-break: break-word !important;
  }
  /* Hide pagination controls from data table */
  .print-area .flex.items-center.justify-between.px-2 {
      display: none !important;
  }
}
.print-block {
    display: none;
}
</style>
