import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

type Listener = (event: { matches: boolean }) => void

function stubMatchMedia(initiallyDark: boolean) {
  let listener: Listener | null = null

  vi.stubGlobal(
    'matchMedia',
    vi.fn<(query: string) => unknown>(() => ({
      matches: initiallyDark,
      addEventListener: (_type: string, callback: Listener) => {
        listener = callback
      },
    })),
  )

  return { emit: (matches: boolean) => listener?.({ matches }) }
}

// Mỗi test cần một bản module mới vì trạng thái theme nằm ở cấp module.
async function loadTheme() {
  vi.resetModules()
  return import('../useTheme')
}

const isDarkClass = () => document.documentElement.classList.contains('dark')

beforeEach(() => {
  localStorage.clear()
  document.documentElement.classList.remove('dark')
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('theme', () => {
  it('follows the operating system when nothing is saved', async () => {
    stubMatchMedia(true)
    const { initTheme, useTheme } = await loadTheme()

    initTheme()

    expect(useTheme().theme.value).toBe('dark')
    expect(isDarkClass()).toBe(true)
  })

  it('lets a saved choice win and remembers toggles', async () => {
    stubMatchMedia(true)
    localStorage.setItem('minishop.theme', 'light')
    const { initTheme, useTheme } = await loadTheme()

    initTheme()
    const { theme, toggle } = useTheme()
    expect(theme.value).toBe('light')
    expect(isDarkClass()).toBe(false)

    toggle()

    expect(theme.value).toBe('dark')
    expect(isDarkClass()).toBe(true)
    expect(localStorage.getItem('minishop.theme')).toBe('dark')
  })

  it('tracks system changes only until the user makes a choice', async () => {
    const media = stubMatchMedia(false)
    const { initTheme, useTheme } = await loadTheme()

    initTheme()
    const { theme, toggle } = useTheme()

    media.emit(true)
    expect(theme.value).toBe('dark')

    toggle() // người dùng chọn sáng
    media.emit(true)
    expect(theme.value).toBe('light')
  })

  it('ignores an invalid saved value', async () => {
    stubMatchMedia(false)
    localStorage.setItem('minishop.theme', 'purple')
    const { initTheme, useTheme } = await loadTheme()

    initTheme()

    expect(useTheme().theme.value).toBe('light')
  })
})
