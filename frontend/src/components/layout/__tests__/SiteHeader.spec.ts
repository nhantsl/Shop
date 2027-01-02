import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import SiteHeader from '../SiteHeader.vue'

const json = (status: number, body: unknown = {}) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('SiteHeader', () => {
  it('lists categories from the API and never loads the cart for guests', async () => {
    const fetchMock = vi.fn<typeof fetch>(async (input) =>
      String(input).endsWith('/catalog/filters')
        ? json(200, {
            categories: [
              { id: 1, name: 'Soda', slug: 'soda' },
              { id: 2, name: 'Tea', slug: 'tea' },
            ],
            brands: [],
          })
        : json(404),
    )
    vi.stubGlobal('fetch', fetchMock)

    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/', name: 'home', component: { render: () => null } },
        { path: '/login', name: 'login', component: { render: () => null } },
        { path: '/admin', name: 'admin', component: { render: () => null } },
        { path: '/register', name: 'register', component: { render: () => null } },
      ],
    })
    await router.push('/')
    await router.isReady()

    const wrapper = mount(SiteHeader, {
      global: {
        plugins: [
          createPinia(),
          router,
          [
            VueQueryPlugin,
            { queryClient: new QueryClient({ defaultOptions: { queries: { retry: false } } }) },
          ],
        ],
      },
    })
    await flushPromises()

    expect(wrapper.text()).toContain('Soda')
    expect(wrapper.text()).toContain('Tea')
    expect(wrapper.text()).toContain('Đăng nhập')
    expect(fetchMock.mock.calls.map(([url]) => String(url))).not.toContain('/api/v1/cart')
  })
})
