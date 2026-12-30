const REFRESH_KEY = 'minishop.refresh_token'

let accessToken: string | null = null
const clearListeners = new Set<() => void>()

export const session = {
  getAccessToken: (): string | null => accessToken,

  getRefreshToken(): string | null {
    try {
      return localStorage.getItem(REFRESH_KEY)
    } catch {
      return null
    }
  },

  set(tokens: { access_token: string; refresh_token: string }): void {
    accessToken = tokens.access_token
    try {
      localStorage.setItem(REFRESH_KEY, tokens.refresh_token)
    } catch {
      /* trình duyệt chặn storage: phiên chỉ tồn tại trong bộ nhớ */
    }
  },

  clear(): void {
    accessToken = null
    try {
      localStorage.removeItem(REFRESH_KEY)
    } catch {
      /* bỏ qua */
    }
    clearListeners.forEach((listener) => listener())
  },

  onCleared(listener: () => void): () => void {
    clearListeners.add(listener)
    return () => clearListeners.delete(listener)
  },
}
