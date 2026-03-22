<script setup>
import { computed, ref } from "vue";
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
  LogIn,
  AlertOctagon,
  ChevronDown,
  ChevronRight,
  ShieldAlert,
  Stethoscope
} from "lucide-vue-next";

// Resolve current user and compute menu items
const user = JSON.parse(localStorage.getItem('user') || '{}');
const role = user.role || 'guest';
const route = useRoute();

const menuMap = {
  super_admin: [
    { name: "Dashboard",                     icon: LayoutDashboard, path: "/superadmin/dashboard" },
    { name: "Manajemen Rumah Sakit",          icon: Building2,       path: "/superadmin/hospitals" },
    { name: "Kontrak Layanan Rumah Sakit",   icon: FileText,        path: "/superadmin/contracts" },
    { name: "Manajemen Invoice",             icon: CreditCard,      path: "/superadmin/invoices" },
    { name: "Manajemen User Platform",       icon: Users,           path: "/superadmin/users" },
    { 
      name: "Monitoring Aktivitas Sistem",   
      icon: ShieldAlert,        
      path: "#",
      children: [
        { name: "Activity Log",  icon: Activity,     path: "/superadmin/activity-log" },
        { name: "Login History", icon: LogIn,        path: "/superadmin/login-history" },
        { name: "Error Log",     icon: AlertOctagon, path: "/superadmin/error-log" },
      ]
    },
    { 
      name: "Monitoring Penggunaan Sistem",  
      icon: Monitor,         
      path: "#",
      children: [
        { name: "Statistik Penggunaan",  icon: Activity,     path: "/superadmin/system-statistics" },
        { name: "Aktivitas Rumah Sakit", icon: Building2,    path: "/superadmin/hospital-activity" },
      ]
    },
    { 
      name: "Laporan Platform",              
      icon: Package,         
      path: "#",
      children: [
        { name: "Laporan Rumah Sakit",   icon: Building2,    path: "/superadmin/reports/hospitals" },
        { name: "Laporan Pendapatan",    icon: DollarSign,   path: "/superadmin/reports/revenue" },
        { name: "Laporan Aktivitas",     icon: Activity,     path: "/superadmin/reports/activity" },
      ]
    },
  
  ],
  admin_rs: [
    { name: "Dashboard",                icon: LayoutDashboard, path: "/admin-hospital/dashboard" },
    { 
      name: "Manajemen Dokter",         
      icon: Stethoscope,     
      path: "#",
      children: [
        { name: "Daftar Dokter",  icon: Users,    path: "/admin-hospital/doctors" },
        { name: "Jadwal Praktek", icon: Calendar, path: "/admin-hospital/doctor-schedules" },
      ]
    },
    { name: "Manajemen Perawat",        icon: Users,           path: "/admin-hospital/nurses" },
    { name: "Manajemen Kasir & Staff",  icon: Users,           path: "/admin-hospital/staff" },
    { name: "Manajemen Pasien",         icon: Users,           path: "/admin-hospital/patients" },
    { name: "Appointment & Antrian",    icon: Calendar,        path: "/admin-hospital/appointments" },
    { name: "Rekam Medis (EMR)",        icon: Activity,        path: "/admin-hospital/medical-records" },
    { name: "Farmasi & Inventory Obat", icon: Pill,            path: "/admin-hospital/pharmacy" },
    { name: "Billing & Keuangan",       icon: DollarSign,      path: "/admin-hospital/billing" },
    { name: "Invoice & Kwitansi",       icon: CreditCard,      path: "/admin-hospital/invoices" },
    { name: "Monitoring & Audit",       icon: ShieldAlert,     path: "/admin-hospital/audit" },
    { name: "Pengaturan Hak Akses",     icon: Settings,        path: "/admin-hospital/access-control" },
  ]
};

// State for open submenus
const openSubmenus = ref({});

const toggleSubmenu = (name) => {
    openSubmenus.value[name] = !openSubmenus.value[name];
};

const isChildActive = (children) => {
    return children.some(child => route.path === child.path);
};

