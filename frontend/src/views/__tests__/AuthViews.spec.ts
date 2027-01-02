import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { Component } from 'vue'
import { createTestApp, json, stubFetch } from '@/__tests__/helpers'
import { session } from '@/lib/session'
import ForgotPasswordView from '../ForgotPasswordView.vue'
import LoginView from '../LoginView.vue'
import RegisterView from '../RegisterView.vue'
import ResetPasswordView from '../ResetPasswordView.vue'

const user = {
  id: 1,
  name: 'An',
  email: 'an@example.com',
  role: 'customer',
  email_verified: false,
  created_at: '2027-01-01T00:00:00Z',
}
const tokens = {
  token_type: 'Bearer',
  access_token: 'access',
  expires_in: 900,
  refresh_token: 'r'.repeat(64),
}

async function mountView(view: Component, path: string) {
  const app = await createTestApp(path)
  const wrapper = mount(view, { global: { plugins: app.plugins } })
  return { router: app.router, wrapper }
}

async function submit(wrapper: Awaited<ReturnType<typeof mountView>>['wrapper']) {
  await wrapper.get('form').trigger('submit')
  await flushPromises()
}

beforeEach(() => {
  localStorage.clear()
  session.clear()
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('LoginView', () => {
  it('validates before calling the API', async () => {
    const fetchMock = stubFetch(() => json(200))
    const { wrapper } = await mountView(LoginView, '/login')

    await submit(wrapper)

    expect(wrapper.text()).toContain('Vui lòng nhập email.')
    expect(wrapper.text()).toContain('Vui lòng nhập mật khẩu.')
    expect(wrapper.get('input[type="email"]').attributes('aria-invalid')).toBe('true')
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('shows the server message when the credentials are wrong', async () => {
    stubFetch(() => json(401, { message: 'Email hoặc mật khẩu không đúng.' }))
    const { wrapper } = await mountView(LoginView, '/login')

    await wrapper.get('input[type="email"]').setValue('an@example.com')
    await wrapper.get('input[autocomplete="current-password"]').setValue('Sai-mat-khau1')
    await submit(wrapper)

    expect(wrapper.get('[role="alert"]').text()).toContain('Email hoặc mật khẩu không đúng.')
    expect(session.getRefreshToken()).toBeNull()
  })

  it('signs in and goes back to the page the user came from', async () => {
    const fetchMock = stubFetch(() => json(200, { user, tokens }))
    const { wrapper, router } = await mountView(LoginView, '/login?redirect=/orders')

    await wrapper.get('input[type="email"]').setValue('An@Example.com')
    await wrapper.get('input[autocomplete="current-password"]').setValue('Password123')
    await submit(wrapper)

    expect(router.currentRoute.value.fullPath).toBe('/orders')
    expect(session.getRefreshToken()).toBe(tokens.refresh_token)
    expect(JSON.parse(String(fetchMock.mock.calls[0]?.[1]?.body))).toEqual({
      email: 'an@example.com',
      password: 'Password123',
    })
  })

  it('ignores an unsafe redirect target', async () => {
    stubFetch(() => json(200, { user, tokens }))
    const { wrapper, router } = await mountView(LoginView, '/login?redirect=//evil.com')

    await wrapper.get('input[type="email"]').setValue('an@example.com')
    await wrapper.get('input[autocomplete="current-password"]').setValue('Password123')
    await submit(wrapper)

    expect(router.currentRoute.value.fullPath).toBe('/')
  })
})

describe('RegisterView', () => {
  it('checks the password rules before calling the API', async () => {
    const fetchMock = stubFetch(() => json(201))
    const { wrapper } = await mountView(RegisterView, '/register')

    await wrapper.get('input[autocomplete="name"]').setValue('An')
    await wrapper.get('input[type="email"]').setValue('an@example.com')
    await wrapper.get('input[autocomplete="new-password"]').setValue('abcdefgh')
    await submit(wrapper)

    expect(wrapper.text()).toContain('Mật khẩu cần có cả chữ và số.')
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('shows server validation errors under the right field', async () => {
    stubFetch(() => json(422, { message: 'x', errors: { email: ['Email đã được sử dụng.'] } }))
    const { wrapper } = await mountView(RegisterView, '/register')

    await wrapper.get('input[autocomplete="name"]').setValue('An')
    await wrapper.get('input[type="email"]').setValue('an@example.com')
    await wrapper.get('input[autocomplete="new-password"]').setValue('Password123')
    await submit(wrapper)

    expect(wrapper.text()).toContain('Email đã được sử dụng.')
    expect(wrapper.get('input[type="email"]').attributes('aria-invalid')).toBe('true')
    expect(session.getRefreshToken()).toBeNull()
  })

  it('registers, signs in and leaves the page', async () => {
    stubFetch(() => json(201, { user, tokens }))
    const { wrapper, router } = await mountView(RegisterView, '/register')

    await wrapper.get('input[autocomplete="name"]').setValue('An')
    await wrapper.get('input[type="email"]').setValue('an@example.com')
    await wrapper.get('input[autocomplete="new-password"]').setValue('Password123')
    await submit(wrapper)

    expect(router.currentRoute.value.fullPath).toBe('/')
    expect(session.getRefreshToken()).toBe(tokens.refresh_token)
  })
})

describe('ForgotPasswordView', () => {
  it('shows a neutral confirmation after sending', async () => {
    stubFetch(() => json(200, { message: 'ok' }))
    const { wrapper } = await mountView(ForgotPasswordView, '/forgot-password')

    await wrapper.get('input[type="email"]').setValue('an@example.com')
    await submit(wrapper)

    expect(wrapper.text()).toContain('Nếu email tồn tại')
    expect(wrapper.find('form').exists()).toBe(false)
  })
})

describe('ResetPasswordView', () => {
  it('explains a link that is missing its token', async () => {
    const { wrapper } = await mountView(ResetPasswordView, '/reset-password')

    expect(wrapper.text()).toContain('Liên kết đặt lại mật khẩu không hợp lệ')
    expect(wrapper.find('form').exists()).toBe(false)
  })

  it('resets the password and sends the user to the login page', async () => {
    const fetchMock = stubFetch(() => json(200, { message: 'ok' }))
    const { wrapper, router } = await mountView(
      ResetPasswordView,
      '/reset-password?token=abc&email=an%40example.com',
    )

    await wrapper.get('input[autocomplete="new-password"]').setValue('MatKhauMoi1')
    await submit(wrapper)

    expect(router.currentRoute.value.fullPath).toBe('/login?reset=1')
    expect(JSON.parse(String(fetchMock.mock.calls[0]?.[1]?.body))).toEqual({
      token: 'abc',
      email: 'an@example.com',
      password: 'MatKhauMoi1',
    })
  })

  it('shows an expired or used link as a form-level alert', async () => {
    stubFetch(() =>
      json(422, {
        message: 'x',
        errors: { email: ['Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.'] },
      }),
    )
    const { wrapper } = await mountView(
      ResetPasswordView,
      '/reset-password?token=abc&email=an%40example.com',
    )

    await wrapper.get('input[autocomplete="new-password"]').setValue('MatKhauMoi1')
    await submit(wrapper)

    expect(wrapper.get('[role="alert"]').text()).toContain('đã hết hạn')
  })
})
