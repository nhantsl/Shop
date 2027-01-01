import type { LocationQuery } from 'vue-router'
import { queryList } from './query'

export const PER_PAGE = 12
const SORTS = ['newest', 'price_asc', 'price_desc', 'name'] as const

export type Sort = (typeof SORTS)[number]

export interface ProductParams {
  search: string
  category: string[]
  brand: string[]
  min_price: number | undefined
  max_price: number | undefined
  sort: Sort
  page: number
}

const first = (value: LocationQuery[string] | undefined) => queryList(value)[0]

function toInt(value: string | undefined): number | undefined {
  const number = Number(value)
  return value !== undefined && Number.isInteger(number) && number >= 0 ? number : undefined
}

export function parseProductQuery(query: LocationQuery): ProductParams {
  const sort = first(query.sort)
  const page = toInt(first(query.page))

  return {
    search: (first(query.search) ?? '').trim().slice(0, 100),
    category: queryList(query.category),
    brand: queryList(query.brand),
    min_price: toInt(first(query.min_price)),
    max_price: toInt(first(query.max_price)),
    sort: SORTS.includes(sort as Sort) ? (sort as Sort) : 'newest',
    page: page && page > 0 ? page : 1,
  }
}

/** Có tìm kiếm hoặc bộ lọc nào đang bật không (không tính sắp xếp và trang). */
export function isFiltering(params: ProductParams): boolean {
  return (
    params.search !== '' ||
    params.category.length > 0 ||
    params.brand.length > 0 ||
    params.min_price !== undefined ||
    params.max_price !== undefined
  )
}

/** Hero và ô danh mục chỉ hiện ở trang đầu, không lọc, sắp xếp mặc định. */
export function showIntro(params: ProductParams): boolean {
  return !isFiltering(params) && params.page === 1 && params.sort === 'newest'
}

export function toApiQuery(params: ProductParams) {
  return {
    search: params.search || undefined,
    category: params.category,
    brand: params.brand,
    min_price: params.min_price,
    max_price: params.max_price,
    sort: params.sort,
    page: params.page,
    per_page: PER_PAGE,
  }
}
