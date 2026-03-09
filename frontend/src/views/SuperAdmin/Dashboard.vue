<script setup>
import { ref, onMounted } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import { Card, CardHeader, CardTitle, CardContent } from "@/components/ui/card";
import { Hospital, Users, Activity } from "lucide-vue-next";
import api from '@/services/api';

const isLoading = ref(true);
const dashboardData = ref(null);
const statsData = ref([]);

const fetchDashboardData = async () => {
    try {
        const response = await api.get('/superadmin/dashboard');
        const data = response.data.data;
        
        statsData.value = [
            {
                title: "Total Rumah Sakit",
                value: data.total_hospitals.toLocaleString(),
                icon: Hospital,
                trend: "Sistem Aktif",
                trendUp: true,
            },
            {
                title: "Total Pengguna",
                value: data.total_users.toLocaleString(),
                icon: Users,
                trend: "Semua Role Aktif",
                trendUp: true,
            },
            {
                title: "Total Transaksi / Aktivitas",
                value: data.total_transactions.toLocaleString(),
                icon: Activity,
                trend: "Aktivitas Lancar",
                trendUp: true,
            }
        ];
        dashboardData.value = data;
    } catch (error) {
        console.error("Gagal mengambil data dashboard", error);
    } finally {
        isLoading.value = false;
    }
}

onMounted(() => {
    fetchDashboardData();
});
</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6">
      <!-- Page Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold tracking-tight text-slate-900">
            Dashboard Super Admin
          </h1>
          <p class="text-slate-500 mt-1">
            Ringkasan statistik sistem platform Medicore untuk pimpinan.
          </p>
        </div>
      </div>

      <!-- Stats Row -->
      <template v-if="isLoading">
          <div class="h-32 flex items-center justify-center border-2 border-dashed border-slate-200 rounded-md bg-slate-50">
              <span class="text-slate-400 font-medium animate-pulse">Memuat metrik sistem...</span>
          </div>
      </template>
      <template v-else>
          <div class="grid gap-4 md:grid-cols-3">
            <Card v-for="stat in statsData" :key="stat.title" class="border-slate-200">
              <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                <CardTitle class="text-sm font-medium text-slate-500">
                  {{ stat.title }}
                </CardTitle>
                <component :is="stat.icon" class="h-4 w-4 text-teal-600" />
              </CardHeader>
              <CardContent>
                <div class="text-2xl font-bold text-slate-800">{{ stat.value }}</div>
                <p :class="['text-xs mt-1 font-medium', stat.trendUp ? 'text-teal-600' : 'text-red-500']">
                  {{ stat.trend }}
                </p>
              </CardContent>
            </Card>
          </div>
          
          <!-- Recent Added Hospitals Table -->
          <div class="mt-4 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
              <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                  <h2 class="font-semibold text-slate-800">Rumah Sakit Bergabung Terbaru</h2>
              </div>
              <div class="p-0 overflow-x-auto">
                  <table class="w-full text-sm text-left">
                      <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-200">
                          <tr>
                              <th class="px-6 py-4 font-semibold">Nama Rumah Sakit</th>
                              <th class="px-6 py-4 font-semibold">Alamat Web / Domain</th>
                              <th class="px-6 py-4 font-semibold">Tanggal Register</th>
                          </tr>
                      </thead>
                      <tbody>
                          <tr v-for="rs in dashboardData.recent_hospitals" :key="rs.id" class="border-b last:border-0 border-slate-100 hover:bg-slate-50/50 transition-colors">
                              <td class="px-6 py-4 font-medium text-slate-700 font-semibold">{{ rs.name }}</td>
                              <td class="px-6 py-4 text-slate-600">{{ rs.domain ?? '-' }}</td>
                              <td class="px-6 py-4 text-slate-500 text-xs">
                                  {{ new Date(rs.created_at).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' }) }}
                              </td>
                          </tr>
                          <tr v-if="!dashboardData.recent_hospitals?.length">
                              <td colspan="3" class="px-6 py-8 text-center text-slate-500 italic">Belum ada rumah sakit terdaftar pada platform ini.</td>
                          </tr>
                      </tbody>
                  </table>
              </div>
          </div>
      </template>
      
    </div>
  </DashboardLayout>
</template>
