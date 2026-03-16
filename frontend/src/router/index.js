import { createRouter, createWebHistory } from 'vue-router'
import LandingPage from '@/views/LandingPage.vue'
import Login from '@/views/auth/Login.vue'
import Register from '@/views/auth/Register.vue'
import SuperAdminDashboard from '@/views/SuperAdmin/Dashboard.vue'
import SuperAdminHospitals from '@/views/SuperAdmin/Hospitals.vue'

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
    {
      path: '/register',
      name: 'register',
      component: Register,
      meta: { guestOnly: true }
    },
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
    }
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
