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
  Monitor,
} from "lucide-vue-next";

// Resolve current user and compute menu items
const user = JSON.parse(localStorage.getItem('user') || '{}');
const role = user.role || 'guest';

const menuMap = {
  super_admin: [
    { name: "Dashboard",                     icon: LayoutDashboard, path: "/superadmin/dashboard" },
    { name: "Manajemen Rumah Sakit",          icon: Building2,       path: "/superadmin/hospitals" },
    { name: "Kontrak Layanan Rumah Sakit",   icon: FileText,        path: "/superadmin/contracts" },
    { name: "Manajemen Invoice",             icon: CreditCard,      path: "/superadmin/invoices" },
    { name: "Manajemen User Platform",       icon: Users,           path: "/superadmin/users" },
    { name: "Monitoring Aktivitas Platform", icon: Activity,        path: "/superadmin/activity-log" },
    { name: "Monitoring Penggunaan Sistem",  icon: Monitor,         path: "/superadmin/system-usage" },
    { name: "Laporan Platform",              icon: Package,         path: "/superadmin/reports" },
    { name: "Pengaturan Platform",           icon: Settings,        path: "/superadmin/settings" },
  ],
  admin_rs: [
    { name: "Dashboard",         icon: LayoutDashboard, path: "/admin-hospital/dashboard" },
    { name: "Manajemen Pasien",  icon: Users,           path: "/patients" },
    { name: "Janji Temu",        icon: Calendar,        path: "/appointments" },
    { name: "Rekam Medis",       icon: Activity,        path: "/medical-records" },
    { name: "Manajemen Farmasi", icon: Pill,            path: "/pharmacy" },
    { name: "Tagihan & Billing", icon: DollarSign,      path: "/billing" },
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
  <aside class="hidden md:flex flex-col w-[280px] bg-slate-900 text-slate-300 h-full shadow-2xl z-20">
    <!-- Logo -->
    <div class="flex h-[80px] shrink-0 items-center justify-center border-b border-white/10 px-6 bg-slate-950">
      <img src="/asset/logo.png" alt="Medicore" class="h-10 w-auto brightness-0 invert" />
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-8">
      <div class="px-8 mb-5 text-[10px] font-extrabold tracking-widest text-slate-500 uppercase">
        Menu Navigasi Utama
      </div>
      <ul class="space-y-1 px-4">
        <li v-for="item in menuItems" :key="item.name">
          <router-link
            :to="item.path"
            class="group flex items-center gap-4 rounded-none px-4 py-3.5 text-[13px] font-extrabold tracking-wider uppercase transition-all text-slate-400 hover:text-white hover:bg-white/5 border-l-4 border-transparent hover:border-teal-500"
            active-class="bg-teal-600/10 text-teal-400 border-l-4 border-teal-500 shadow-sm router-link-active"
          >
            <div class="flex items-center justify-center rounded-none p-1 transition-colors group-[.router-link-active]:text-teal-400">
                <component :is="item.icon" class="h-5 w-5" stroke-width="2.5" />
            </div>
            {{ item.name }}
          </router-link>
        </li>
      </ul>
    </nav>

    <!-- Bottom Actions -->
    <div class="border-t border-white/10 p-4 bg-slate-950/50">
      <ul class="space-y-1">
        <li>
          <a
            href="/settings"
            class="group flex items-center gap-4 rounded-none px-4 py-3.5 text-[13px] font-extrabold tracking-wider uppercase transition-colors hover:bg-white/5 text-slate-400 hover:text-white"
          >
            <Settings class="h-5 w-5 text-slate-500 group-hover:text-slate-300" stroke-width="2.5" />
            Pengaturan Akun
          </a>
        </li>
        <li>
          <button
            @click="handleLogout"
            class="group flex w-full items-center gap-4 rounded-none px-4 py-3.5 text-[13px] font-extrabold tracking-wider uppercase transition-colors hover:bg-rose-500/10 hover:text-rose-400 text-slate-400"
          >
            <LogOut class="h-5 w-5 text-slate-500 group-hover:text-rose-400" stroke-width="2.5" />
            Keluar Sistem
          </button>
        </li>
      </ul>
    </div>
  </aside>
</template>
