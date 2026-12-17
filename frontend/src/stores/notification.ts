import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/plugins/axios'
import type { AppNotification } from '@/types'

export const useNotificationStore = defineStore('notification', () => {
  const items = ref<AppNotification[]>([])
  const unreadCount = ref(0)
  const loading = ref(false)

  async function fetchNotifications() {
    loading.value = true
    try {
      const response = await api.get('/notifications')
      items.value = response.data?.data ?? []
      unreadCount.value = response.data?.unread_count ?? 0
    } catch {
      // Ignore silent background polling errors
    } finally {
      loading.value = false
    }
  }

  async function markAsRead(id: string) {
    try {
      const response = await api.post(`/notifications/${id}/read`)
      const target = items.value.find(n => n.id === id)
      if (target && !target.read_at) {
        target.read_at = new Date().toISOString()
      }
      unreadCount.value = response.data?.unread_count ?? Math.max(0, unreadCount.value - 1)
    } catch {
      // Ignore
    }
  }

  async function markAllAsRead() {
    try {
      await api.post('/notifications/read-all')
      const now = new Date().toISOString()
      items.value = items.value.map(n => ({ ...n, read_at: n.read_at ?? now }))
      unreadCount.value = 0
    } catch {
      // Ignore
    }
  }

  return {
    items,
    unreadCount,
    loading,
    fetchNotifications,
    markAsRead,
    markAllAsRead,
  }
})

