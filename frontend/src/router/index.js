import { createRouter, createWebHistory } from 'vue-router'
import LandingPage from '@/views/LandingPage.vue'
import Login from '@/views/auth/Login.vue'
import SuperAdminDashboard from '@/views/SuperAdmin/Dashboard.vue'
import SuperAdminHospitals from '@/views/SuperAdmin/Hospitals.vue'
import SuperAdminContracts from '@/views/SuperAdmin/ContractManagement.vue'
import SuperAdminInvoices from '@/views/SuperAdmin/InvoiceManagement.vue'
import SuperAdminUsers from '@/views/SuperAdmin/UserManagement.vue'
import SuperAdminActivityLog from '@/views/SuperAdmin/ActivityLog.vue'
import SuperAdminLoginHistory from '@/views/SuperAdmin/LoginHistory.vue'
import SuperAdminErrorLog from '@/views/SuperAdmin/ErrorLog.vue'

// Placeholder page factory for routes that are under development
const ComingSoon = (title) => ({
  template: `
    <div class="flex flex-col items-center justify-center min-h-[60vh] gap-4">
      <div class="text-5xl font-extrabold text-slate-200 uppercase tracking-widest">🚧</div>
      <h2 class="text-xl font-extrabold text-slate-700 uppercase tracking-wider">${title}</h2>
      <p class="text-sm text-slate-400 font-bold">Halaman ini sedang dalam pengembangan.</p>
    </div>`,
})

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'landing',
      component: LandingPage
    },
    {
      path: '/login',
      name: 'login',
      component: Login,
      meta: { guestOnly: true }
    },
    // ─── Super Admin ────────────────────────────────────────────────────────
    {
      path: '/superadmin/dashboard',
      name: 'superadmin.dashboard',
      component: SuperAdminDashboard,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/hospitals',
      name: 'superadmin.hospitals',
      component: SuperAdminHospitals,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/contracts',
      name: 'superadmin.contracts',
      component: SuperAdminContracts,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/invoices',
      name: 'superadmin.invoices',
      component: SuperAdminInvoices,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/users',
      name: 'superadmin.users',
      component: SuperAdminUsers,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/activity-log',
      name: 'superadmin.activity-log',
      component: SuperAdminActivityLog,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/login-history',
      name: 'superadmin.login-history',
      component: SuperAdminLoginHistory,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/error-log',
      name: 'superadmin.error-log',
      component: SuperAdminErrorLog,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/system-usage',
      name: 'superadmin.system-usage',
      component: ComingSoon('Monitoring Penggunaan Sistem'),
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/reports',
      name: 'superadmin.reports',
      component: ComingSoon('Laporan Platform'),
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/settings',
      name: 'superadmin.settings',
      component: ComingSoon('Pengaturan Platform'),
      meta: { requiresAuth: true }
    },
  ],
  scrollBehavior(to, from, savedPosition) {
    return { top: 0, behavior: 'smooth' }
  }
})

// Navigation Guards
router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('auth_token')
  
  if (to.meta.requiresAuth && !token) {
    next('/login')
  } else if (to.meta.guestOnly && token) {
    try {
      const userStr = localStorage.getItem('user');
      if (!userStr) {
        localStorage.removeItem('auth_token');
        return next();
      }
      
      const user = JSON.parse(userStr);
      const routeMaps = {
          'super_admin': '/superadmin/dashboard',
          'admin_rs': '/admin-hospital/dashboard',
          'doctor': '/doctor/dashboard',
          'nurse': '/nurse/dashboard',
          'cashier': '/cashier/dashboard',
      };
      
      const destination = routeMaps[user?.role];
      if (destination) {
        next(destination);
      } else {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
        next();
      }
    } catch {
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user');
      next();
    }
  } else {
    next()
  }
})

export default router
