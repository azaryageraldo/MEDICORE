<script setup>
import { computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import api from "@/services/api";
import {
  LayoutDashboard,
  Users,
  Calendar,
  Activity,
  Pill,
  DollarSign,
  Settings,
  LogOut,
  HeartPulse,
} from "lucide-vue-next";

// Define menu items (ideally moved to a config file eventually based on role)
const menuItems = [
  { name: "Dashboard", icon: LayoutDashboard, path: "/dashboard" },
  { name: "Pasien", icon: Users, path: "/patients" },
  { name: "Janji Temu", icon: Calendar, path: "/appointments" },
  { name: "Rekam Medis", icon: Activity, path: "/medical-records" },
  { name: "Farmasi", icon: Pill, path: "/pharmacy" },
  { name: "Tagihan", icon: DollarSign, path: "/billing" },
];

const router = useRouter();

const handleLogout = async () => {
    try {
        // Revoke token on the server
        await api.post('/auth/logout');
    } catch (error) {
        console.error("Failed to revoke token on server", error);
    } finally {
        // Always clean up locally
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
        router.push('/login');
    }
};
</script>

<template>
  <aside
    class="hidden md:flex flex-col w-64 border-r bg-white h-full shadow-sm"
  >
    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center border-b px-6">
      <img src="/asset/logo.png" alt="Medicore Logo" class="h-32 w-auto" />
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-4">
      <ul class="space-y-1 px-3">
        <li v-for="item in menuItems" :key="item.name">
          <a
            :href="item.path"
            class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition-colors hover:bg-teal-50 hover:text-teal-700 text-slate-600"
          >
            <component :is="item.icon" class="h-5 w-5" />
            {{ item.name }}
          </a>
        </li>
      </ul>
    </nav>

    <!-- Bottom Actions -->
    <div class="border-t p-4">
      <ul class="space-y-1">
        <li>
          <a
            href="/settings"
            class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 text-slate-600"
          >
            <Settings class="h-5 w-5 text-slate-400" />
            Pengaturan
          </a>
        </li>
        <li>
          <button
            @click="handleLogout"
            class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-red-50 hover:text-red-700 text-slate-600"
          >
            <LogOut class="h-5 w-5 text-slate-400 group-hover:text-red-500" />
            Keluar
          </button>
        </li>
      </ul>
    </div>
  </aside>
</template>
