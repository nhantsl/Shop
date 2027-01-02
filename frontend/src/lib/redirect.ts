/** Chỉ cho phép chuyển hướng tới đường dẫn nội bộ (chống open redirect). */
export function safeRedirect(value: unknown, fallback = '/'): string {
  if (typeof value !== 'string') return fallback
  if (!value.startsWith('/') || value.startsWith('//') || value.startsWith('/\\')) return fallback
  if ([...value].some((char) => char.charCodeAt(0) < 32)) return fallback
  return value
}
