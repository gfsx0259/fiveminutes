import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api, apiPost } from '@/api'

export interface ServerNotice {
  id: string
  kind: string
  title: string
  body: string
  path: string
  at: number
  readAt: number | null
}

interface NoticePayload {
  items: ServerNotice[]
  unread: number
}

export const useNoticeStore = defineStore('notices', () => {
  const items = ref<ServerNotice[]>([])
  const unread = ref(0)

  async function load(): Promise<void> {
    try {
      const response = await api('/notifications')
      if (!response.ok) {
        return
      }
      apply(await response.json() as NoticePayload)
    } catch {
      return
    }
  }

  async function markRead(ids?: string[]): Promise<void> {
    try {
      apply(await apiPost<NoticePayload>('/notifications/read', ids ? { ids } : {}))
    } catch {
      return
    }
  }

  function apply(payload: NoticePayload): void {
    items.value = payload.items
    unread.value = payload.unread
  }

  return { items, unread, load, markRead }
})
