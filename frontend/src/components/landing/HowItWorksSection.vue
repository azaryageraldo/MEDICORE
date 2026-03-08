<script setup>
import { CheckCircle2, MonitorPlay, Users, ShieldCheck } from 'lucide-vue-next';

// Data statis yang dirancang untuk terlihat profesional
const steps = [
  {
    title: 'Daftarkan Fasilitas Anda',
    desc: 'Registrasi online dalam 5 menit. Akun langsung disetujui tanpa proses berbelit.',
    icon: MonitorPlay,
    color: 'text-indigo-500',
    bg: 'bg-indigo-100',
    ring: 'ring-indigo-50'
  },
  {
    title: 'Migrasi & Input Data Dasar',
    desc: 'Bantu staf Anda mengunggah data dokter, poli, obat, dan data riwayat pasien dengan mudah.',
    icon: Users,
    color: 'text-rose-500',
    bg: 'bg-rose-100',
    ring: 'ring-rose-50'
  },
  {
    title: 'Siap Melayani Pasien',
    desc: 'Sistem cloud aman siap digunakan. Rekam medis, tagihan, hingga resep obat bisa langsung beroperasi.',
    icon: ShieldCheck,
    color: 'text-emerald-500',
    bg: 'bg-emerald-100',
    ring: 'ring-emerald-50'
  }
];
</script>

<template>
  <section id="how-it-works" class="py-24 bg-slate-900 relative overflow-hidden text-white">
      <!-- Decorative background lines/glow -->
      <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-5"></div>
      <div class="absolute left-1/2 top-0 -translate-x-1/2 w-full h-1/2 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-teal-900/40 via-transparent to-transparent"></div>
      
      <div class="container mx-auto px-4 max-w-6xl relative z-10">
        
        <div class="text-center mb-20">
          <h2 class="text-3xl md:text-5xl font-extrabold mb-6 tracking-tight">Proses Digitalisasi yang Sangat Mudah</h2>
          <p class="text-teal-100/70 text-lg md:text-xl max-w-2xl mx-auto leading-relaxed">
            Tidak butuh tim IT khusus. Operasional rumah sakit modern Anda dapat berjalan menggunakan sistem kami dalam tiga langkah praktis.
          </p>
        </div>

        <div class="relative">
            <!-- Connecting Line -->
            <div class="hidden md:block absolute top-12 left-24 right-24 h-0.5 bg-gradient-to-r from-teal-500/0 via-teal-500/50 to-teal-500/0"></div>

            <div class="grid md:grid-cols-3 gap-12 text-center relative z-10">
                <div v-for="(step, i) in steps" :key="i" class="flex flex-col items-center group cursor-default">
                    
                    <div :class="['w-24 h-24 rounded-full flex items-center justify-center mb-8 relative transition-all duration-500 group-hover:scale-110 shadow-xl ring-8', step.bg, step.color, step.ring]">
                        <span class="absolute -top-2 -right-2 w-8 h-8 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold text-sm border-[3px] border-slate-900 shadow-md">
                          {{ i + 1 }}
                        </span>
                        <component :is="step.icon" class="w-10 h-10" />
                    </div>
                    
                    <h4 class="text-2xl font-bold mb-4">{{ step.title }}</h4>
                    <p class="text-slate-400 leading-relaxed max-w-sm">{{ step.desc }}</p>
                </div>
            </div>
        </div>
        
      </div>
  </section>
</template>
