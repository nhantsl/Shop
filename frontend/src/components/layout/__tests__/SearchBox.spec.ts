import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import SearchBox from '../SearchBox.vue'

async function setup(path: string) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/', name: 'home', component: { render: () => null } }],
  })
  await router.push(path)
  await router.isReady()
  const wrapper = mount(SearchBox, { global: { plugins: [router] } })
  return { router, wrapper }
}

describe('SearchBox', () => {
  it('navigates home with a trimmed search term', async () => {
    const { router, wrapper } = await setup('/')

    await wrapper.get('input').setValue('  cola ')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(router.currentRoute.value.query.search).toBe('cola')
  })

  it('starts from the current query and can clear it', async () => {
    const { router, wrapper } = await setup('/?search=tea')

    expect(wrapper.get<HTMLInputElement>('input').element.value).toBe('tea')

    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(router.currentRoute.value.query.search).toBeUndefined()
  })
})
