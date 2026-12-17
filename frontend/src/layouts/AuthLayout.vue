<template>
  <div class="min-h-screen w-full bg-slate-50/50 sm:bg-white flex flex-col justify-between font-['Plus_Jakarta_Sans',sans-serif]">
    <!-- Top Header -->
    <header class="w-full px-6 sm:px-10 py-5 flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-[#ff6565] to-[#f43f5e] text-white flex items-center justify-center font-bold shadow-xs">
          <FileCheck class="w-4.5 h-4.5 stroke-[2.2]" />
        </div>
        <span class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">
          DocuFlow
        </span>
      </div>
    </header>

    <!-- Main Content (Centered) -->
    <main class="flex-1 flex items-center justify-center px-4 py-6 sm:py-10">
      <div class="w-full max-w-[420px] bg-white sm:p-0 p-6 rounded-2xl shadow-sm sm:shadow-none border border-slate-100 sm:border-none">
        <router-view v-slot="{ Component }">
          <transition name="page" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </div>
    </main>

    <!-- Subtle Footer -->
    <footer class="py-4 text-center text-xs text-slate-400 font-medium">
      &copy; {{ currentYear }} DocuFlow — Sistem Persetujuan Dokumen Digital
    </footer>
  </div>
</template>

<script setup lang="ts">
import { FileCheck } from 'lucide-vue-next'

const currentYear = new Date().getFullYear()
</script>
