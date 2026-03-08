<script setup>
import { CheckCircle2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';

defineProps({
  isLoading: {
    type: Boolean,
    default: true
  },
  pricing: {
    type: Object,
    default: () => ({})
  }
});
</script>

<template>
  <section id="pricing" class="py-24 bg-slate-50 relative">
    <div class="container mx-auto px-4 max-w-5xl relative z-10">
      <div class="text-center mb-16">
        <h2 class="text-3xl md:text-5xl font-extrabold text-slate-900 mb-6 tracking-tight">Harga Transparan</h2>
        <p class="text-lg md:text-xl text-slate-600 max-w-2xl mx-auto">Tidak ada batasan akses atau modul yang dikunci. Satu investasi untuk digitalisasi total fasilitas kesehatan Anda.</p>
      </div>

      <div v-if="!isLoading" class="bg-white rounded-3xl p-8 md:p-14 shadow-2xl shadow-teal-900/5 ring-1 ring-slate-200/50 relative overflow-hidden transform transition-transform hover:-translate-y-1 duration-300">
          
          <!-- Badge from Dynamic DB -->
          <div class="absolute top-8 right-8" v-if="pricing.badge">
            <span class="bg-amber-100/80 backdrop-blur text-amber-700 text-xs font-bold uppercase tracking-widest py-1.5 px-4 rounded-full border border-amber-200">
              {{ pricing.badge }}
            </span>
          </div>
          
          <div class="max-w-xl">
            <!-- Package Name from DB -->
            <h3 class="text-3xl font-extrabold text-slate-900 mb-3">{{ pricing.name || 'Medicore Premium' }}</h3>
            <!-- Description from DB -->
            <p class="text-slate-500 text-lg mb-10">{{ pricing.description || 'Mencakup seluruh fitur dan pelayanan maksimal.' }}</p>
            
            <div class="mb-12 flex items-baseline gap-2">
              <span class="text-6xl font-black text-slate-900 tracking-tighter">
                Rp {{ pricing.price ? parseInt(pricing.price).toLocaleString('id-ID') : '0' }}
              </span>
              <span class="text-xl text-slate-500 font-semibold lowercase">/ {{ pricing.period || 'bulan' }}</span>
            </div>
          </div>
          
          <!-- Features list (2 Columns layout mimicking the screenshot) -->
          <div class="grid md:grid-cols-2 gap-y-6 gap-x-12 mb-12">
            <div v-for="(feature, index) in (pricing.features || [])" :key="index" class="flex items-center gap-4">
              <div class="w-6 h-6 rounded-full bg-teal-50 flex items-center justify-center text-teal-500 shrink-0 border border-teal-100">
                <CheckCircle2 class="w-4 h-4" />
              </div>
              <span class="text-slate-700 font-medium text-[16px]">{{ feature }}</span>
            </div>
          </div>
          
          <Button class="w-full md:w-auto md:px-12 bg-teal-600 hover:bg-teal-700 text-white text-lg py-7 rounded-2xl shadow-xl shadow-teal-600/20 font-bold tracking-wide">
            Mulai Berlangganan Sekarang
          </Button>
      </div>

      <!-- Loading skeleton -->
      <div v-else class="h-96 flex items-center justify-center bg-white rounded-3xl shadow-xl border border-slate-100">
        <div class="animate-pulse flex flex-col items-center">
          <div class="h-10 w-48 bg-slate-200 rounded-full mb-6"></div>
          <div class="h-16 w-64 bg-slate-200 rounded-lg mb-12"></div>
          <div class="grid grid-cols-2 gap-6 w-full max-w-2xl">
              <div class="h-5 bg-slate-200 rounded w-full" v-for="i in 8" :key="i"></div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
