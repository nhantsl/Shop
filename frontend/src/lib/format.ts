const vnd = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' })

export const formatPrice = (value: number): string => vnd.format(value)
