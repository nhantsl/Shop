import { describe, expect, it } from 'vitest'
import { isFiltering, parseProductQuery, showIntro, toApiQuery } from '../productQuery'

describe('parseProductQuery', () => {
  it('reads single and repeated values and ignores invalid ones', () => {
    expect(
      parseProductQuery({
        category: ['soda', 'tea'],
        brand: 'pepsico',
        min_price: '10000',
        max_price: 'abc',
        sort: 'hack',
        page: '0',
        search: '  cola  ',
      }),
    ).toEqual({
      search: 'cola',
      category: ['soda', 'tea'],
      brand: ['pepsico'],
      min_price: 10000,
      max_price: undefined,
      sort: 'newest',
      page: 1,
    })
  })
})

describe('showIntro', () => {
  it('shows the intro only on the unfiltered, default-sorted first page', () => {
    expect(showIntro(parseProductQuery({}))).toBe(true)
    expect(showIntro(parseProductQuery({ search: 'x' }))).toBe(false)
    expect(showIntro(parseProductQuery({ category: 'soda' }))).toBe(false)
    expect(showIntro(parseProductQuery({ page: '2' }))).toBe(false)
    expect(showIntro(parseProductQuery({ sort: 'price_asc' }))).toBe(false)
  })

  it('does not count sorting or paging as filtering', () => {
    expect(isFiltering(parseProductQuery({ page: '2', sort: 'name' }))).toBe(false)
    expect(isFiltering(parseProductQuery({ max_price: '11000' }))).toBe(true)
  })
})

describe('toApiQuery', () => {
  it('sends only what is set, with the fixed page size', () => {
    expect(toApiQuery(parseProductQuery({ category: 'soda', page: '2' }))).toEqual({
      category: ['soda'],
      brand: [],
      sort: 'newest',
      page: 2,
      per_page: 12,
    })
  })
})
