import { useQuery } from '@tanstack/vue-query'
import { computed } from 'vue'
import { api } from '@/lib/api'
import { useAuthStore } from '@/stores/auth'
import type { Cart } from '@/types/api'

export function useCart() {
  const auth = useAuthStore()

  const query = useQuery({
    queryKey: ['cart'],
    queryFn: async () => (await api<{ data: Cart }>('/cart')).data,
    enabled: computed(() => auth.isAuthenticated),
  })

  const count = computed(() => query.data.value?.summary.items_count ?? 0)

  return { ...query, count }
}
