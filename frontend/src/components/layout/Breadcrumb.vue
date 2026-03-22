<script setup>
import { ChevronRight, Home } from 'lucide-vue-next';

defineProps({
  items: {
    type: Array,
    required: true,
    // Example: [{ label: 'Dashboard', path: '/dashboard' }, { label: 'Manajemen Dokter' }]
  }
});
</script>

<template>
  <nav class="flex items-center space-x-2 text-sm text-slate-500 font-medium mb-4">
    <router-link to="/admin-hospital/dashboard" class="hover:text-teal-600 transition-colors flex items-center gap-1">
      <Home class="w-4 h-4" />
    </router-link>
    <div v-for="(item, index) in items" :key="index" class="flex items-center space-x-2">
      <ChevronRight class="w-4 h-4 text-slate-400" />
      <router-link v-if="item.path" :to="item.path" class="hover:text-teal-600 transition-colors">
        {{ item.label }}
      </router-link>
      <span v-else class="text-slate-800 font-bold">
        {{ item.label }}
      </span>
    </div>
  </nav>
</template>
