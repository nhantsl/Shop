import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { createPinia } from 'pinia'
import { vi } from 'vitest'
import type { Plugin } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'

export const json = (status: number, body: unknown = {}) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

export function stubFetch(
  handler: (url: string, init?: RequestInit) => Response | Promise<Response>,
) {
  const fetchMock = vi.fn<typeof fetch>(async (input, init) => handler(String(input), init))
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
}

const stub = { render: () => null }

/** Router trong bộ nhớ (có sẵn các route hay dùng) cùng Pinia và Vue Query cho test component. */
export async function createTestApp(path: string) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: stub },
      { path: '/login', name: 'login', component: stub },
      { path: '/register', name: 'register', component: stub },
      { path: '/forgot-password', name: 'forgot-password', component: stub },
      { path: '/reset-password', name: 'reset-password', component: stub },
      { path: '/orders', name: 'orders', component: stub },
    ],
  })
  await router.push(path)
  await router.isReady()

  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const plugins: (Plugin | [Plugin, ...unknown[]])[] = [
    createPinia(),
    router,
    [VueQueryPlugin, { queryClient }],
  ]

  return { router, plugins }
}
