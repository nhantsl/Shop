import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { queryList } from '@/lib/query'
import { useCatalogFilters } from './useCatalogFilters'

export function useCategoryNav() {
  const route = useRoute()
  const { data, isPending } = useCatalogFilters()

  const categories = computed(() => data.value?.categories ?? [])
  const selected = computed(() => queryList(route.query.category))
  const allActive = computed(() => route.name === 'home' && Object.keys(route.query).length === 0)

  const isActive = (slug: string) => route.name === 'home' && selected.value.includes(slug)

  return { categories, isPending, allActive, isActive }
}
