<script setup>
import { Button } from '@/components/ui/button';

const scrollTo = (id, event) => {
  event.preventDefault();
  const element = document.getElementById(id);
  if (element) {
    const y = element.getBoundingClientRect().top + window.scrollY - 80;
    window.scrollTo({ top: y, behavior: 'smooth' });
  }
};
</script>

<template>
  <nav class="sticky top-0 z-50 w-full border-b border-slate-200/50 bg-white/80 backdrop-blur-lg">
    <div class="container mx-auto flex h-20 items-center justify-between px-4 md:px-8">
      <!-- Logo Target -->
      <div class="flex items-center cursor-pointer" @click="(e) => scrollTo('home', e)">
        <img src="/asset/logo.png" alt="Medicore Logo" class="h-25 md:h-30 w-auto object-contain" />
      </div>
      
      <!-- Desktop Navigation -->
      <div class="hidden md:flex gap-8 text-sm font-semibold text-slate-600">
        <a href="#home" @click="(e) => scrollTo('home', e)" class="hover:text-teal-600 transition-colors">Beranda</a>
        <a href="#features" @click="(e) => scrollTo('features', e)" class="hover:text-teal-600 transition-colors">Fitur</a>
        <a href="#how-it-works" @click="(e) => scrollTo('how-it-works', e)" class="hover:text-teal-600 transition-colors">Cara Kerja</a>
        <a href="#pricing" @click="(e) => scrollTo('pricing', e)" class="hover:text-teal-600 transition-colors">Harga</a>
        <a href="#faq" @click="(e) => scrollTo('faq', e)" class="hover:text-teal-600 transition-colors">FAQ</a>
      </div>
      
      <!-- CTA Buttons -->
      <div class="flex items-center gap-4">
        <router-link to="/dashboard">
          <Button variant="ghost" class="hidden sm:inline-flex text-teal-700 hover:text-teal-800 hover:bg-teal-50 font-semibold rounded-full px-6">Masuk</Button>
        </router-link>
        <Button class="bg-teal-600 hover:bg-teal-700 text-white rounded-full font-semibold px-6 shadow-md shadow-teal-500/20">Coba Gratis</Button>
      </div>
    </div>
  </nav>
</template>
