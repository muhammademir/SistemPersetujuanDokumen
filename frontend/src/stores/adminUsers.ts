import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/plugins/axios'
import type { AdminUserSummary, User, UserRole } from '@/types'

export const useAdminUsersStore = defineStore('adminUsers', () => {
  const users = ref<User[]>([])
  const summary = ref<AdminUserSummary>({
    total: 0,
    active: 0,
    inactive: 0,
    by_role: { pemohon: 0, penilai: 0, admin: 0 },
  })
  const pagination = ref({ current_page: 1, last_page: 1, total: 0 })
  const loading = ref(false)
  const saving = ref(false)

  async function fetchUsers(params?: Record<string, string | number>) {
    loading.value = true
    try {
      const response = await api.get('/admin/users', { params })
      const data = response.data
      users.value = data?.data ?? []
      if (data?.summary) {
        summary.value = data.summary
      }
      if (data?.meta) {
        pagination.value = {
          current_page: data.meta.current_page,
          last_page: data.meta.last_page,
          total: data.meta.total,
        }
      }
    } finally {
      loading.value = false
    }
  }

  async function createUser(payload: {
    name: string
    email: string
    password: string
    role: UserRole
    is_active: boolean
  }) {
    saving.value = true
    try {
      const response = await api.post('/admin/users', payload)
      return response.data?.data ?? response.data
    } finally {
      saving.value = false
    }
  }

  async function updateUser(
    id: number,
    payload: { name?: string; email?: string; role?: UserRole; is_active?: boolean }
  ) {
    saving.value = true
    try {
      const response = await api.patch(`/admin/users/${id}`, payload)
      return response.data?.data ?? response.data
    } finally {
      saving.value = false
    }
  }

  async function resetPassword(
    id: number,
    payload: { password: string; password_confirmation: string }
  ) {
    saving.value = true
    try {
      const response = await api.post(`/admin/users/${id}/reset-password`, payload)
      return response.data
    } finally {
      saving.value = false
    }
  }

  return {
    users,
    summary,
    pagination,
    loading,
    saving,
    fetchUsers,
    createUser,
    updateUser,
    resetPassword,
  }
})

