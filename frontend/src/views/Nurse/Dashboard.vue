<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from '@/components/layout/Breadcrumb.vue';
import { Users, Calendar, Clock, Activity, Loader2, ClipboardList, CheckCircle } from 'lucide-vue-next';
import api from '@/services/api';

const isLoading = ref(true);
const dashboardData = ref({
    metrics: {
        total_appointments_today: 0,
        waiting_patients: 0,
        completed_today: 0,
        active_tasks: 0
    },
    appointments_today: [],
    tasks: [],
    chart_data: null
});

onMounted(async () => {
    try {
        const response = await api.get('/nurse/dashboard');
        dashboardData.value = response.data;
    } catch (error) {
        console.error("Gagal memuat dashboard:", error);
    } finally {
        isLoading.value = false;
    }
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <Breadcrumb :items="[{ label: 'Dashboard Perawat' }]" />

      <div class="flex items-center justify-between pb-4 border-b border-slate-200">
        <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">
          Ringkasan Stasiun Perawat
        </h1>
        <div class="flex items-center gap-2 text-sm font-semibold text-slate-500">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Live Server
        </div>
      </div>

      <div v-if="isLoading" class="flex justify-center py-20">
        <Loader2 class="h-8 w-8 animate-spin text-slate-400" />
      </div>

      <div v-else class="space-y-6">
          <!-- Metrics Grid -->
          <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <div class="bg-white p-6 border-l-4 border-indigo-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Total Jadwal Hari Ini</p>
                        <h3 class="text-3xl font-black text-slate-800">{{ dashboardData.metrics.total_appointments_today }}</h3>
                    </div>
                    <div class="bg-indigo-50 p-2"><Calendar class="w-5 h-5 text-indigo-600" /></div>
                </div>
            </div>
            <div class="bg-white p-6 border-l-4 border-amber-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Pasien Menunggu</p>
                        <h3 class="text-3xl font-black text-slate-800">{{ dashboardData.metrics.waiting_patients }}</h3>
                    </div>
                    <div class="bg-amber-50 p-2"><Clock class="w-5 h-5 text-amber-600" /></div>
                </div>
            </div>
            <div class="bg-white p-6 border-l-4 border-emerald-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Pemeriksaan Selesai</p>
                        <h3 class="text-3xl font-black text-slate-800">{{ dashboardData.metrics.completed_today }}</h3>
                    </div>
                    <div class="bg-emerald-50 p-2"><CheckCircle class="w-5 h-5 text-emerald-600" /></div>
                </div>
            </div>
            <div class="bg-white p-6 border-l-4 border-rose-500 shadow-sm">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Tugas Aktif (Lab/Rad)</p>
                        <h3 class="text-3xl font-black text-slate-800">{{ dashboardData.metrics.active_tasks }}</h3>
                    </div>
                    <div class="bg-rose-50 p-2"><ClipboardList class="w-5 h-5 text-rose-600" /></div>
                </div>
            </div>
          </div>

          <div class="grid gap-6 lg:grid-cols-2">
            <!-- Appointments Today -->
            <div class="bg-white border border-slate-200 shadow-sm">
                <div class="p-6 border-b border-slate-200">
                    <h3 class="text-lg font-black text-slate-800 uppercase tracking-wide">Jadwal Pemeriksaan Hari Ini</h3>
                </div>
                <div class="p-0">
                    <div v-if="dashboardData.appointments_today.length === 0" class="p-8 text-center text-slate-500 font-medium">
                        Belum ada jadwal hari ini.
                    </div>
                    <div class="overflow-x-auto" v-else>
                        <table class="w-full text-sm text-left">
                            <thead class="text-[10px] text-slate-500 uppercase tracking-widest bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th class="px-6 py-4">No. Antrian</th>
                                    <th class="px-6 py-4">Nama Pasien</th>
                                    <th class="px-6 py-4">Dokter</th>
                                    <th class="px-6 py-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="app in dashboardData.appointments_today" :key="app.id" class="border-b border-slate-100 hover:bg-slate-50/50">
                                    <td class="px-6 py-4 font-bold text-indigo-700 bg-indigo-50/30 w-32 border-r">{{ app.queue_number }}</td>
                                    <td class="px-6 py-4 font-bold text-slate-800">{{ app.patient?.name || '-' }}</td>
                                    <td class="px-6 py-4 text-slate-500">{{ app.doctor?.name || '-' }}</td>
                                    <td class="px-6 py-4">
                                        <span :class="[
                                            'px-2.5 py-1 text-[10px] font-black uppercase tracking-widest rounded-none',
                                            app.status === 'completed' ? 'bg-emerald-100 text-emerald-700' :
                                            app.status === 'cancelled' ? 'bg-rose-100 text-rose-700' :
                                            app.status === 'in_progress' ? 'bg-blue-100 text-blue-700' :
                                            'bg-amber-100 text-amber-700'
                                        ]">
                                            {{ app.status === 'pending' ? 'Menunggu' : app.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Active Tasks (Medical Orders) -->
            <div class="bg-white border border-slate-200 shadow-sm">
                <div class="p-6 border-b border-slate-200">
                    <h3 class="text-lg font-black text-slate-800 uppercase tracking-wide">Notifikasi Tugas & Tindakan</h3>
                </div>
                <div class="p-0">
                    <div v-if="dashboardData.tasks.length === 0" class="p-8 text-center text-slate-500 font-medium">
                        Tidak ada tugas tertunda saat ini.
                    </div>
                    <div class="overflow-x-auto" v-else>
                        <table class="w-full text-sm text-left">
                            <thead class="text-[10px] text-slate-500 uppercase tracking-widest bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th class="px-6 py-4">Tipe</th>
                                    <th class="px-6 py-4">Nama Pasien</th>
                                    <th class="px-6 py-4">Dokter Pengirim</th>
                                    <th class="px-6 py-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="task in dashboardData.tasks" :key="task.id" class="border-b border-slate-100 hover:bg-slate-50/50">
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-slate-100 text-slate-700">
                                            {{ task.type }}
                                        </span>
                                        <span v-if="task.priority === 'cito'" class="ml-2 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest bg-rose-100 text-rose-700">
                                            CITO
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-800">{{ task.patient?.name || '-' }}</td>
                                    <td class="px-6 py-4 text-slate-500">{{ task.doctor?.name || '-' }}</td>
                                    <td class="px-6 py-4">
                                        <span :class="[
                                            'px-2.5 py-1 text-[10px] font-black uppercase tracking-widest rounded-none',
                                            task.status === 'completed' ? 'bg-emerald-100 text-emerald-700' :
                                            task.status === 'in_progress' ? 'bg-blue-100 text-blue-700' :
                                            'bg-amber-100 text-amber-700'
                                        ]">
                                            {{ task.status === 'pending' ? 'Menunggu' : task.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
          </div>
      </div>
    </div>
  </DashboardLayout>
</template>
