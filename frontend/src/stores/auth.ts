import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/plugins/axios'
import type { User, UserRole, LoginCredentials, RegisterData } from '@/types'
import router from '@/router'

const API_ORIGIN = import.meta.env.VITE_API_ORIGIN
  || (import.meta.env.VITE_API_BASE_URL
    ? new URL(import.meta.env.VITE_API_BASE_URL).origin
    : 'http://localhost:8000')

export function dashboardPathForRole(role?: UserRole | string | null): string {
  if (role === 'admin') return '/admin/dashboard'
  if (role === 'penilai') return '/penilai/dashboard'
  return '/pemohon/dashboard'
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)
  const isReady = ref(false)

  const isAuthenticated = computed(() => !!user.value)
  const isPemohon = computed(() => user.value?.role === 'pemohon')
  const isPenilai = computed(() => user.value?.role === 'penilai')
  const isAdmin = computed(() => user.value?.role === 'admin')
  const userRole = computed(() => user.value?.role ?? null)
  const userName = computed(() => user.value?.name ?? '')
  const userInitials = computed(() => {
    if (!user.value?.name) return '??'
    const parts = user.value.name.trim().split(/\s+/)
    return parts.length >= 2
      ? (parts[0][0] + parts[1][0]).toUpperCase()
      : parts[0].substring(0, 2).toUpperCase()
  })

  function extractUser(data: any): User {
    const raw = data?.user?.data ?? data?.user ?? data?.data ?? data
    const resolvedRole = raw.role
      ?? (Array.isArray(raw.roles) && raw.roles[0]?.name ? raw.roles[0].name : raw.roles?.[0])
      ?? null
    return {
      id: raw.id,
      name: raw.name,
      email: raw.email,
      role: resolvedRole,
      roles: raw.roles ?? [],
      is_active: raw.is_active,
      created_at: raw.created_at,
    }
  }

  async function ensureCsrfCookie() {
    await api.get('/sanctum/csrf-cookie', {
      baseURL: API_ORIGIN,
    })
  }

  async function initAuth() {
    try {
      const response = await api.get('/me')
      user.value = extractUser(response.data)
    } catch {
      user.value = null
    } finally {
      isReady.value = true
    }
  }

  async function login(credentials: LoginCredentials) {
    loading.value = true
    error.value = null
    try {
      await ensureCsrfCookie()
      const loginRes = await api.post('/login', credentials)
      if (loginRes.data?.user) {
        user.value = extractUser(loginRes.data)
      } else {
        const response = await api.get('/me')
        user.value = extractUser(response.data)
      }

      await router.push(dashboardPathForRole(user.value?.role))
    } catch (err: any) {
      error.value = err.response?.data?.message
        ?? err.response?.data?.errors?.email?.[0]
        ?? 'Login gagal. Periksa email dan kata sandi Anda.'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function register(data: RegisterData) {
    loading.value = true
    error.value = null
    try {
      await ensureCsrfCookie()
      const regRes = await api.post('/register', data)
      if (regRes.data?.user) {
        user.value = extractUser(regRes.data)
      } else {
        const response = await api.get('/me')
        user.value = extractUser(response.data)
      }

      await router.push(dashboardPathForRole(user.value?.role))
    } catch (err: any) {
      const fieldErrors = err.response?.data?.errors
      const firstFieldError = fieldErrors
        ? (Object.values(fieldErrors).flat()[0] as string | undefined)
        : undefined
      error.value = firstFieldError
        ?? err.response?.data?.message
        ?? 'Registrasi gagal. Silakan coba lagi.'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function updateProfile(name: string) {
    const response = await api.put('/profile', { name })
    user.value = extractUser(response.data)
    return user.value
  }

  async function updatePassword(payload: {
    current_password: string
    password: string
    password_confirmation: string
  }) {
    const response = await api.put('/profile/password', payload)
    return response.data
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch {
      // Ignore logout API errors
    } finally {
      user.value = null
      await router.push('/login')
    }
  }

  function clearError() {
    error.value = null
  }

  return {
    user,
    loading,
    error,
    isReady,
    isAuthenticated,
    isPemohon,
    isPenilai,
    isAdmin,
    userRole,
    userName,
    userInitials,
    initAuth,
    login,
    register,
    updateProfile,
    updatePassword,
    logout,
    clearError,
  }
})
