<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Button } from '@/components/ui/button';
import { Menu, X } from 'lucide-vue-next';

const isMobileMenuOpen = ref(false);
const router = useRouter();

const scrollTo = (id, event) => {
  if (event) event.preventDefault();
  isMobileMenuOpen.value = false;
  const element = document.getElementById(id);
  if (element) {
    const y = element.getBoundingClientRect().top + window.scrollY - 80;
    window.scrollTo({ top: y, behavior: 'smooth' });
  }
};
</script>

<template>
  <nav class="sticky top-0 z-50 w-full border-b border-slate-200/50 bg-white/90 backdrop-blur-lg">
    <div class="container mx-auto flex h-20 items-center justify-between px-4 md:px-8">
      <!-- Logo Target -->
      <div class="flex items-center cursor-pointer" @click="(e) => scrollTo('home', e)">
         <!-- Responsive logo: h-12 on mobile, h-16 (64px) max on desktop -->
        <img src="/asset/logo.png" alt="Medicore Logo" class="h-12 md:h-16 w-auto object-contain" />
      </div>
      
      <!-- Desktop Navigation -->
      <div class="hidden lg:flex gap-8 text-[15px] font-semibold text-slate-600">
        <a href="#home" @click="(e) => scrollTo('home', e)" class="hover:text-teal-600 transition-colors">Beranda</a>
        <a href="#features" @click="(e) => scrollTo('features', e)" class="hover:text-teal-600 transition-colors">Fitur</a>
        <a href="#how-it-works" @click="(e) => scrollTo('how-it-works', e)" class="hover:text-teal-600 transition-colors">Cara Kerja</a>
        <a href="#pricing" @click="(e) => scrollTo('pricing', e)" class="hover:text-teal-600 transition-colors">Harga</a>
        <a href="#faq" @click="(e) => scrollTo('faq', e)" class="hover:text-teal-600 transition-colors">FAQ</a>
      </div>
      
      <!-- CTA Buttons & Mobile Toggle -->
      <div class="flex items-center gap-3">
        <Button as-child variant="ghost" class="hidden sm:inline-flex text-teal-700 hover:text-teal-800 hover:bg-teal-50 font-semibold rounded-full px-5">
          <router-link to="/login">Masuk</router-link>
        </Button>
        <Button class="hidden md:inline-flex bg-teal-600 hover:bg-teal-700 text-white rounded-full font-semibold px-6 shadow-md shadow-teal-500/20">Coba Gratis</Button>
        
        <!-- Hamburger Icon -->
        <button @click="isMobileMenuOpen = !isMobileMenuOpen" class="lg:hidden p-2 text-slate-600 hover:text-teal-600 hover:bg-slate-100 rounded-lg transition-colors">
          <Menu v-if="!isMobileMenuOpen" class="w-7 h-7" />
          <X v-else class="w-7 h-7" />
        </button>
      </div>
    </div>

    <!-- Mobile Menu Overlay -->
    <div v-show="isMobileMenuOpen" class="lg:hidden absolute top-full left-0 w-full bg-white border-b border-slate-200 shadow-2xl py-4 px-6 flex flex-col gap-2 font-semibold text-slate-700">
        <a href="#home" @click="(e) => scrollTo('home', e)" class="block text-left text-[17px] py-3 hover:text-teal-600 border-b border-slate-100">Beranda</a>
        <a href="#features" @click="(e) => scrollTo('features', e)" class="block text-left text-[17px] py-3 hover:text-teal-600 border-b border-slate-100">Fitur</a>
        <a href="#how-it-works" @click="(e) => scrollTo('how-it-works', e)" class="block text-left text-[17px] py-3 hover:text-teal-600 border-b border-slate-100">Cara Kerja</a>
        <a href="#pricing" @click="(e) => scrollTo('pricing', e)" class="block text-left text-[17px] py-3 hover:text-teal-600 border-b border-slate-100">Harga</a>
        <a href="#faq" @click="(e) => scrollTo('faq', e)" class="block text-left text-[17px] py-3 hover:text-teal-600">FAQ</a>
        
        <div class="pt-4 flex flex-col gap-3 pb-2">
          <Button as-child variant="outline" class="w-full justify-center text-teal-700 border-teal-200 hover:bg-teal-50 h-12 text-[17px]">
            <router-link to="/login">Masuk Dashboard</router-link>
          </Button>
          <Button class="w-full justify-center bg-teal-600 hover:bg-teal-700 text-white h-12 text-[17px] shadow-lg shadow-teal-500/20">Coba Gratis</Button>
        </div>
    </div>
  </nav>
</template>
