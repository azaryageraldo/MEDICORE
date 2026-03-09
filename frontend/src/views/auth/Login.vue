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
  <div class="min-h-screen bg-slate-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8 relative overflow-hidden font-sans">
    
    <!-- Background Decor -->
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-teal-100/50 via-slate-50 to-slate-50"></div>
    <div class="absolute top-0 right-0 -translate-y-12 translate-x-1/3 w-[800px] h-[800px] bg-teal-50 rounded-full blur-3xl opacity-50 -z-10 pointer-events-none"></div>
    
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <div class="flex justify-center mb-6">
        <router-link to="/" class="flex flex-col items-center">
            <img src="/asset/logo.png" alt="Medicore" class="h-18 w-auto" />
        </router-link>
      </div>
      <h2 class="mt-2 text-center text-3xl font-extrabold text-slate-900 tracking-tight">
        Masuk ke Akun Anda
      </h2>
      <p class="mt-2 text-center text-sm text-slate-600">
        Belum punya akun?
        <router-link to="/register" class="font-bold text-teal-600 hover:text-teal-500 transition-colors">
          Daftar Akun Sekarang
        </router-link>
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
      <div class="bg-white py-8 px-4 shadow-xl shadow-slate-200/50 sm:rounded-2xl sm:px-10 border border-slate-100">
        
        <!-- Error Alert -->
        <div v-if="serverError" class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-100 flex items-start gap-3 text-rose-600">
            <div class="text-sm font-semibold">{{ serverError }}</div>
        </div>
        
        <!-- Success Alert -->
        <div v-if="successMessage" class="mb-6 p-4 rounded-xl bg-teal-50 border border-teal-100 flex items-start gap-3 text-teal-700">
            <CheckCircle2 class="w-5 h-5 shrink-0" />
            <div class="text-sm font-semibold">{{ successMessage }}</div>
        </div>

        <form @submit.prevent="handleLogin" class="space-y-5">
          <div>
            <label for="email" class="block text-sm font-semibold text-slate-700">Email Utama</label>
            <div class="mt-1 relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <Mail class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="email" 
                v-model="form.email" 
                type="email" 
                required 
                class="pl-10 block w-full bg-slate-50 border-slate-200 focus:bg-white focus:ring-teal-500 focus:border-teal-500 rounded-xl transition-all" 
                placeholder="admin@klinik.com" 
              />
            </div>
            <p v-if="errors.email" class="mt-1 text-sm text-rose-500 font-medium">{{ errors.email[0] }}</p>
          </div>

          <div>
            <label for="password" class="block text-sm font-semibold text-slate-700">Kata Sandi</label>
            <div class="mt-1 relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <Lock class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="password" 
                v-model="form.password" 
                :type="showPassword ? 'text' : 'password'" 
                required 
                class="pl-10 pr-10 block w-full bg-slate-50 border-slate-200 focus:bg-white focus:ring-teal-500 focus:border-teal-500 rounded-xl transition-all" 
                placeholder="••••••••" 
              />
              <button 
                type="button" 
                @click="showPassword = !showPassword" 
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-teal-600 focus:outline-none transition-colors"
                tabindex="-1"
              >
                <Eye v-if="!showPassword" class="h-5 w-5" />
                <EyeOff v-else class="h-5 w-5" />
              </button>
            </div>
            <p v-if="errors.password" class="mt-1 text-sm text-rose-500 font-medium">{{ errors.password[0] }}</p>
          </div>

          <div class="flex items-center justify-between">
            <div class="flex items-center">
              <input id="remember-me" name="remember-me" type="checkbox" class="h-4 w-4 text-teal-600 focus:ring-teal-500 border-slate-300 rounded" />
              <label for="remember-me" class="ml-2 block text-sm text-slate-700">
                Ingat saya
              </label>
            </div>

            <div class="text-sm">
              <a href="#" class="font-bold text-teal-600 hover:text-teal-500">
                Lupa sandi?
              </a>
            </div>
          </div>

          <div>
            <Button 
                type="submit" 
                :disabled="isLoading"
                class="w-full flex justify-center py-6 border border-transparent rounded-xl shadow-lg shadow-teal-500/20 text-base font-bold text-white bg-teal-600 hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 transition-all"
            >
              <Loader2 v-if="isLoading" class="w-5 h-5 mr-2 animate-spin" />
              <span v-else>Masuk ke Sistem</span>
            </Button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
