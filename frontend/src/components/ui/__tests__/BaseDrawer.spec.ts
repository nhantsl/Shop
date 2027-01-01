import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import { describe, expect, it } from 'vitest'
import BaseDrawer from '../BaseDrawer.vue'

describe('BaseDrawer', () => {
  it('renders an accessible dialog and asks to close from the close button', async () => {
    const wrapper = mount(BaseDrawer, {
      props: { open: true, title: 'Giỏ hàng' },
      slots: { default: '<p>Nội dung</p>' },
      attachTo: document.body,
    })
    await nextTick()

    const dialog = document.body.querySelector('[role="dialog"]')
    expect(dialog).not.toBeNull()
    expect(dialog?.textContent).toContain('Giỏ hàng')
    expect(dialog?.textContent).toContain('Nội dung')

    document.body.querySelector<HTMLButtonElement>('button[aria-label="Đóng"]')?.click()
    await nextTick()

    expect(wrapper.emitted('update:open')?.[0]).toEqual([false])
    wrapper.unmount()
  })
})
