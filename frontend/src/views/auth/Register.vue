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
  <div class="min-h-screen bg-white flex relative overflow-hidden font-sans">
    
    <!-- Left: Image Section (Hidden on mobile) -->
    <div class="hidden lg:flex lg:w-1/2 relative bg-slate-900 border-r border-slate-200">
      <img src="/asset/hero/bg_3.png" class="absolute inset-0 w-full h-full object-cover opacity-60 mix-blend-overlay" alt="Medical Team" />
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/80 to-slate-900/30"></div>
      
      <!-- Copy/Text -->
      <div class="relative z-10 flex flex-col justify-end p-16 w-full h-full">
        <router-link to="/">
            <img src="/asset/logo.png" alt="Medicore" class="h-12 w-auto brightness-0 invert opacity-90 mb-12 hover:opacity-100 transition-opacity" />
        </router-link>
        <div class="inline-flex w-fit items-center border border-teal-500/30 bg-teal-900/30 backdrop-blur-md px-4 py-2 text-xs text-teal-300 mb-6 font-bold shadow-sm uppercase tracking-widest rounded-none">
          PENDAFTARAN MITRA FASKES
        </div>
        <h1 class="text-4xl text-white font-extrabold tracking-tight mb-4 uppercase italic">Bergabung Bersama <br/>Ekosistem Kami</h1>
        <p class="text-slate-400 text-lg max-w-lg font-medium">Digitalisasi layanan kesehatan Anda dalam hitungan menit. Mulai perjalanan modernisasi rumah sakit Anda sekarang juga.</p>
      </div>
    </div>

    <!-- Right: Form Section -->
    <div class="flex-1 flex flex-col justify-center py-12 px-6 sm:px-12 lg:px-24">
      <div class="mx-auto w-full max-w-md relative z-10">
        <!-- Logo for mobile -->
        <div class="flex justify-center mb-10 lg:hidden">
            <router-link to="/">
                <img src="/asset/logo.png" alt="Medicore Logo" class="h-12 w-auto" />
            </router-link>
        </div>
        
        <h2 v-if="currentStep === 1" class="text-3xl font-extrabold text-slate-900 tracking-tight uppercase italic mb-2">
          Buat Akun Baru
        </h2>
        <h2 v-else class="text-3xl font-extrabold text-slate-900 tracking-tight uppercase italic mb-2 flex items-center gap-3">
          Verifikasi Email
        </h2>
        
        <p v-if="currentStep === 1" class="text-sm text-slate-500 font-medium mb-10">
          Sudah memiliki akses dasbord?
          <router-link to="/login" class="font-bold text-teal-600 hover:text-teal-700 transition-colors uppercase tracking-wider relative after:absolute after:bottom-0 after:left-0 after:h-[2px] after:w-full after:bg-teal-600 after:scale-x-0 hover:after:scale-x-100 after:transition-transform after:origin-left inline-block">
            MASUK SEKARANG
          </router-link>
        </p>
        
        <!-- Alerts -->
        <div v-if="serverError" class="mb-8 p-4 bg-rose-50 border-l-4 border-rose-600 flex items-start gap-3 text-rose-800 rounded-none shadow-sm">
            <div class="text-sm font-bold">{{ serverError }}</div>
        </div>
        <div v-if="serverMessage && currentStep === 2" class="mb-8 p-4 bg-teal-50 border-l-4 border-teal-600 flex items-start gap-3 text-teal-800 rounded-none shadow-sm">
            <CheckCircle2 class="w-5 h-5 shrink-0" />
            <div class="text-sm font-bold">{{ serverMessage }}</div>
        </div>

        <!-- STAGE 1: REGISTRATION FORM -->
        <form v-if="currentStep === 1" @submit.prevent="handleRegister" class="space-y-5">
          <div>
            <label for="name" class="block text-xs font-bold text-slate-800 uppercase tracking-widest mb-2">Nama Lengkap PIC</label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <User class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="name" 
                v-model="form.name" 
                type="text" 
                required 
                class="pl-12 block w-full bg-slate-50 border-2 border-slate-200 focus:bg-white focus:ring-0 focus:border-teal-600 rounded-none transition-all h-14 text-base font-medium shadow-none" 
                placeholder="Dr. John Doe" 
              />
            </div>
            <p v-if="errors.name" class="mt-2 text-sm text-rose-600 font-bold">{{ errors.name[0] }}</p>
          </div>

          <div>
            <label for="email" class="block text-xs font-bold text-slate-800 uppercase tracking-widest mb-2">Email Utama Aktif</label>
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
                placeholder="admin@klinik.com" 
              />
            </div>
            <p v-if="errors.email" class="mt-2 text-sm text-rose-600 font-bold">{{ errors.email[0] }}</p>
          </div>

          <div>
            <label for="password" class="block text-xs font-bold text-slate-800 uppercase tracking-widest mb-2">Kata Sandi Baru</label>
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
                placeholder="Minimal 8 Karakter" 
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

          <div>
            <label for="password_confirmation" class="block text-xs font-bold text-slate-800 uppercase tracking-widest mb-2">Konfirmasi Kata Sandi</label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <Lock class="h-5 w-5 text-slate-400" />
              </div>
              <Input 
                id="password_confirmation" 
                v-model="form.password_confirmation" 
                :type="showPasswordConfirmation ? 'text' : 'password'" 
                required 
                class="pl-12 pr-12 block w-full bg-slate-50 border-2 border-slate-200 focus:bg-white focus:ring-0 focus:border-teal-600 rounded-none transition-all h-14 text-base font-medium shadow-none" 
                placeholder="Ulangi Sandi Di Atas" 
              />
              <button 
                type="button" 
                @click="showPasswordConfirmation = !showPasswordConfirmation" 
                class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-teal-600 focus:outline-none transition-colors"
                tabindex="-1"
              >
                <Eye v-if="!showPasswordConfirmation" class="h-5 w-5" />
                <EyeOff v-else class="h-5 w-5" />
              </button>
            </div>
          </div>

          <div class="pt-6">
            <Button 
                type="submit" 
                :disabled="isLoading"
                class="w-full flex justify-center py-7 border border-transparent rounded-none shadow-lg text-base font-extrabold text-white bg-slate-900 hover:bg-teal-600 focus:outline-none transition-all tracking-wider uppercase h-14"
            >
              <Loader2 v-if="isLoading" class="w-6 h-6 mr-2 animate-spin" />
              <span v-else>Daftarkan Akun</span>
              <ArrowRight v-if="!isLoading" class="w-5 h-5 ml-2" />
            </Button>
          </div>
        </form>

        <!-- STAGE 2: OTP VERIFICATION -->
        <form v-if="currentStep === 2" @submit.prevent="handleVerifyOtp" class="space-y-6">
            
          <div class="mb-8 text-slate-600 font-medium leading-relaxed">
              Kami telah mengirimkan instruksi ke email <strong class="text-teal-700 font-bold">{{ form.email }}</strong>. Silakan masukkan 6 digit angka OTP (One-Time Password) untuk melanjutkan.
          </div>

          <div>
            <label for="otp" class="block text-xs font-bold text-slate-800 uppercase tracking-widest mb-4">Kode Validasi OTP</label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                <KeyRound class="h-6 w-6 text-teal-500" />
              </div>
              <Input 
                id="otp" 
                v-model="otpCode" 
                type="text" 
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="6"
                required 
                class="pl-14 block w-full tracking-[0.5em] font-mono text-2xl bg-slate-50 border-2 border-slate-200 focus:bg-white focus:ring-0 focus:border-teal-600 rounded-none transition-all h-20 text-slate-900 shadow-none font-bold placeholder:text-slate-300" 
                placeholder="••••••" 
              />
            </div>
            <p v-if="errors.otp_code" class="mt-3 text-sm text-rose-600 font-bold">{{ errors.otp_code[0] }}</p>
          </div>

          <div class="pt-6">
            <Button 
                type="submit" 
                :disabled="isLoading || otpCode.length !== 6"
                class="w-full flex justify-center py-7 border border-transparent rounded-none shadow-lg text-base font-extrabold text-white bg-teal-600 hover:bg-teal-700 focus:outline-none transition-all disabled:opacity-50 tracking-wider uppercase h-14"
            >
              <Loader2 v-if="isLoading" class="w-6 h-6 mr-2 animate-spin" />
              <span v-else>Otorisasi & Masuk</span>
              <ArrowRight v-if="!isLoading && otpCode.length === 6" class="w-5 h-5 ml-2" />
            </Button>
            
            <button type="button" @click="currentStep = 1" class="mt-8 w-full text-center text-xs font-bold text-slate-500 hover:text-teal-600 transition-colors uppercase tracking-widest relative after:absolute after:bottom-0 after:left-1/2 after:-translate-x-1/2 after:h-[2px] after:w-16 after:bg-teal-600 after:scale-x-0 hover:after:scale-x-100 after:transition-transform pb-1">
                Ganti Email Tujuan
            </button>
          </div>
        </form>

      </div>
    </div>
  </div>
</template>
