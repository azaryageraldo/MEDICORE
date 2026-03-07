<script setup>
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DashboardStats from "@/components/dashboard/DashboardStats.vue";
import {
  Card,
  CardHeader,
  CardTitle,
  CardContent,
  CardDescription,
} from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Plus } from "lucide-vue-next";
</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6">
      <!-- Page Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold tracking-tight text-slate-900">
            Dashboard
          </h1>
          <p class="text-slate-500 mt-1">
            Ringkasan aktivitas hari ini di HospitaSys.
          </p>
        </div>
        <div class="flex items-center gap-2">
          <Button class="bg-teal-600 hover:bg-teal-700">
            <Plus class="mr-2 h-4 w-4" /> Pasien Baru
          </Button>
        </div>
      </div>

      <!-- Stats Row -->
      <DashboardStats />

      <!-- Content Area -->
      <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-7">
        <!-- Main Chart / Table Area -->
        <Card class="col-span-4 lg:col-span-5 shadow-sm border-slate-200">
          <CardHeader>
            <CardTitle>Pasien Terbaru</CardTitle>
            <CardDescription>
              Menampilkan pasien yang baru saja mendaftar berobat.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <!-- Placeholder for DataTable -->
            <div
              class="h-[300px] flex items-center justify-center border-2 border-dashed border-slate-200 rounded-md bg-slate-50"
            >
              <span class="text-slate-400 font-medium"
                >Data Table Pasien Placeholder</span
              >
            </div>
          </CardContent>
        </Card>

        <!-- Sidebar / Secondary Content Area -->
        <Card class="col-span-3 lg:col-span-2 shadow-sm border-slate-200">
          <CardHeader>
            <CardTitle>Jadwal Dokter</CardTitle>
            <CardDescription>
              Dokter yang sedang bertugas hari ini.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <!-- Placeholder for Schedule List -->
            <div class="space-y-4">
              <div
                v-for="i in 4"
                :key="i"
                class="flex items-center justify-between border-b pb-4 last:border-0 last:pb-0"
              >
                <div class="flex items-center gap-3">
                  <div
                    class="h-10 w-10 rounded-full bg-teal-100 flex items-center justify-center text-teal-700 font-bold"
                  >
                    DR
                  </div>
                  <div>
                    <p class="text-sm font-medium leading-none">
                      Dr. Andi Budi
                    </p>
                    <p class="text-sm text-slate-500">Poli Umum</p>
                  </div>
                </div>
                <div class="text-sm font-medium text-teal-600">
                  08:00 - 16:00
                </div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </DashboardLayout>
</template>
