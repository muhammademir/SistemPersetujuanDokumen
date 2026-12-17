<template>
  <div class="w-full max-w-[420px] mx-auto font-['Plus_Jakarta_Sans',sans-serif]">
    <!-- Brand / Project Name Header -->
    <div class="text-center mb-7">
      <h1 class="text-3xl sm:text-[38px] font-extrabold text-[#0c192c] tracking-tight">
        DocuFlow
      </h1>
      <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1.5">
        Sistem Persetujuan & Verifikasi Dokumen
      </p>
    </div>

    <!-- Error Alert if any -->
    <Alert v-if="authStore.error" variant="destructive" class="mb-5 py-2.5 rounded-xl">
      <AlertDescription class="text-xs font-medium">
        {{ authStore.error }}
      </AlertDescription>
    </Alert>

    <!-- Form -->
    <form @submit.prevent="handleLogin" class="space-y-4">
      <!-- Email Field -->
      <div>
        <label for="email" class="block text-sm sm:text-base font-bold text-slate-900 mb-2">
          Email
        </label>
        <div
          class="flex items-center h-12 sm:h-13 px-4 rounded-xl border-2 transition-all duration-200 bg-white"
          :class="isEmailFocused ? 'border-[#e5a43b] ring-3 ring-[#e5a43b]/20 shadow-xs' : 'border-[#e5a43b] shadow-2xs'"
        >
          <!-- Mail Icon -->
          <Mail class="w-5 h-5 text-slate-800 shrink-0 stroke-[1.8]" />
          <!-- Vertical Divider -->
          <div class="h-6 w-[1.5px] bg-slate-300 mx-3 shrink-0"></div>
          <!-- Input -->
          <input
            id="email"
            v-model="form.email"
            type="email"
            placeholder="daniel21fisher@gmail.com"
            required
            autocomplete="email"
            @focus="isEmailFocused = true"
            @blur="isEmailFocused = false"
            class="w-full bg-transparent text-slate-900 font-medium placeholder:text-slate-400 placeholder:font-normal text-sm sm:text-base focus:outline-none"
          />
        </div>
      </div>

      <!-- Password Field -->
      <div>
        <label for="password" class="block text-sm sm:text-base font-bold text-slate-900 mb-2">
          Password
        </label>
        <div
          class="flex items-center h-12 sm:h-13 px-4 rounded-xl border-2 transition-all duration-200 bg-white"
          :class="isPasswordFocused ? 'border-slate-500 ring-3 ring-slate-200 shadow-xs' : 'border-slate-300 hover:border-slate-400 shadow-2xs'"
        >
          <!-- Password Visibility Toggle Button -->
          <button
            type="button"
            @click="showPassword = !showPassword"
            class="text-slate-700 hover:text-slate-950 transition-colors focus:outline-none shrink-0"
            tabindex="-1"
            :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
          >
            <EyeOff v-if="showPassword" class="w-5 h-5 stroke-[1.8]" />
            <Eye v-else class="w-5 h-5 stroke-[1.8]" />
          </button>
          <!-- Vertical Divider -->
          <div class="h-6 w-[1.5px] bg-slate-300 mx-3 shrink-0"></div>
          <!-- Input -->
          <input
            id="password"
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            placeholder="********"
            required
            autocomplete="current-password"
            @focus="isPasswordFocused = true"
            @blur="isPasswordFocused = false"
            class="w-full bg-transparent text-slate-900 font-medium placeholder:text-slate-400 placeholder:font-normal text-sm sm:text-base focus:outline-none tracking-wider"
          />
        </div>
      </div>

      <!-- Forgot Password Link -->
      <div class="flex justify-end pt-0.5">
        <a
          href="#"
          @click.prevent="handleForgotPassword"
          class="text-xs sm:text-sm font-semibold text-[#d48818] hover:text-[#b46d0a] hover:underline transition-colors"
        >
          Forgot Password?
        </a>
      </div>

      <!-- Submit / Log In Button -->
      <button
        type="submit"
        :disabled="authStore.loading"
        class="w-full h-12 sm:h-13 mt-4 rounded-xl bg-[#ff6565] hover:bg-[#fa5252] active:scale-[0.99] text-white font-bold text-base shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed"
      >
        <Loader2 v-if="authStore.loading" class="w-5 h-5 animate-spin" />
        <span v-else>Log In</span>
      </button>


      <!-- Sign Up Footer Link -->
      <div class="text-center text-xs sm:text-sm text-slate-700 font-semibold pt-6">
        Don't have an account?
        <router-link
          to="/register"
          class="font-bold underline text-slate-900 hover:text-black ml-1 transition-colors"
        >
          Sign Up here
        </router-link>
      </div>
    </form>

  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { toast } from 'vue-sonner'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Mail, Eye, EyeOff, Loader2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import type { LoginCredentials } from '@/types'

const authStore = useAuthStore()

const showPassword = ref(false)
const isEmailFocused = ref(false)
const isPasswordFocused = ref(false)

const form = reactive<LoginCredentials>({
  email: '',
  password: '',
})

function handleForgotPassword() {
  toast.info('Reset Kata Sandi', {
    description: 'Silakan hubungi administrator sistem untuk bantuan reset kata sandi akun Anda.',
  })
}

async function handleLogin() {
  try {
    await authStore.login(form)
  } catch {
    // Error is handled in authStore
  }
}
</script>
