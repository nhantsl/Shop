import type { LocationQueryValue } from 'vue-router'

/** Đọc một tham số URL có thể lặp (?category=a&category=b) thành mảng chuỗi. */
export function queryList(value: LocationQueryValue | LocationQueryValue[] | undefined): string[] {
  const list = Array.isArray(value) ? value : value ? [value] : []
  return list.filter((item): item is string => typeof item === 'string' && item !== '')
}
