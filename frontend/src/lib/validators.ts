export const isEmail = (value: string): boolean => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)

/** Cùng quy tắc với backend: tối thiểu 8 ký tự, có cả chữ và số. */
export function validatePassword(value: string): string | null {
  if (value.length < 8) return 'Mật khẩu cần tối thiểu 8 ký tự.'
  if (!/\p{L}/u.test(value) || !/\p{N}/u.test(value)) return 'Mật khẩu cần có cả chữ và số.'
  return null
}
