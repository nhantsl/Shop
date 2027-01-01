import { describe, expect, it } from 'vitest'
import { pageWindow } from '../pagination'

describe('pageWindow', () => {
  it('lists every page when there are few', () => {
    expect(pageWindow(2, 3)).toEqual([1, 2, 3])
  })

  it('collapses distant pages into ellipses', () => {
    expect(pageWindow(1, 10)).toEqual([1, 2, '…', 10])
    expect(pageWindow(5, 10)).toEqual([1, '…', 4, 5, 6, '…', 10])
    expect(pageWindow(10, 10)).toEqual([1, '…', 9, 10])
  })
})
