import { describe, expect, it } from 'vitest'
import { ApiError } from '../api'
import { errorMessage } from '../errors'

describe('errorMessage', () => {
  it('explains network failures and rate limits in Vietnamese', () => {
    expect(errorMessage(new ApiError(0, 'x'))).toContain('kết nối')
    expect(errorMessage(new ApiError(429, 'x', {}, 30))).toContain('30 giây')
  })

  it('hides server internals behind a friendly message', () => {
    expect(errorMessage(new ApiError(500, 'SQLSTATE[08006] connection refused'))).toBe(
      'Máy chủ đang gặp sự cố. Vui lòng thử lại sau.',
    )
  })

  it('falls back to a generic message for unknown errors', () => {
    expect(errorMessage(new Error('boom'))).toBe('Đã có lỗi xảy ra. Vui lòng thử lại.')
  })
})
