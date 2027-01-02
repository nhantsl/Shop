import { describe, expect, it } from 'vitest'
import { isEmail, validatePassword } from '../validators'

describe('validators', () => {
  it('recognizes plausible emails', () => {
    expect(isEmail('an@example.com')).toBe(true)
    expect(isEmail('an@example')).toBe(false)
    expect(isEmail('an example@x.com')).toBe(false)
  })

  it('applies the same password rules as the backend, including Vietnamese letters', () => {
    expect(validatePassword('abc1')).toContain('tối thiểu 8')
    expect(validatePassword('abcdefgh')).toContain('chữ và số')
    expect(validatePassword('12345678')).toContain('chữ và số')
    expect(validatePassword('Mậtkhẩu1')).toBeNull()
  })
})
