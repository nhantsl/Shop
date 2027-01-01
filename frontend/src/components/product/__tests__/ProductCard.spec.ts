import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { formatPrice } from '@/lib/format'
import type { Product } from '@/types/api'
import ProductCard from '../ProductCard.vue'

const makeProduct = (overrides: Partial<Product> = {}): Product => ({
  id: 1,
  name: 'Cocacola',
  slug: 'cocacola',
  description: null,
  price: 10600,
  stock: 100,
  in_stock: true,
  image_url: '/images/products/1.jpg',
  category: { id: 1, name: 'Soda', slug: 'soda' },
  brand: { id: 1, name: 'Cocacola', slug: 'cocacola' },
  ...overrides,
})

function render(product: Product, props: Record<string, unknown> = {}) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: { render: () => null } },
      { path: '/products/:slug', name: 'product', component: { render: () => null } },
    ],
  })
  return mount(ProductCard, { props: { product, ...props }, global: { plugins: [router] } })
}

describe('ProductCard', () => {
  it('shows brand, name and formatted price, and links to the product page', () => {
    const wrapper = render(makeProduct())

    expect(wrapper.text()).toContain('Cocacola')
    expect(wrapper.text()).toContain(formatPrice(10600))
    expect(wrapper.get('a').attributes('href')).toBe('/products/cocacola')
    expect(wrapper.find('.bg-cat-soda').exists()).toBe(true)
  })

  it('flags sold-out and low-stock products but not well-stocked ones', () => {
    expect(render(makeProduct({ stock: 0, in_stock: false })).text()).toContain('Hết hàng')
    expect(render(makeProduct({ stock: 3 })).text()).toContain('Chỉ còn 3')

    const plenty = render(makeProduct({ stock: 6 })).text()
    expect(plenty).not.toContain('Hết hàng')
    expect(plenty).not.toContain('Chỉ còn')
  })

  it('falls back to a neutral tint for unknown categories', () => {
    const wrapper = render(makeProduct({ category: { id: 9, name: 'Mới', slug: 'moi' } }))

    expect(wrapper.find('.bg-gray-100').exists()).toBe(true)
  })

  it('renders the quick-add button only when enabled, and disables it when sold out', async () => {
    expect(render(makeProduct()).find('button').exists()).toBe(false)

    const wrapper = render(makeProduct(), { canAdd: true })
    await wrapper.get('button').trigger('click')
    expect(wrapper.emitted('add')).toHaveLength(1)

    const soldOut = render(makeProduct({ in_stock: false, stock: 0 }), { canAdd: true })
    expect(soldOut.get('button').attributes('disabled')).toBeDefined()
  })
})
