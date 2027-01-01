import { useQuery } from '@tanstack/vue-query'
import { api } from '@/lib/api'
import type { CatalogFilters } from '@/types/api'

export function useCatalogFilters() {
  return useQuery({
    queryKey: ['catalog', 'filters'],
    queryFn: () => api<CatalogFilters>('/catalog/filters'),
    staleTime: 5 * 60_000,
  })
}
