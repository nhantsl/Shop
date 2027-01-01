import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import { computed, type Ref } from 'vue'
import { api } from '@/lib/api'
import { toApiQuery, type ProductParams } from '@/lib/productQuery'
import type { Paginated, Product } from '@/types/api'

export function useProducts(params: Ref<ProductParams>) {
  return useQuery({
    queryKey: computed(() => ['products', 'list', params.value]),
    queryFn: ({ signal }) =>
      api<Paginated<Product>>('/products', { query: toApiQuery(params.value), signal }),
    // Giữ kết quả cũ trong lúc tải trang/bộ lọc mới để lưới không nháy skeleton.
    placeholderData: keepPreviousData,
  })
}
