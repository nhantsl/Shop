import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { api, refreshTokens } from '@/lib/api'
import { session } from '@/lib/session'
import type { Tokens, User } from '@/types/api'

interface AuthPayload {
  user: User
  tokens: Tokens
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const ready = ref(false)

  const isAuthenticated = computed(() => user.value !== null)
  const isAdmin = computed(() => user.value?.role === 'admin')

  // Phiên bị thu hồi (refresh thất bại, đăng xuất) thì xóa người dùng.
  session.onCleared(() => {
    user.value = null
  })

  /** Khôi phục phiên khi mở trang: có refresh token thì đổi lấy access token rồi lấy thông tin user. */
  async function init(): Promise<void> {
    if (ready.value) return

    try {
      if (session.getRefreshToken() && (await refreshTokens())) {
        user.value = (await api<{ data: User }>('/auth/me')).data
      }
    } catch {
      /* lỗi mạng: coi như chưa đăng nhập, không làm mất refresh token */
    } finally {
      ready.value = true
    }
  }

  function setSession(payload: { user: User; tokens: Tokens }): void {
    session.set(payload.tokens)
    user.value = payload.user
  }

  async function login(email: string, password: string): Promise<void> {
    setSession(
      await api<AuthPayload>('/auth/login', {
        method: 'POST',
        body: { email, password },
        auth: false,
      }),
    )
  }

  async function register(input: { name: string; email: string; password: string }): Promise<void> {
    setSession(
      await api<AuthPayload>('/auth/register', { method: 'POST', body: input, auth: false }),
    )
  }

  async function logout(): Promise<void> {
    try {
      await api('/auth/logout', { method: 'POST' })
    } catch {
      /* vẫn đăng xuất phía client */
    }
    session.clear()
  }

  return { user, ready, isAuthenticated, isAdmin, init, setSession, login, register, logout }
})
