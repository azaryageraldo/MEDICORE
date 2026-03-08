<script setup>
import { MapPin, Phone, Mail, Instagram, Facebook, Linkedin, Twitter } from 'lucide-vue-next';
</script>

<template>
  <footer class="bg-slate-900 text-slate-300 py-16 border-t border-slate-800">
    <div class="container mx-auto px-4 max-w-6xl">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-12 lg:gap-8 mb-16">
          
          <!-- Brand Column -->
          <div class="md:col-span-5 lg:col-span-4">
            <div class="mb-6">
              <img src="/asset/logo.png" alt="Medicore Logo" class="h-32 w-auto brightness-0 invert opacity-90 hover:opacity-100 transition-opacity" />
            </div>
            <p class="mb-8 text-slate-400 leading-relaxed text-[15px] pr-4">
              Sistem Informasi Manajemen Rumah Sakit (SIMRS) berbasis cloud modern yang dirancang khusus untuk meningkatkan utilitas operasional dan efisiensi tenaga medis di era digital.
            </p>
            <div class="flex items-center gap-4">
                <a href="#" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-teal-600 hover:text-white transition-all duration-300 hover:scale-110 shadow-lg border border-slate-700">
                  <Linkedin class="w-4 h-4" />
                </a>
                <a href="#" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-teal-600 hover:text-white transition-all duration-300 hover:scale-110 shadow-lg border border-slate-700">
                  <Instagram class="w-4 h-4" />
                </a>
                <a href="#" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-teal-600 hover:text-white transition-all duration-300 hover:scale-110 shadow-lg border border-slate-700">
                  <Twitter class="w-4 h-4" />
                </a>
                <a href="#" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-teal-600 hover:text-white transition-all duration-300 hover:scale-110 shadow-lg border border-slate-700">
                  <Facebook class="w-4 h-4" />
                </a>
            </div>
          </div>
          
          <!-- Links Column 1 -->
          <div class="md:col-span-3 lg:col-span-2 lg:col-start-6">
            <h5 class="text-white font-bold text-lg mb-6 tracking-tight">Perusahaan</h5>
            <ul class="space-y-4">
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Tentang Kami</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Testimoni Klien</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Karir & Rekrutmen</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Pusat Media</a></li>
            </ul>
          </div>
          
          <!-- Links Column 2 -->
          <div class="md:col-span-4 lg:col-span-2">
            <h5 class="text-white font-bold text-lg mb-6 tracking-tight">Produk & Layanan</h5>
            <ul class="space-y-4">
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Fitur SIMRS</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Harga & Paket</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Bridging API BPJS</a></li>
              <li><a href="#" class="hover:text-teal-400 transition-colors text-[15px]">Dokumentasi IT</a></li>
            </ul>
          </div>

          <!-- Contact Column -->
          <div class="md:col-span-12 lg:col-span-3">
            <h5 class="text-white font-bold text-lg mb-6 tracking-tight">Hubungi Kami</h5>
            <ul class="space-y-5">
              <li class="flex items-start gap-3">
                <MapPin class="w-5 h-5 text-teal-500 shrink-0 mt-0.5" />
                <span class="text-[15px] leading-relaxed relative -top-0.5">Jl. Jendral Sudirman Kav. 52-53, SCBD, Jakarta Selatan 12190</span>
              </li>
              <li class="flex items-center gap-3">
                <Phone class="w-5 h-5 text-teal-500 shrink-0" />
                <span class="text-[15px]">+62 21 5550 1234</span>
              </li>
              <li class="flex items-center gap-3">
                <Mail class="w-5 h-5 text-teal-500 shrink-0" />
                <span class="text-[15px]">hello@medicore.id</span>
              </li>
            </ul>
          </div>

      </div>
      
      <!-- Bottom Bar -->
      <div class="pt-8 border-t border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4 text-[14px] text-slate-500 mt-2">
          <p>&copy; 2026 Medicore Systems Inc. Seluruh hak cipta dilindungi.</p>
          <div class="flex items-center gap-6">
            <a href="#" class="hover:text-slate-300 transition-colors">Kebijakan Privasi</a>
            <a href="#" class="hover:text-slate-300 transition-colors">Syarat & Ketentuan</a>
          </div>
      </div>
    </div>
  </footer>
</template>
