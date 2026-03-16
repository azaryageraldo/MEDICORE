<script setup>
import { MapPin, Phone, Mail, Instagram, Facebook, Linkedin, Twitter } from 'lucide-vue-next';
</script>

<template>
  <footer class="bg-slate-950 text-slate-300 py-20 border-t-4 border-slate-900 relative overflow-hidden">
    <!-- Decorative background elements -->
    <div class="absolute right-0 bottom-0 w-[600px] h-[600px] bg-teal-900/10 rounded-full blur-[100px] opacity-50 translate-y-1/2 translate-x-1/2 pointer-events-none"></div>

    <div class="container mx-auto px-4 max-w-7xl relative z-10">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-12 lg:gap-8 mb-20">
          
          <!-- Brand Column -->
          <div class="md:col-span-12 lg:col-span-4">
              <img src="/asset/logo.png" alt="Medicore Logo" class="h-12 md:h-16 w-auto brightness-0 invert opacity-90 hover:opacity-100 transition-opacity" />
            <p class="mb-10 text-slate-400 leading-relaxed text-base pr-4 font-medium">
              Sistem Informasi Manajemen Rumah Sakit (SIMRS) berbasis cloud modern yang dirancang khusus untuk meningkatkan utilitas operasional dan efisiensi tenaga medis di era digital.
            </p>
            <div class="flex items-center gap-4">
                <a href="#" class="w-12 h-12 rounded-none bg-slate-900 flex items-center justify-center text-slate-400 hover:bg-teal-500 hover:text-slate-900 transition-all duration-300 hover:-translate-y-1 shadow-lg border border-slate-800 hover:border-teal-500">
                  <Linkedin class="w-5 h-5" />
                </a>
                <a href="#" class="w-12 h-12 rounded-none bg-slate-900 flex items-center justify-center text-slate-400 hover:bg-teal-500 hover:text-slate-900 transition-all duration-300 hover:-translate-y-1 shadow-lg border border-slate-800 hover:border-teal-500">
                  <Instagram class="w-5 h-5" />
                </a>
                <a href="#" class="w-12 h-12 rounded-none bg-slate-900 flex items-center justify-center text-slate-400 hover:bg-teal-500 hover:text-slate-900 transition-all duration-300 hover:-translate-y-1 shadow-lg border border-slate-800 hover:border-teal-500">
                  <Twitter class="w-5 h-5" />
                </a>
                <a href="#" class="w-12 h-12 rounded-none bg-slate-900 flex items-center justify-center text-slate-400 hover:bg-teal-500 hover:text-slate-900 transition-all duration-300 hover:-translate-y-1 shadow-lg border border-slate-800 hover:border-teal-500">
                  <Facebook class="w-5 h-5" />
                </a>
            </div>
          </div>
          
          <!-- Links Column 1 -->
          <div class="md:col-span-4 lg:col-span-2 lg:col-start-6">
            <h5 class="text-white font-extrabold text-sm md:text-base mb-6 tracking-widest uppercase italic border-b-2 border-slate-800 pb-4 inline-block">Perusahaan</h5>
            <ul class="space-y-4 lg:mt-2">
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Tentang Kami</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Testimoni Klien</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Karir & Rekrutmen</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Pusat Media</a></li>
            </ul>
          </div>
          
          <!-- Links Column 2 -->
          <div class="md:col-span-4 lg:col-span-2">
            <h5 class="text-white font-extrabold text-sm md:text-base mb-6 tracking-widest uppercase italic border-b-2 border-slate-800 pb-4 inline-block">Produk</h5>
            <ul class="space-y-4 lg:mt-2">
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Fitur SIMRS</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Harga & Paket</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Bridging API BPJS</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-base font-medium flex items-center gap-3 group"><span class="w-2 h-2 bg-teal-500 rounded-none scale-0 group-hover:scale-100 transition-transform"></span> Dokumentasi IT</a></li>
            </ul>
          </div>

          <!-- Contact Column -->
          <div class="md:col-span-4 lg:col-span-3">
            <h5 class="text-white font-extrabold text-sm md:text-base mb-6 tracking-widest uppercase italic border-b-2 border-slate-800 pb-4 inline-block">Hubungi Kami</h5>
            <ul class="space-y-6 lg:mt-2">
              <li class="flex items-start gap-4">
                <div class="bg-slate-900 border border-slate-800 p-2 shrink-0">
                  <MapPin class="w-5 h-5 text-teal-400" />
                </div>
                <span class="text-base leading-relaxed font-medium">Jl. Jendral Sudirman Kav. 52-53, SCBD, Jakarta Selatan 12190</span>
              </li>
              <li class="flex items-center gap-4">
                <div class="bg-slate-900 border border-slate-800 p-2 shrink-0">
                  <Phone class="w-5 h-5 text-teal-400" />
                </div>
                <span class="text-base font-medium">+62 21 5550 1234</span>
              </li>
              <li class="flex items-center gap-4">
                <div class="bg-slate-900 border border-slate-800 p-2 shrink-0">
                  <Mail class="w-5 h-5 text-teal-400" />
                </div>
                <span class="text-base font-medium">hello@medicore.id</span>
              </li>
            </ul>
          </div>

      </div>
      
      <!-- Bottom Bar -->
      <div class="pt-8 border-t-2 border-slate-800 flex flex-col md:flex-row items-center justify-between gap-6 text-[14px] text-slate-500 font-bold uppercase tracking-wider">
          <p>&copy; 2026 Medicore Systems Inc.</p>
          <div class="flex items-center gap-8">
            <a href="#" class="hover:text-teal-400 transition-colors">Kebijakan Privasi</a>
            <a href="#" class="hover:text-teal-400 transition-colors">Syarat & Ketentuan</a>
          </div>
      </div>
    </div>
  </footer>
</template>
