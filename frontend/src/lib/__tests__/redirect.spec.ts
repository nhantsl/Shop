import { describe, expect, it } from 'vitest'
import { safeRedirect } from '../redirect'

describe('safeRedirect', () => {
  it('keeps internal paths', () => {
    expect(safeRedirect('/orders?page=2')).toBe('/orders?page=2')
  })

  it('rejects anything that could leave the site', () => {
    for (const value of [
      '//evil.com',
      '/\\evil.com',
      'https://evil.com',
      'orders',
      undefined,
      ['/a'],
    ]) {
      expect(safeRedirect(value)).toBe('/')
    }
    expect(safeRedirect('/ok\nSet-Cookie: x=1')).toBe('/')
  })
})
