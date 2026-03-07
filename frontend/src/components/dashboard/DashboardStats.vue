<script setup>
import { Card, CardHeader, CardTitle, CardContent } from "@/components/ui/card";
import { Users, UserPlus, Pill, CalendarCheck } from "lucide-vue-next";

const stats = [
  {
    title: "Total Pasien",
    value: "1,245",
    icon: Users,
    trend: "+12% bulan ini",
    trendUp: true,
  },
  {
    title: "Pasien Rawat Inap",
    value: "48",
    icon: UserPlus,
    trend: "-3% bulan ini",
    trendUp: false,
  },
  {
    title: "Stok Obat Menipis",
    value: "12",
    icon: Pill,
    trend: "Periksa Farmasi",
    trendUp: false,
  },
  {
    title: "Janji Temu Hari Ini",
    value: "84",
    icon: CalendarCheck,
    trend: "+4% vs kemarin",
    trendUp: true,
  },
];
</script>

<template>
  <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
    <Card v-for="stat in stats" :key="stat.title" class="border-slate-200">
      <CardHeader
        class="flex flex-row items-center justify-between space-y-0 pb-2"
      >
        <CardTitle class="text-sm font-medium text-slate-500">
          {{ stat.title }}
        </CardTitle>
        <component :is="stat.icon" class="h-4 w-4 text-teal-600" />
      </CardHeader>
      <CardContent>
        <div class="text-2xl font-bold text-slate-800">{{ stat.value }}</div>
        <p
          :class="[
            'text-xs mt-1 font-medium',
            stat.trendUp ? 'text-teal-600' : 'text-red-500',
          ]"
        >
          {{ stat.trend }}
        </p>
      </CardContent>
    </Card>
  </div>
</template>
