/** Các mục hiển thị trên thanh phân trang: 1 … 4 5 6 … 10 */
export function pageWindow(current: number, last: number): (number | '…')[] {
  if (last <= 7) return Array.from({ length: last }, (_, index) => index + 1)

  const pages = [...new Set([1, last, current - 1, current, current + 1])]
    .filter((page) => page >= 1 && page <= last)
    .sort((a, b) => a - b)

  const result: (number | '…')[] = []
  pages.forEach((page, index) => {
    const previous = pages[index - 1]
    if (previous !== undefined && page - previous > 1) result.push('…')
    result.push(page)
  })

  return result
}
