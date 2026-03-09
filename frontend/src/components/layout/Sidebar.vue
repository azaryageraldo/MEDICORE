<script setup>
import { computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import api from "@/services/api";
import {
  LayoutDashboard,
  Users,
  Building2,
  Package,
  CreditCard,
  FileText,
  Calendar,
  Activity,
  Pill,
  DollarSign,
  Settings,
  LogOut,
  HeartPulse,
} from "lucide-vue-next";

// Resolve current user and compute menu items
const user = JSON.parse(localStorage.getItem('user') || '{}');
const role = user.role || 'guest';

const menuMap = {
  super_admin: [
    { name: "Dashboard", icon: LayoutDashboard, path: "/superadmin/dashboard" },
    { name: "Manajemen Rumah Sakit", icon: Building2, path: "/superadmin/hospitals" },
    { name: "Manajemen User", icon: Users, path: "/superadmin/users" },
    { name: "Paket Langganan", icon: Package, path: "/superadmin/subscriptions" },
    { name: "Manajemen Pembayaran", icon: CreditCard, path: "/superadmin/payments" },
    { name: "Laporan Sistem", icon: FileText, path: "/superadmin/reports" },
  ],
  admin_rs: [
    { name: "Dashboard", icon: LayoutDashboard, path: "/admin-hospital/dashboard" },
    { name: "Manajemen Pasien", icon: Users, path: "/patients" },
    { name: "Janji Temu", icon: Calendar, path: "/appointments" },
    { name: "Rekam Medis", icon: Activity, path: "/medical-records" },
    { name: "Manajemen Farmasi", icon: Pill, path: "/pharmacy" },
    { name: "Tagihan & Billing", icon: DollarSign, path: "/billing" },
  ]
};

const menuItems = computed(() => {
    return menuMap[role] || menuMap['admin_rs']; // fallback
});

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
    class="hidden md:flex flex-col w-[280px] border-r border-slate-200/60 bg-white h-full shadow-sm"
  >
    <!-- Logo -->
    <div class="flex h-[76px] shrink-0 items-center justify-center border-b border-slate-100 px-6">
      <img src="/asset/logo.png" alt="Medicore" class="h-13 w-auto" />
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-6">
      <div class="px-7 mb-3 text-[11px] font-extrabold tracking-widest text-slate-400 uppercase">
        Menu Navigasi
      </div>
      <ul class="space-y-2 px-4">
        <li v-for="item in menuItems" :key="item.name">
          <router-link
            :to="item.path"
            class="group flex items-center gap-3.5 rounded-xl px-3 py-2.5 text-[15px] font-medium transition-all text-slate-500 hover:text-teal-800 hover:bg-teal-50/50"
            active-class="bg-gradient-to-r from-teal-50/80 to-teal-100/30 text-teal-800 font-bold shadow-sm ring-1 ring-teal-100/50 router-link-active"
          >
            <div class="flex items-center justify-center rounded-lg p-1.5 transition-colors group-hover:bg-white group-hover:shadow-sm group-[.router-link-active]:bg-white group-[.router-link-active]:text-teal-600 group-[.router-link-active]:shadow-sm">
                <component :is="item.icon" class="h-5 w-5" stroke-width="2.2" />
            </div>
            {{ item.name }}
          </router-link>
        </li>
      </ul>
    </nav>

    <!-- Bottom Actions -->
    <div class="border-t border-slate-100 p-5">
      <ul class="space-y-2">
        <li>
          <a
            href="/settings"
            class="group flex items-center gap-3.5 rounded-xl px-3 py-2.5 text-[15px] font-medium transition-colors hover:bg-slate-50 text-slate-500 hover:text-slate-800"
          >
            <Settings class="h-5 w-5 text-slate-400 group-hover:text-slate-600" stroke-width="2.2" />
            Pengaturan Akun
          </a>
        </li>
        <li>
          <button
            @click="handleLogout"
            class="group flex w-full items-center gap-3.5 rounded-xl px-3 py-2.5 text-[15px] font-medium transition-colors hover:bg-rose-50 hover:text-rose-700 text-slate-500"
          >
            <LogOut class="h-5 w-5 text-slate-400 group-hover:text-rose-600" stroke-width="2.2" />
            Keluar Sistem
          </button>
        </li>
      </ul>
    </div>
  </aside>
</template>
