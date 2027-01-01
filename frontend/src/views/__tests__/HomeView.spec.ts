import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import type { Product } from '@/types/api'
import HomeView from '../HomeView.vue'

const json = (status: number, body: unknown = {}) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

const makeProduct = (id: number, overrides: Partial<Product> = {}): Product => ({
  id,
  name: `Sản phẩm ${id}`,
  slug: `san-pham-${id}`,
  description: null,
  price: 10000,
  stock: 50,
  in_stock: true,
  image_url: null,
  category: { id: 1, name: 'Soda', slug: 'soda' },
  brand: { id: 1, name: 'Cocacola', slug: 'cocacola' },
  ...overrides,
})

const page = (data: Product[], total = data.length) => ({
  data,
  links: {},
  meta: { current_page: 1, last_page: 1, per_page: 12, total },
})

const filters = {
  categories: [
    { id: 1, name: 'Soda', slug: 'soda', products_count: 2 },
    { id: 2, name: 'Tea', slug: 'tea', products_count: 1 },
  ],
  brands: [],
}

function stubApi(products: () => Response) {
  const fetchMock = vi.fn<typeof fetch>(async (input) => {
    const url = String(input)
    if (url.includes('/catalog/filters')) return json(200, filters)
    if (url.includes('/api/v1/products')) return products()
    return json(404)
  })
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
}

async function mountHome(path: string) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: { render: () => null } },
      { path: '/products/:slug', name: 'product', component: { render: () => null } },
    ],
  })
  await router.push(path)
  await router.isReady()

  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  const wrapper = mount(HomeView, {
    global: { plugins: [router, [VueQueryPlugin, { queryClient }]] },
  })
  await flushPromises()

  return { wrapper, router }
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('HomeView', () => {
  it('shows the hero, category tiles and products on the plain home page', async () => {
    stubApi(() => json(200, page([makeProduct(1), makeProduct(2)])))

    const { wrapper } = await mountHome('/')

    expect(wrapper.get('h1').text()).toContain('Chọn vị bạn thích')
    expect(wrapper.text()).toContain('Mua theo danh mục')
    expect(wrapper.findAll('article')).toHaveLength(2)
  })

  it('hides the intro and titles the results when searching', async () => {
    const fetchMock = stubApi(() => json(200, page([makeProduct(1)])))

    const { wrapper } = await mountHome('/?search=cola')

    expect(wrapper.get('h1').text()).toBe('Kết quả cho “cola”')
    expect(wrapper.text()).not.toContain('Mua theo danh mục')
    expect(fetchMock.mock.calls.some(([url]) => String(url).includes('search=cola'))).toBe(true)
  })

  it('explains an empty search and offers to clear it', async () => {
    stubApi(() => json(200, page([], 0)))

    const { wrapper, router } = await mountHome('/?search=zzz')

    expect(wrapper.text()).toContain('Không tìm thấy sản phẩm phù hợp')

    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(router.currentRoute.value.fullPath).toBe('/')
  })

  it('shows a retryable error', async () => {
    const fetchMock = stubApi(() => json(500, { message: 'boom' }))

    const { wrapper } = await mountHome('/')

    expect(wrapper.get('[role="alert"]').text()).toContain('Máy chủ đang gặp sự cố')

    await wrapper.get('[role="alert"] button').trigger('click')
    await flushPromises()

    const productCalls = fetchMock.mock.calls.filter(([url]) =>
      String(url).includes('/api/v1/products'),
    )
    expect(productCalls).toHaveLength(2)
  })
})
