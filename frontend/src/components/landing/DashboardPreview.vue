<script setup>
// No imports needed for this redesigned pure CSS UI frame
</script>

<template>
  <section class="container mx-auto px-4 -mt-20 md:-mt-32 relative z-20 mb-20 cursor-pointer group">
    <div class="max-w-6xl mx-auto rounded-t-xl md:rounded-t-2xl border border-slate-200/50 bg-white p-2 md:p-3 shadow-[0_20px_50px_-12px_rgba(0,0,0,0.3)] transition-transform duration-700 hover:-translate-y-2">
      <!-- Browser Top Bar -->
      <div class="flex items-center justify-between pb-3 pl-2 pr-4 pt-1">
        <div class="flex gap-2">
          <div class="w-3 h-3 md:w-3.5 md:h-3.5 rounded-full bg-rose-400"></div>
          <div class="w-3 h-3 md:w-3.5 md:h-3.5 rounded-full bg-amber-400"></div>
          <div class="w-3 h-3 md:w-3.5 md:h-3.5 rounded-full bg-emerald-400"></div>
        </div>
        <div class="bg-slate-100 text-slate-400 text-[10px] md:text-xs px-4 md:px-32 py-1 rounded-sm font-mono tracking-wider flex items-center justify-center border border-slate-200/50 shadow-inner">
          <svg xmlns="http://www.w3.org/2000/学/svg" class="h-3 w-3 mr-1.5 inline-block opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
          medicore.system/dashboard
        </div>
        <div class="w-10"></div> <!-- Spacer -->
      </div>
      <!-- Editor / Window Body -->
      <div class="rounded-sm md:rounded overflow-hidden shadow-inner border border-slate-200 bg-slate-50 flex items-center justify-center relative aspect-[14/9] lg:aspect-[16/9] w-full">
        <!-- Dashboard Image Inside -->
        <img src="/asset/dashboard_mockup.png" alt="HospitaSys Dashboard UI" class="w-full h-full object-cover object-top transition-transform duration-[3s] ease-out group-hover:scale-105" />
        
        <!-- Subtle reflective glare overlay -->
        <div class="absolute inset-0 bg-gradient-to-br from-white/10 to-transparent pointer-events-none z-10"></div>
      </div>
    </div>
  </section>
</template>
