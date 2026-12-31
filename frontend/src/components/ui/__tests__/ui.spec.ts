import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { ApiError } from '@/lib/api'
import BaseButton from '../BaseButton.vue'
import EmptyState from '../EmptyState.vue'
import ErrorState from '../ErrorState.vue'

describe('BaseButton', () => {
  it('blocks clicks and announces a busy state while loading', async () => {
    const onClick = vi.fn<() => void>()
    const wrapper = mount(BaseButton, {
      props: { loading: true },
      attrs: { onClick },
      slots: { default: 'Lưu' },
    })

    await wrapper.trigger('click')

    expect(wrapper.attributes('disabled')).toBeDefined()
    expect(wrapper.attributes('aria-busy')).toBe('true')
    expect(onClick).not.toHaveBeenCalled()
  })

  it('can render as another element for navigation buttons', () => {
    const wrapper = mount(BaseButton, {
      props: { as: 'a' },
      attrs: { href: '/' },
      slots: { default: 'Xem' },
    })

    expect(wrapper.element.tagName).toBe('A')
    expect(wrapper.attributes('type')).toBeUndefined()
  })
})

describe('ErrorState', () => {
  it('shows a friendly message and emits retry', async () => {
    const wrapper = mount(ErrorState, { props: { error: new ApiError(0, 'x') } })

    expect(wrapper.attributes('role')).toBe('alert')
    expect(wrapper.text()).toContain('Không thể kết nối')

    await wrapper.get('button').trigger('click')

    expect(wrapper.emitted('retry')).toHaveLength(1)
  })
})

describe('EmptyState', () => {
  it('renders the title, description and action slot', () => {
    const wrapper = mount(EmptyState, {
      props: { title: 'Chưa có sản phẩm', description: 'Bạn hãy quay lại sau nhé.' },
      slots: { default: '<button>Xóa bộ lọc</button>' },
    })

    expect(wrapper.text()).toContain('Chưa có sản phẩm')
    expect(wrapper.text()).toContain('Xóa bộ lọc')
  })
})
