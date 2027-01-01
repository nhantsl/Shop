import { describe, expect, it } from 'vitest'
import { queryList } from '../query'

describe('queryList', () => {
  it('normalizes single, repeated and missing URL values', () => {
    expect(queryList('soda')).toEqual(['soda'])
    expect(queryList(['soda', null, '', 'tea'])).toEqual(['soda', 'tea'])
    expect(queryList(undefined)).toEqual([])
  })
})
