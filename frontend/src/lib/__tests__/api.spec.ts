import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { api } from '../api'
import { session } from '../session'

const json = (status: number, body: unknown = {}, headers: Record<string, string> = {}) =>
  new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json', ...headers },
  })

beforeEach(() => {
  localStorage.clear()
  session.clear()
})

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('api client', () => {
  it('retries once with a fresh token after a 401', async () => {
    session.set({ access_token: 'old', refresh_token: 'r1' })
    const fetchMock = vi
      .fn<typeof fetch>()
      .mockResolvedValueOnce(json(401, { message: 'Unauthenticated.' }))
      .mockResolvedValueOnce(json(200, { tokens: { access_token: 'new', refresh_token: 'r2' } }))
      .mockResolvedValueOnce(json(200, { data: 'ok' }))
    vi.stubGlobal('fetch', fetchMock)

    await expect(api('/auth/me')).resolves.toEqual({ data: 'ok' })

    expect(fetchMock).toHaveBeenCalledTimes(3)
    const lastCall = fetchMock.mock.calls.at(-1)

    expect(lastCall?.[0]).toBe('/api/v1/auth/me')
    expect(new Headers(lastCall?.[1]?.headers).get('Authorization')).toBe('Bearer new')
    expect(session.getRefreshToken()).toBe('r2')
  })

  it('shares a single refresh between concurrent 401s', async () => {
    session.set({ access_token: 'old', refresh_token: 'r1' })
    let refreshCalls = 0
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>(async (input, init) => {
        if (String(input).endsWith('/auth/refresh')) {
          refreshCalls++
          return json(200, { tokens: { access_token: 'new', refresh_token: 'r2' } })
        }
        const auth = new Headers(init?.headers).get('Authorization')
        return auth === 'Bearer new' ? json(200, { ok: true }) : json(401)
      }),
    )

    await Promise.all([api('/a'), api('/b'), api('/c')])

    expect(refreshCalls).toBe(1)
  })

  it('clears the session when the refresh token is rejected', async () => {
    session.set({ access_token: 'old', refresh_token: 'r1' })
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>(async (input) =>
        String(input).endsWith('/auth/refresh') ? json(401, { message: 'x' }) : json(401),
      ),
    )

    await expect(api('/auth/me')).rejects.toMatchObject({ status: 401 })

    expect(session.getRefreshToken()).toBeNull()
    expect(session.getAccessToken()).toBeNull()
  })

  it('does not try to refresh requests made with auth: false', async () => {
    session.set({ access_token: 'old', refresh_token: 'r1' })
    const fetchMock = vi.fn<typeof fetch>(async () =>
      json(401, { message: 'Email hoặc mật khẩu không đúng.' }),
    )
    vi.stubGlobal('fetch', fetchMock)

    await expect(
      api('/auth/login', { method: 'POST', body: {}, auth: false }),
    ).rejects.toMatchObject({ status: 401 })

    expect(fetchMock).toHaveBeenCalledTimes(1)
  })

  it('exposes validation errors and Retry-After', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn<typeof fetch>()
        .mockResolvedValueOnce(
          json(422, { message: 'Invalid', errors: { email: ['Sai định dạng'] } }),
        )
        .mockResolvedValueOnce(
          json(429, { message: 'Too Many Attempts.' }, { 'Retry-After': '30' }),
        ),
    )

    await expect(api('/x')).rejects.toMatchObject({
      status: 422,
      errors: { email: ['Sai định dạng'] },
    })
    await expect(api('/x')).rejects.toMatchObject({ status: 429, retryAfter: 30 })
  })
})
