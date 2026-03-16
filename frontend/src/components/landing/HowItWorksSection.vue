<script setup>
import { CheckCircle2, MonitorPlay, Users, ShieldCheck } from 'lucide-vue-next';

// Data statis yang dirancang untuk terlihat profesional
const steps = [
  {
    title: 'Konsultasi & Perencanaan',
    desc: 'Tim ahli kami akan menganalisis kebutuhan operasional dan infrastruktur Rumah Sakit/Klinik Anda secara mendetail.',
    icon: Users,
    color: 'text-indigo-500',
    bg: 'bg-indigo-100',
    ring: 'ring-indigo-50'
  },
  {
    title: 'Deployment & Migrasi Data',
    desc: 'Kami akan melakukan instalasi sistem langsung ke server lokal (On-Premise) Anda atau via Cloud aman kami, termasuk migrasi data lama.',
    icon: MonitorPlay,
    color: 'text-rose-500',
    bg: 'bg-rose-100',
    ring: 'ring-rose-50'
  },
  {
    title: 'Pelatihan & Go-Live',
    desc: 'Seluruh tenaga medis akan dilatih menggunakan dasbor. Sistem terpadu siap melayani pasien Anda pada hari pertama.',
    icon: ShieldCheck,
    color: 'text-emerald-500',
    bg: 'bg-emerald-100',
    ring: 'ring-emerald-50'
  }
];
</script>

<template>
  <section id="how-it-works" class="py-24 bg-slate-900 relative overflow-hidden text-white border-t border-slate-800">
      <!-- Decorative background lines/glow -->
      <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-5"></div>
      <div class="absolute left-1/2 top-0 -translate-x-1/2 w-full h-1/2 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-teal-900/40 via-transparent to-transparent"></div>
      
      <div class="container mx-auto px-4 max-w-7xl relative z-10">
        
        <div class="text-center mb-24 relative">
          <h2 class="text-3xl md:text-5xl lg:text-6xl font-extrabold mb-8 tracking-tighter italic uppercase drop-shadow-sm">
            Proses Digitalisasi <br/><span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-400 to-cyan-300">Sangat Mudah</span>
          </h2>
          <div class="w-24 h-1.5 bg-teal-500 mx-auto mb-8"></div>
          <p class="text-teal-100/70 text-lg md:text-xl max-w-2xl mx-auto leading-relaxed font-medium">
            Tidak butuh tim IT khusus. Operasional rumah sakit modern Anda difasilitasi penuh oleh tim kami dari awal hingga sistem siap digunakan.
          </p>
        </div>

        <div class="relative max-w-5xl mx-auto">
            <!-- Connecting Line -->
            <div class="hidden md:block absolute top-12 left-16 right-16 h-1 bg-gradient-to-r from-slate-800 via-teal-500 to-slate-800"></div>

            <div class="grid md:grid-cols-3 gap-12 md:gap-8 text-center relative z-10">
                <div v-for="(step, i) in steps" :key="i" class="flex flex-col items-center group cursor-default">
                    
                    <div :class="['w-24 h-24 rounded-none flex items-center justify-center mb-10 relative transition-transform duration-500 group-hover:scale-110 shadow-2xl border-2 border-slate-800 group-hover:border-teal-400 bg-slate-900', step.color]">
                        <!-- Square number badge -->
                        <span class="absolute -top-3 -right-3 w-8 h-8 rounded-none bg-teal-500 text-slate-900 flex items-center justify-center font-extrabold text-sm border-2 border-slate-900 shadow-md transform group-hover:-translate-y-1 transition-transform">
                          {{ i + 1 }}
                        </span>
                        <component :is="step.icon" class="w-10 h-10" />
                        
                        <!-- Glow effect -->
                        <div class="absolute inset-0 bg-teal-500/20 blur-xl rounded-none opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none"></div>
                    </div>
                    
                    <h4 class="text-xl md:text-2xl font-bold mb-4 uppercase tracking-wider text-slate-100 group-hover:text-teal-400 transition-colors">{{ step.title }}</h4>
                    <p class="text-slate-400 leading-relaxed font-medium text-base px-2 md:px-6">{{ step.desc }}</p>
                </div>
            </div>
        </div>
        
      </div>
  </section>
</template>
