<script setup>
import { Activity } from 'lucide-vue-next';
</script>

<template>
  <section class="container mx-auto px-4 -mt-20 relative z-10 mb-24">
    <div class="rounded-xl border border-slate-200 bg-white/50 p-2 md:p-4 shadow-2xl backdrop-blur-sm max-w-5xl mx-auto ring-1 ring-slate-200/50">
      <div class="rounded-lg bg-slate-100 overflow-hidden border border-slate-200 shadow-inner min-h-[400px] flex items-center justify-center relative bg-[url('https://images.unsplash.com/photo-1551076805-e18690c5e561?q=80&w=2600&auto=format&fit=crop')] bg-cover bg-center">
            <div class="absolute inset-0 bg-teal-900/60 mix-blend-multiply backdrop-blur-[2px]"></div>
            <div class="relative z-10 text-white text-center">
                <Activity class="w-16 h-16 mx-auto mb-4 opacity-80" />
                <h3 class="text-2xl font-bold tracking-tight">HospitaSys Dashboard UI</h3>
                <p class="mt-2 text-teal-100">Modern, Clean, and Data-Driven</p>
            </div>
      </div>
    </div>
  </section>
</template>
