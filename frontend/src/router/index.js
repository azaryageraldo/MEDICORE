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
import SuperAdminSystemStatistics from '@/views/SuperAdmin/SystemStatistics.vue'
import SuperAdminHospitalActivity from '@/views/SuperAdmin/HospitalActivity.vue'
import SuperAdminHospitalReports from '@/views/SuperAdmin/Reports/HospitalReports.vue'
import SuperAdminRevenueReports from '@/views/SuperAdmin/Reports/RevenueReports.vue'
import SuperAdminActivityReports from '@/views/SuperAdmin/Reports/SystemActivityReports.vue'
import AdminHospitalDashboard from '@/views/AdminHospital/Dashboard.vue'
import AdminHospitalDoctors from '@/views/AdminHospital/Doctors.vue'
import AdminHospitalDoctorSchedules from '@/views/AdminHospital/DoctorSchedules.vue'
import AdminHospitalNurses from '@/views/AdminHospital/Nurses.vue'
import AdminHospitalStaffs from '@/views/AdminHospital/Staffs.vue'
import AdminHospitalPatients from '@/views/AdminHospital/Patients.vue'
import AdminHospitalAppointments from '@/views/AdminHospital/Appointments.vue'
import AdminHospitalMedicalRecords from '@/views/AdminHospital/MedicalRecords.vue'
import AdminHospitalPharmacy from '@/views/AdminHospital/Pharmacy.vue'
import AdminHospitalBilling from '@/views/AdminHospital/Billing.vue'
import AdminHospitalReports from '@/views/AdminHospital/Reports.vue'
import AdminHospitalAudit from '@/views/AdminHospital/Audit.vue'
import DoctorDashboard from '@/views/Doctor/Dashboard.vue'
import DoctorSchedule from '@/views/Doctor/Schedule.vue'
import DoctorQueue from '@/views/Doctor/Queue.vue'
import DoctorPatients from '@/views/Doctor/Patients.vue'
import DoctorEMR from '@/views/Doctor/EMR.vue'
import DoctorPrescriptions from '@/views/Doctor/Prescriptions.vue'
import DoctorOrders from '@/views/Doctor/Orders.vue'
import DoctorConsultations from '@/views/Doctor/Consultations.vue'
import NurseDashboard from '@/views/Nurse/Dashboard.vue'
import NursePatients from '@/views/Nurse/Patients.vue'
import NurseTriage from '@/views/Nurse/Triage.vue'
import NurseQueue from '@/views/Nurse/Queue.vue'
import NurseAssist from '@/views/Nurse/Assist.vue'
import PharmacyDashboard from '@/views/Pharmacy/Dashboard.vue'
import PharmacyPrescriptions from '@/views/Pharmacy/PrescriptionManagement.vue'
import PharmacyMedicines from '@/views/Pharmacy/MedicineManagement.vue'
import PharmacyReport from '@/views/Pharmacy/PharmacyReport.vue'
import CashierDashboard from '@/views/Cashier/Dashboard.vue'
import CashierBilling from '@/views/Cashier/Billing.vue'
import CashierPayment from '@/views/Cashier/Payment.vue'
import CashierInvoice from '@/views/Cashier/Invoice.vue'
import CashierReport from '@/views/Cashier/Report.vue'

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
      path: '/superadmin/system-statistics',
      name: 'superadmin.system-statistics',
      component: SuperAdminSystemStatistics,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/hospital-activity',
      name: 'superadmin.hospital-activity',
      component: SuperAdminHospitalActivity,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/reports/hospitals',
      name: 'superadmin.reports.hospitals',
      component: SuperAdminHospitalReports,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/reports/revenue',
      name: 'superadmin.reports.revenue',
      component: SuperAdminRevenueReports,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/reports/activity',
      name: 'superadmin.reports.activity',
      component: SuperAdminActivityReports,
      meta: { requiresAuth: true }
    },
    {
      path: '/superadmin/settings',
      name: 'superadmin.settings',
      component: ComingSoon('Pengaturan Platform'),
      meta: { requiresAuth: true }
    },
    // ─── Admin Hospital ─────────────────────────────────────────────────────
    {
      path: '/admin-hospital/dashboard',
      name: 'admin-hospital.dashboard',
      component: AdminHospitalDashboard,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/doctors',
      name: 'admin-hospital.doctors',
      component: AdminHospitalDoctors,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/doctor-schedules',
      name: 'admin-hospital.doctor-schedules',
      component: AdminHospitalDoctorSchedules,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/nurses',
      name: 'admin-hospital.nurses',
      component: AdminHospitalNurses,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/staff',
      name: 'admin-hospital.staff',
      component: AdminHospitalStaffs,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/patients',
      name: 'admin-hospital.patients',
      component: AdminHospitalPatients,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/appointments',
      name: 'admin-hospital.appointments',
      component: AdminHospitalAppointments,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/medical-records',
      name: 'admin-hospital.medical-records',
      component: AdminHospitalMedicalRecords,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/pharmacy',
      name: 'admin-hospital.pharmacy',
      component: AdminHospitalPharmacy,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/billing',
      name: 'admin-hospital.billing',
      component: AdminHospitalBilling,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/invoices',
      name: 'admin-hospital.invoices',
      component: ComingSoon('Invoice & Kwitansi'),
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/reports',
      name: 'admin-hospital.reports',
      component: AdminHospitalReports,
      meta: { requiresAuth: true }
    },
    {
      path: '/admin-hospital/audit',
      name: 'admin-hospital.audit',
      component: AdminHospitalAudit,
      meta: { requiresAuth: true }
    },
    // DOCTOR ROUTES
    { path: '/doctor/dashboard', name: 'doctor.dashboard', component: DoctorDashboard, meta: { requiresAuth: true } },
    { path: '/doctor/schedules', name: 'doctor.schedules', component: DoctorSchedule, meta: { requiresAuth: true } },
    { path: '/doctor/queue', name: 'doctor.queue', component: DoctorQueue, meta: { requiresAuth: true } },
    { path: '/doctor/patients', name: 'doctor.patients', component: DoctorPatients, meta: { requiresAuth: true } },
    { path: '/doctor/emr', name: 'doctor.emr', component: DoctorEMR, meta: { requiresAuth: true } },
    { path: '/doctor/prescriptions', name: 'doctor.prescriptions', component: DoctorPrescriptions, meta: { requiresAuth: true } },
    { path: '/doctor/orders', name: 'doctor.orders', component: DoctorOrders, meta: { requiresAuth: true } },
    { path: '/doctor/consultations', name: 'doctor.consultations', component: DoctorConsultations, meta: { requiresAuth: true } },

    // NURSE ROUTES
    { path: '/nurse/dashboard', name: 'nurse.dashboard', component: NurseDashboard, meta: { requiresAuth: true } },
    { path: '/nurse/patients', name: 'nurse.patients', component: NursePatients, meta: { requiresAuth: true } },
    { path: '/nurse/triage', name: 'nurse.triage', component: NurseTriage, meta: { requiresAuth: true } },
    { path: '/nurse/queue', name: 'nurse.queue', component: NurseQueue, meta: { requiresAuth: true } },
    { path: '/nurse/assist', name: 'nurse.assist', component: NurseAssist, meta: { requiresAuth: true } },

    // PHARMACY ROUTES
    { path: '/pharmacy/dashboard', name: 'pharmacy.dashboard', component: PharmacyDashboard, meta: { requiresAuth: true } },
    { path: '/pharmacy/prescriptions', name: 'pharmacy.prescriptions', component: PharmacyPrescriptions, meta: { requiresAuth: true } },
    { path: '/pharmacy/medicines', name: 'pharmacy.medicines', component: PharmacyMedicines, meta: { requiresAuth: true } },
    { path: '/pharmacy/reports', name: 'pharmacy.reports', component: PharmacyReport, meta: { requiresAuth: true } },

    // KASIR ROUTES
    { path: '/kasir/dashboard', name: 'kasir.dashboard', component: CashierDashboard, meta: { requiresAuth: true } },
    { path: '/kasir/billing', name: 'kasir.billing', component: CashierBilling, meta: { requiresAuth: true } },
    { path: '/kasir/payments', name: 'kasir.payments', component: CashierPayment, meta: { requiresAuth: true } },
    { path: '/kasir/invoices', name: 'kasir.invoices', component: CashierInvoice, meta: { requiresAuth: true } },
    { path: '/kasir/reports', name: 'kasir.reports', component: CashierReport, meta: { requiresAuth: true } },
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
          'admin_rs':    '/admin-hospital/dashboard',
          'doctor':      '/doctor/dashboard',
          'nurse':       '/nurse/dashboard',
          'kasir':       '/kasir/dashboard',
          'farmasi':     '/pharmacy/dashboard',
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
