<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { ArrowRight, Mail, Lock, Loader2, Hospital, CheckCircle2, Eye, EyeOff } from 'lucide-vue-next';
import api from '@/services/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const router = useRouter();
const route = useRoute();

const form = ref({
    email: '',
    password: '',
});

const errors = ref({});
const isLoading = ref(false);
const serverError = ref('');
const successMessage = ref('');
const showPassword = ref(false);

onMounted(() => {
    if (route.query.verified) {
        successMessage.value = 'Akun Anda berhasil diverifikasi. Silakan masuk menggunakan kredensial Anda.';
    }
});

const handleLogin = async () => {
    isLoading.value = true;
    errors.value = {};
    serverError.value = '';
    
    try {
        const response = await api.post('/auth/login', form.value);
        
        // Save token & user
        localStorage.setItem('auth_token', response.data.access_token);
        localStorage.setItem('user', JSON.stringify(response.data.user));
        
        // Define map route berdasarkan modul.txt role mapping
        const routeMaps = {
            'super_admin': '/superadmin/dashboard',
            'admin_rs': '/admin-hospital/dashboard',
            'doctor': '/doctor/dashboard',
            'nurse': '/nurse/dashboard',
            'cashier': '/cashier/dashboard',
        };
        const redirectPath = routeMaps[response.data.user.role] || '/';
        router.push(redirectPath);
    } catch (error) {
        if (error.response && error.response.status === 422) {
            errors.value = error.response.data.errors;
        } else {
            serverError.value = 'Failed to connect to the server. Please try again later.';
        }
    } finally {
        isLoading.value = false;
    }
};
</script>

<template>
  <div class="min-h-screen bg-white flex relative overflow-hidden font-sans">
    
    <!-- Left: Image Section (Hidden on mobile) -->
    <div class="hidden lg:flex lg:w-1/2 relative bg-slate-900 border-r border-slate-200">
      <img src="/asset/hero/bg_2.png" class="absolute inset-0 w-full h-full object-cover opacity-60 mix-blend-overlay" alt="Hospital Interior" />
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/80 to-slate-900/30"></div>
      
      <!-- Copy/Text -->
      <div class="relative z-10 flex flex-col justify-end p-16 w-full h-full">
        <router-link to="/">
            <img src="/asset/logo.png" alt="Medicore" class="h-12 w-auto brightness-0 invert opacity-90 mb-12 hover:opacity-100 transition-opacity" />
        </router-link>
        <div class="inline-flex w-fit items-center border border-teal-500/30 bg-teal-900/30 backdrop-blur-md px-4 py-2 text-xs text-teal-300 mb-6 font-bold shadow-sm uppercase tracking-widest rounded-none">
          PORTAL TENAGA MEDIS
        </div>
        <h1 class="text-4xl text-white font-extrabold tracking-tight mb-4 uppercase italic">Sistem Informasi <br/>Manajemen Terpadu</h1>
        <p class="text-slate-400 text-lg max-w-lg font-medium">Akses dasbor kontrol utama Anda untuk manajemen layanan pendaftaran, rekam medis, dan operasional RS secara real-time.</p>
      </div>
    </div>

    <!-- Right: Form Section -->
    <div class="flex-1 flex flex-col justify-center py-12 px-6 sm:px-12 lg:px-24">
      <div class="mx-auto w-full max-w-md">
        <!-- Logo for mobile -->
        <div class="flex justify-center mb-10 lg:hidden">
            <router-link to="/">
                <img src="/asset/logo.png" alt="Medicore" class="h-12 w-auto" />
            </router-link>
        </div>

        <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight uppercase italic mb-2">
          Masuk Dasbord
        </h2>
        <p class="text-sm text-slate-500 font-medium mb-10">
          Gunakan kredensial yang valid untuk masuk. Belum mempunyai akun?
          <router-link to="/register" class="font-bold text-teal-600 hover:text-teal-700 transition-colors uppercase tracking-wider relative after:absolute after:bottom-0 after:left-0 after:h-[2px] after:w-full after:bg-teal-600 after:scale-x-0 hover:after:scale-x-100 after:transition-transform after:origin-left inline-block">
            DAFTAR SEKARANG
          </router-link>
        </p>

        <!-- Alerts -->
        <div v-if="serverError" class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-600 flex items-start gap-3 text-rose-800 rounded-none shadow-sm">
            <div class="text-sm font-bold">{{ serverError }}</div>
        </div>
        <div v-if="successMessage" class="mb-6 p-4 bg-teal-50 border-l-4 border-teal-600 flex items-start gap-3 text-teal-800 rounded-none shadow-sm">
            <CheckCircle2 class="w-5 h-5 shrink-0" />
            <div class="text-sm font-bold">{{ successMessage }}</div>
        </div>

        <form @submit.prevent="handleLogin" class="space-y-6">
          <div>
            <label for="email" class="block text-xs font-bold text-slate-800 uppercase tracking-widest mb-2">Email Akses</label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <Mail class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="email" 
                v-model="form.email" 
                type="email" 
                required 
                class="pl-12 block w-full bg-slate-50 border-2 border-slate-200 focus:bg-white focus:ring-0 focus:border-teal-600 rounded-none transition-all h-14 text-base font-medium shadow-none" 
                placeholder="admin@rumah-sakit.com" 
              />
            </div>
            <p v-if="errors.email" class="mt-2 text-sm text-rose-600 font-bold">{{ errors.email[0] }}</p>
          </div>

          <div>
            <label for="password" class="block text-xs font-bold text-slate-800 uppercase tracking-widest mb-2">Kata Sandi</label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <Lock class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="password" 
                v-model="form.password" 
                :type="showPassword ? 'text' : 'password'" 
                required 
                class="pl-12 pr-12 block w-full bg-slate-50 border-2 border-slate-200 focus:bg-white focus:ring-0 focus:border-teal-600 rounded-none transition-all h-14 text-base font-medium shadow-none" 
                placeholder="••••••••" 
              />
              <button 
                type="button" 
                @click="showPassword = !showPassword" 
                class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-teal-600 focus:outline-none transition-colors"
                tabindex="-1"
              >
                <Eye v-if="!showPassword" class="h-5 w-5" />
                <EyeOff v-else class="h-5 w-5" />
              </button>
            </div>
            <p v-if="errors.password" class="mt-2 text-sm text-rose-600 font-bold">{{ errors.password[0] }}</p>
          </div>

          <div class="flex items-center justify-between pt-2">
            <div class="flex items-center">
              <input id="remember-me" name="remember-me" type="checkbox" class="h-5 w-5 text-teal-600 focus:ring-teal-500 focus:ring-offset-0 border-2 border-slate-300 rounded-none bg-slate-50" />
              <label for="remember-me" class="ml-3 block text-sm font-bold text-slate-700">
                Ingat saya di perangkat ini
              </label>
            </div>
          </div>

          <div class="pt-4">
            <Button 
                type="submit" 
                :disabled="isLoading"
                class="w-full flex justify-center py-7 border border-transparent rounded-none shadow-lg text-base font-extrabold text-white bg-slate-900 hover:bg-teal-600 focus:outline-none transition-all tracking-wider uppercase h-14"
            >
              <Loader2 v-if="isLoading" class="w-6 h-6 mr-2 animate-spin" />
              <span v-else>Masuk ke Sistem</span>
              <ArrowRight v-if="!isLoading" class="w-5 h-5 ml-2" />
            </Button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
