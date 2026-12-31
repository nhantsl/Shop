import { computed, ref, watch } from 'vue'

export type Theme = 'light' | 'dark'

const STORAGE_KEY = 'minishop.theme'

function readSaved(): Theme | null {
  try {
    const value = localStorage.getItem(STORAGE_KEY)
    return value === 'light' || value === 'dark' ? value : null
  } catch {
    return null
  }
}

const saved = ref<Theme | null>(null)
const systemDark = ref(false)
const theme = computed<Theme>(() => saved.value ?? (systemDark.value ? 'dark' : 'light'))

let initialized = false

/** Gọi một lần trước khi mount app: đọc lựa chọn đã lưu, theo dõi hệ điều hành và áp class `dark`. */
export function initTheme(): void {
  if (initialized) return
  initialized = true

  saved.value = readSaved()

  const media = window.matchMedia?.('(prefers-color-scheme: dark)')
  systemDark.value = media?.matches ?? false
  media?.addEventListener('change', (event) => {
    systemDark.value = event.matches
  })

  // Đồng bộ giữa các tab.
  window.addEventListener('storage', (event) => {
    if (event.key === STORAGE_KEY) saved.value = readSaved()
  })

  watch(theme, (value) => document.documentElement.classList.toggle('dark', value === 'dark'), {
    immediate: true,
    flush: 'sync',
  })
}

export function useTheme() {
  function setTheme(value: Theme): void {
    saved.value = value
    try {
      localStorage.setItem(STORAGE_KEY, value)
    } catch {
      /* storage bị chặn: lựa chọn chỉ có hiệu lực trong phiên này */
    }
  }

  const toggle = () => setTheme(theme.value === 'dark' ? 'light' : 'dark')

  return { theme, isDark: computed(() => theme.value === 'dark'), setTheme, toggle }
}
