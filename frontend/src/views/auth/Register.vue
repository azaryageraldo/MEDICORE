<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Mail, Lock, User, Loader2, KeyRound, CheckCircle2, Eye, EyeOff } from 'lucide-vue-next';
import api from '@/services/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const router = useRouter();

// State Switcher (1 = Register Form, 2 = OTP Verification)
const currentStep = ref(1);

const form = ref({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const otpCode = ref('');
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const errors = ref({});
const isLoading = ref(false);
const serverMessage = ref('');
const serverError = ref('');

// Step 1: Request Registration and Trigger OTP Email
const handleRegister = async () => {
    isLoading.value = true;
    errors.value = {};
    serverError.value = '';
    serverMessage.value = '';
    
    try {
        const response = await api.post('/auth/register', form.value);
        serverMessage.value = response.data.message; // Let text be "OTP set to email..."
        currentStep.value = 2; // Transition to OTP Verification Layout
    } catch (error) {
        if (error.response && error.response.status === 422) {
            errors.value = error.response.data.errors;
        } else {
            serverError.value = 'Gagal menghubungi peladen. Coba lagi nanti.';
        }
    } finally {
        isLoading.value = false;
    }
};

// Step 2: Verify the OTP
const handleVerifyOtp = async () => {
    isLoading.value = true;
    errors.value = {};
    serverError.value = '';
    
    try {
        const response = await api.post('/auth/verify-otp', {
            email: form.value.email,
            otp_code: otpCode.value
        });
        
        // Let them through to Login page!
        router.push('/login?verified=true');
        
    } catch (error) {
        if (error.response && error.response.status === 422) {
            errors.value = error.response.data.errors;
        } else {
            serverError.value = 'Kode tidak sahih. Terjadi kesalahan jaringan.';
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
    <div class="absolute top-0 left-0 -translate-y-12 -translate-x-1/3 w-[800px] h-[800px] bg-cyan-50 rounded-full blur-3xl opacity-50 -z-10 pointer-events-none"></div>
    
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <div class="flex justify-center mb-6">
        <router-link to="/" class="flex flex-col items-center">
            <img src="/asset/logo.png" alt="Medicore Logo" class="h-18 w-auto" />
        </router-link>
      </div>
      
      <h2 v-if="currentStep === 1" class="mt-2 text-center text-3xl font-extrabold text-slate-900 tracking-tight">
        Daftarkan Akun Baru
      </h2>
      <h2 v-else class="mt-2 text-center text-3xl font-extrabold text-slate-900 tracking-tight flex items-center justify-center gap-3">
        Cek Email Anda 📬
      </h2>
      
      <p v-if="currentStep === 1" class="mt-2 text-center text-sm text-slate-600">
        Sudah memiliki akun?
        <router-link to="/login" class="font-bold text-teal-600 hover:text-teal-500 transition-colors">
          Masuk Sekarang
        </router-link>
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md relative z-10">
      <div class="bg-white py-8 px-4 shadow-xl shadow-slate-200/50 sm:rounded-2xl sm:px-10 border border-slate-100">
        
        <!-- Alerts -->
        <div v-if="serverError" class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-100 flex items-start gap-3 text-rose-600">
            <div class="text-sm font-semibold">{{ serverError }}</div>
        </div>
        <div v-if="serverMessage && currentStep === 2" class="mb-6 p-4 rounded-xl bg-teal-50 border border-teal-100 flex items-start gap-3 text-teal-700">
            <CheckCircle2 class="w-5 h-5 shrink-0" />
            <div class="text-sm font-semibold">{{ serverMessage }}</div>
        </div>

        <!-- STAGE 1: REGISTRATION FORM -->
        <form v-if="currentStep === 1" @submit.prevent="handleRegister" class="space-y-4">
          <div>
            <label for="name" class="block text-sm font-semibold text-slate-700">Nama Lengkap PIC</label>
            <div class="mt-1 relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <User class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="name" 
                v-model="form.name" 
                type="text" 
                required 
                class="pl-10 block w-full bg-slate-50 border-slate-200 focus:bg-white focus:ring-teal-500 focus:border-teal-500 rounded-xl transition-all" 
                placeholder="Dr. John Doe" 
              />
            </div>
            <p v-if="errors.name" class="mt-1 text-sm text-rose-500 font-medium">{{ errors.name[0] }}</p>
          </div>

          <div>
            <label for="email" class="block text-sm font-semibold text-slate-700">Email Utama Aktif</label>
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
            <label for="password" class="block text-sm font-semibold text-slate-700">Kata Sandi Baru</label>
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
                placeholder="Minimal 8 Karakter" 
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

          <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">Konfirmasi Kata Sandi</label>
            <div class="mt-1 relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <Lock class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="password_confirmation" 
                v-model="form.password_confirmation" 
                :type="showPasswordConfirmation ? 'text' : 'password'" 
                required 
                class="pl-10 pr-10 block w-full bg-slate-50 border-slate-200 focus:bg-white focus:ring-teal-500 focus:border-teal-500 rounded-xl transition-all" 
                placeholder="Ulangi Sandi Di Atas" 
              />
              <button 
                type="button" 
                @click="showPasswordConfirmation = !showPasswordConfirmation" 
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-teal-600 focus:outline-none transition-colors"
                tabindex="-1"
              >
                <Eye v-if="!showPasswordConfirmation" class="h-5 w-5" />
                <EyeOff v-else class="h-5 w-5" />
              </button>
            </div>
          </div>

          <div class="pt-2">
            <Button 
                type="submit" 
                :disabled="isLoading"
                class="w-full flex justify-center py-6 border border-transparent rounded-xl shadow-lg shadow-teal-500/20 text-base font-bold text-white bg-teal-600 hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 transition-all"
            >
              <Loader2 v-if="isLoading" class="w-5 h-5 mr-2 animate-spin" />
              <span v-else>Daftar Sekarang</span>
            </Button>
          </div>
        </form>

        <!-- STAGE 2: OTP VERIFICATION -->
        <form v-if="currentStep === 2" @submit.prevent="handleVerifyOtp" class="space-y-4">
            
          <div class="mb-4 text-center text-sm text-slate-600">
              Silakan periksa kotak masuk email di <strong class="text-slate-800">{{ form.email }}</strong> dan masukkan 6 digit angka OTP yang kami kirim.
          </div>

          <div>
            <label for="otp" class="block text-sm font-semibold text-slate-700 text-center">Kode OTP</label>
            <div class="mt-2 relative max-w-[240px] mx-auto">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <KeyRound class="h-5 w-5 text-teal-400" />
              </div>
              <Input 
                id="otp" 
                v-model="otpCode" 
                type="text" 
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="6"
                required 
                class="pl-10 block w-full tracking-[0.3em] font-mono text-center text-lg bg-slate-50 border-slate-200 focus:bg-white focus:ring-teal-500 focus:border-teal-500 rounded-xl transition-all h-14" 
                placeholder="• • • • • •" 
              />
            </div>
            <p v-if="errors.otp_code" class="mt-2 text-center text-sm text-rose-500 font-medium">{{ errors.otp_code[0] }}</p>
          </div>

          <div class="pt-4">
            <Button 
                type="submit" 
                :disabled="isLoading || otpCode.length !== 6"
                class="w-full flex justify-center py-6 border border-transparent rounded-xl shadow-lg shadow-teal-500/20 text-base font-bold text-white bg-slate-900 hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-900 transition-all disabled:opacity-50"
            >
              <Loader2 v-if="isLoading" class="w-5 h-5 mr-2 animate-spin" />
              <span v-else>Validasi & Masuk Area Dashboard</span>
            </Button>
            
            <button type="button" @click="currentStep = 1" class="mt-4 w-full text-center text-sm font-semibold text-slate-500 hover:text-slate-700">
                Salah memasukkan email? Kembali
            </button>
          </div>
        </form>

      </div>
    </div>
  </div>
</template>
