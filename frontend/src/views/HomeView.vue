<script setup lang="ts">
import { PackageSearch } from '@lucide/vue'
import { useQuery } from '@tanstack/vue-query'
import BaseSkeleton from '@/components/ui/BaseSkeleton.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import { api } from '@/lib/api'
import { formatPrice } from '@/lib/format'
import type { Paginated, Product } from '@/types/api'

const { data, error, isPending, isError, isFetching, refetch } = useQuery({
  queryKey: ['products', 'preview'],
  queryFn: () => api<Paginated<Product>>('/products', { query: { per_page: 4 } }),
})
</script>

<template>
  <section>
    <h1 class="text-2xl font-bold">Sản phẩm nổi bật</h1>

    <!-- Đang tải -->
    <div v-if="isPending" class="mt-6" role="status" aria-live="polite">
      <span class="sr-only">Đang tải sản phẩm…</span>
      <ul class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <li v-for="n in 4" :key="n" class="rounded-xl bg-surface p-3 shadow-sm">
          <BaseSkeleton class="aspect-square" />
          <BaseSkeleton class="mt-3 h-4 w-3/4" />
          <BaseSkeleton class="mt-2 h-4 w-1/3" />
        </li>
      </ul>
    </div>

    <!-- Lỗi -->
    <ErrorState
      v-else-if="isError"
      class="mt-6"
      :error="error"
      :retrying="isFetching"
      @retry="refetch()"
    />

    <!-- Rỗng -->
    <EmptyState
      v-else-if="data?.data.length === 0"
      class="mt-6"
      :icon="PackageSearch"
      title="Chưa có sản phẩm nào"
      description="Bạn hãy quay lại sau nhé."
    />

    <!-- Có dữ liệu -->
    <ul v-else class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
      <li
        v-for="product in data?.data"
        :key="product.id"
        class="rounded-xl bg-surface p-3 shadow-sm"
      >
        <img
          :src="product.image_url ?? undefined"
          :alt="product.name"
          class="aspect-square w-full rounded-lg object-contain"
          loading="lazy"
        />
        <h2 class="mt-3 line-clamp-2 font-medium">{{ product.name }}</h2>
        <p class="mt-1 font-semibold">{{ formatPrice(product.price) }}</p>
      </li>
    </ul>
  </section>
</template>
