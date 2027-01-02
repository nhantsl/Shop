import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { session } from '@/lib/session'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'
import type { User } from '@/types/api'

const makeUser = (role: User['role']): User => ({
  id: 1,
  name: 'An',
  email: 'an@example.com',
  role,
  email_verified: true,
  created_at: '2026-01-01T00:00:00Z',
})

const tokens = { token_type: 'Bearer', access_token: 'a', expires_in: 900, refresh_token: 'r' }

async function signIn(role: User['role']) {
  const auth = useAuthStore()
  await auth.init() // khởi tạo xong (không có phiên cũ) rồi mới đăng nhập, tránh gọi refresh thật
  auth.setSession({ user: makeUser(role), tokens })
}

beforeEach(async () => {
  setActivePinia(createPinia())
  localStorage.clear()
  session.clear()
  await router.push('/')
})

describe('route guards', () => {
  it('redirects guests away from admin pages and remembers the target', async () => {
    await router.push('/admin')

    expect(router.currentRoute.value.name).toBe('login')
    expect(router.currentRoute.value.query.redirect).toBe('/admin')
  })

  it('keeps customers out of the admin area', async () => {
    await signIn('customer')

    await router.push('/admin')

    expect(router.currentRoute.value.name).toBe('home')
  })

  it('lets admins into the admin area', async () => {
    await signIn('admin')

    await router.push('/admin')

    expect(router.currentRoute.value.name).toBe('admin')
  })

  it('sends signed-in users away from the login page', async () => {
    await signIn('customer')

    await router.push('/login')

    expect(router.currentRoute.value.name).toBe('home')
  })

  it('never bounces signed-in users to another guest-only page', async () => {
    await signIn('customer')

    await router.push('/login?redirect=/register')

    expect(router.currentRoute.value.name).toBe('home')
  })
})