const menuItems = computed(() => {
    if (role === 'super_admin') return menuMap['super_admin'];
    
    const baseMenus = menuMap['admin_rs'];
    if (role === 'admin_rs') return baseMenus;

    // Filter based on user's menus relation (RBAC)
    const allowedPaths = user.menus ? user.menus.map(m => m.menu_path) : [];
    
    // Mapping internal menu paths to Sidebar names
    const pathNameMap = {
        'doctors': 'Manajemen Dokter',
        'doctor-schedules': 'Manajemen Dokter',
        'nurses': 'Manajemen Perawat',
        'staff': 'Manajemen Kasir & Staff',
        'patients': 'Manajemen Pasien',
        'appointments': 'Appointment & Antrian',
        'medical-records': 'Rekam Medis (EMR)',
        'pharmacy': 'Farmasi & Inventory Obat',
        'billing': 'Billing & Keuangan',
        'invoices': 'Invoice & Kwitansi', // Note: billing & invoices mapped differently in earlier files but it matches Sidebar name here.
        'audit': 'Monitoring & Audit',
        'access-control': 'Pengaturan Hak Akses'
    };

    const allowedNames = new Set();
    allowedNames.add('Dashboard'); // Everyone gets Dashboard
    
    allowedPaths.forEach(path => {
        if (pathNameMap[path]) {
            allowedNames.add(pathNameMap[path]);
        }
    });

    return baseMenus.filter(menu => allowedNames.has(menu.name));
});

const router = useRouter();

const handleLogout = async () => {
    try {
        await api.post('/auth/logout');
    } catch (error) {
        console.error("Failed to revoke token on server", error);
    } finally {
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
    <nav class="flex-1 overflow-y-auto py-8 custom-scrollbar">
      <div class="px-8 mb-5 text-[10px] font-extrabold tracking-widest text-slate-500 uppercase">
        Menu Navigasi Utama
      </div>
      <ul class="space-y-1 px-4">
        <li v-for="item in menuItems" :key="item.name">
          <!-- Main Menu with Children (Dropdown) -->
          <div v-if="item.children" class="flex flex-col">
            <button
              @click="toggleSubmenu(item.name)"
              :class="[
                'group flex items-center justify-between gap-4 rounded-none px-4 py-3.5 text-[13px] font-extrabold tracking-wider uppercase transition-all border-l-4 border-transparent',
                isChildActive(item.children) 
                   ? 'bg-teal-600/5 text-teal-400 border-teal-500/50' 
                   : 'text-slate-400 hover:text-white hover:bg-white/5'
              ]"
            >
              <div class="flex items-center gap-4">
                <div class="flex items-center justify-center rounded-none p-1 transition-colors group-hover:text-teal-400" :class="{'text-teal-400': isChildActive(item.children)}">
                    <component :is="item.icon" class="h-5 w-5" stroke-width="2.5" />
                </div>
                {{ item.name }}
              </div>
              <component :is="openSubmenus[item.name] ? ChevronDown : ChevronRight" class="h-4 w-4 text-slate-500" />
            </button>
            
            <!-- Submenu Items -->
            <transition name="expand">
              <ul v-if="openSubmenus[item.name]" class="mt-1 space-y-1 bg-black/20 py-2">
                <li v-for="child in item.children" :key="child.name">
                  <router-link
                    :to="child.path"
                    class="group flex items-center gap-4 pl-12 pr-4 py-2.5 text-[12px] font-bold tracking-wide uppercase transition-all text-slate-500 hover:text-teal-400 border-l-4 border-transparent"
                    active-class="text-teal-400 bg-teal-400/5 border-teal-500 shadow-sm"
                  >
                    <component :is="child.icon" class="h-4 w-4" stroke-width="2.5" />
                    {{ child.name }}
                  </router-link>
                </li>
              </ul>
            </transition>
          </div>

          <!-- Regular Menu Item -->
          <router-link
            v-else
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
          <!--  -->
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

<style scoped>
.expand-enter-active, .expand-leave-active {
  transition: all 0.3s ease-in-out;
  max-height: 200px;
  overflow: hidden;
}
.expand-enter-from, .expand-leave-to {
  max-height: 0;
  opacity: 0;
}

.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #1e293b;
  border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #334155;
}
</style>
