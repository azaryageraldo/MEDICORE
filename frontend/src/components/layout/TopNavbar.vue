<script setup>
import { Bell, Search, Menu } from "lucide-vue-next";
import { Button } from "@/components/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { ref, onMounted, computed } from "vue";
import { useRouter } from "vue-router";
import api from "@/services/api";

const router = useRouter();
const user = ref({ name: 'Pengguna', email: '' });

onMounted(() => {
    const userData = localStorage.getItem('user');
    if (userData) {
        try {
            user.value = JSON.parse(userData);
        } catch(e) {}
    }
});

const getInitials = computed(() => {
    return user.value.name.substring(0, 2).toUpperCase();
});

const handleLogout = async () => {
    try {
        await api.post('/auth/logout');
    } catch (error) {
        console.error("Logout failed", error);
    } finally {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
        router.push('/login');
    }
};
</script>

<template>
  <header
    class="flex h-[80px] shrink-0 items-center gap-4 border-b border-slate-200 bg-white px-4 md:px-8 shadow-sm z-10"
  >
    <!-- Mobile Menu Toggle -->
    <Button variant="outline" size="icon" class="md:hidden rounded-none border-2 border-slate-200">
      <Menu class="h-5 w-5 text-slate-700" stroke-width="2.5" />
    </Button>

    <!-- Search Bar -->
    <div class="flex items-center gap-2 flex-1 md:max-w-xl">
      <div class="relative w-full">
        <Search class="absolute left-4 top-3 h-5 w-5 text-slate-400" stroke-width="2.5" />
        <input
          type="search"
          placeholder="Cari pasien, referensi, atau rekam medis..."
          class="flex h-11 w-full rounded-none border-2 border-slate-200 bg-slate-50 px-4 py-2 text-[14px] font-bold shadow-none transition-all placeholder:text-slate-400 focus-visible:outline-none focus-visible:border-teal-600 focus-visible:bg-white disabled:cursor-not-allowed disabled:opacity-50 pl-12 uppercase tracking-wide"
        />
      </div>
    </div>

    <!-- Actions (Right aligned) -->
    <div class="ml-auto flex items-center gap-5">
      <!-- Notifications -->
      <Button variant="outline" size="icon" class="relative rounded-none border-2 border-slate-200 h-11 w-11 hover:border-teal-600 hover:bg-slate-50 transition-colors">
        <Bell class="h-5 w-5 text-slate-700" stroke-width="2.5" />
        <span
          class="absolute top-2 right-2 h-2.5 w-2.5 rounded-none bg-rose-500 border-2 border-white"
        ></span>
      </Button>

      <!-- User Profile Dropdown -->
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button
            variant="outline"
            class="relative h-11 w-11 rounded-none border-2 border-slate-200 bg-slate-50 p-0 hover:border-teal-600 transition-colors"
          >
            <Avatar class="h-full w-full rounded-none">
              <AvatarImage src="" alt="User" class="rounded-none" />
              <AvatarFallback
                class="bg-slate-100 text-teal-700 font-extrabold font-sans rounded-none text-sm"
                >{{ getInitials }}</AvatarFallback
              >
            </Avatar>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-64 rounded-none border-2 border-slate-200 shadow-xl p-2 font-sans">
          <DropdownMenuLabel class="pb-3 pt-2">
            <div class="flex flex-col space-y-1.5 px-1">
              <p class="text-[13px] font-extrabold uppercase tracking-wider text-slate-800">
                {{ user.name }}
              </p>
              <p class="text-xs font-bold leading-none text-slate-400 uppercase tracking-widest">
                {{ user.email }}
              </p>
            </div>
          </DropdownMenuLabel>
          <DropdownMenuSeparator class="bg-slate-100 h-0.5" />
          <DropdownMenuItem class="rounded-none cursor-pointer font-bold text-slate-700 uppercase text-xs tracking-wider py-3 focus:bg-slate-50 focus:text-teal-600"> Profil Saya </DropdownMenuItem>
          <DropdownMenuItem class="rounded-none cursor-pointer font-bold text-slate-700 uppercase text-xs tracking-wider py-3 focus:bg-slate-50 focus:text-teal-600"> Pengaturan Akun </DropdownMenuItem>
          <DropdownMenuSeparator class="bg-slate-100 h-0.5" />
          <DropdownMenuItem @click="handleLogout" class="rounded-none text-rose-600 cursor-pointer font-bold uppercase text-xs tracking-wider py-3 focus:bg-rose-50 focus:text-rose-700">
            Keluar Sistem
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  </header>
</template>
