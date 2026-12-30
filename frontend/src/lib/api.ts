import { session } from './session'

const BASE = '/api/v1'

export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
    public errors: Record<string, string[]> = {},
    public retryAfter: number | null = null,
  ) {
    super(message)
    this.name = 'ApiError'
  }
}

interface RequestOptions {
  method?: string
  body?: unknown
  query?: Record<string, unknown>
  /** false: không gắn token và không tự refresh (đăng nhập, đăng ký, refresh). */
  auth?: boolean
  signal?: AbortSignal
}

function buildQuery(query?: Record<string, unknown>): string {
  if (!query) return ''
  const params = new URLSearchParams()
  for (const [key, value] of Object.entries(query)) {
    if (value === undefined || value === null || value === '') continue
    if (Array.isArray(value)) value.forEach((item) => params.append(`${key}[]`, String(item)))
    else params.append(key, String(value))
  }
  const text = params.toString()
  return text ? `?${text}` : ''
}

function send(path: string, options: RequestOptions): Promise<Response> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (options.body !== undefined) headers['Content-Type'] = 'application/json'

  const token = options.auth === false ? null : session.getAccessToken()
  if (token) headers.Authorization = `Bearer ${token}`

  return fetch(BASE + path + buildQuery(options.query), {
    method: options.method ?? 'GET',
    headers,
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
    signal: options.signal,
  })
}

async function parse<T>(response: Response): Promise<T> {
  if (response.status === 204) return undefined as T

  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  let data: any = null
  try {
    data = await response.json()
  } catch {
    /* phản hồi không phải JSON (ví dụ trang lỗi HTML) */
  }

  if (!response.ok) {
    const retryAfter = Number(response.headers.get('Retry-After')) || null
    throw new ApiError(
      response.status,
      data?.message ?? 'Đã có lỗi xảy ra. Vui lòng thử lại.',
      data?.errors ?? {},
      retryAfter,
    )
  }

  return data as T
}

export async function api<T>(path: string, options: RequestOptions = {}): Promise<T> {
  let response: Response

  try {
    response = await send(path, options)

    if (response.status === 401 && options.auth !== false && session.getRefreshToken()) {
      if (await refreshTokens()) response = await send(path, options)
    }
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') throw error
    throw new ApiError(0, 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra mạng.')
  }

  return parse<T>(response)
}

let inFlight: Promise<boolean> | null = null

/** Nhiều request 401 cùng lúc chỉ gây ra một lần refresh. */
export function refreshTokens(): Promise<boolean> {
  inFlight ??= doRefresh().finally(() => {
    inFlight = null
  })
  return inFlight
}

async function doRefresh(): Promise<boolean> {
  const run = async (): Promise<boolean> => {
    // Đọc token bên trong khóa: tab khác có thể vừa xoay vòng token xong.
    const refreshToken = session.getRefreshToken()
    if (!refreshToken) return false

    try {
      const response = await send('/auth/refresh', {
        method: 'POST',
        body: { refresh_token: refreshToken },
        auth: false,
      })

      if (!response.ok) {
        // Token bị từ chối: kết thúc phiên. Lỗi tạm thời (429, 5xx): giữ phiên để thử lại sau.
        if (response.status === 401 || response.status === 422) session.clear()
        return false
      }

      session.set((await response.json()).tokens)
      return true
    } catch {
      return false
    }
  }

  // Hai tab cùng gửi một refresh token sẽ bị backend coi là dùng lại token (reuse) và thu hồi phiên,
  // nên các lần refresh được xếp hàng qua Web Locks.
  return typeof navigator !== 'undefined' && navigator.locks
    ? navigator.locks.request('minishop-refresh', run)
    : run()
}
