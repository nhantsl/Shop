<script setup lang="ts">
import { useQuery } from '@tanstack/vue-query'
import BaseButton from '@/components/ui/BaseButton.vue'
import { api } from '@/lib/api'
import { formatPrice } from '@/lib/format'
import type { Paginated, Product } from '@/types/api'

const { data, isPending, isError, refetch } = useQuery({
  queryKey: ['products', 'preview'],
  queryFn: () => api<Paginated<Product>>('/products', { query: { per_page: 4 } }),
})
</script>

<template>
  <section>
    <h1 class="text-2xl font-bold">Sản phẩm nổi bật</h1>

    <!-- Đang tải -->
    <ul v-if="isPending" class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4" aria-busy="true">
      <li v-for="n in 4" :key="n" class="animate-pulse rounded-xl bg-white p-3 shadow-sm">
        <div class="aspect-square rounded-lg bg-gray-200" />
        <div class="mt-3 h-4 w-3/4 rounded bg-gray-200" />
        <div class="mt-2 h-4 w-1/3 rounded bg-gray-200" />
      </li>
    </ul>

    <!-- Lỗi -->
    <div
      v-else-if="isError"
      role="alert"
      class="mt-6 rounded-xl bg-white p-8 text-center shadow-sm"
    >
      <p class="font-medium">Không tải được danh sách sản phẩm.</p>
      <BaseButton class="mt-4" @click="refetch()">Thử lại</BaseButton>
    </div>

    <!-- Rỗng -->
    <p
      v-else-if="data?.data.length === 0"
      class="mt-6 rounded-xl bg-white p-8 text-center text-gray-600 shadow-sm"
    >
      Chưa có sản phẩm nào.
    </p>

    <!-- Có dữ liệu -->
    <ul v-else class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
      <li v-for="product in data?.data" :key="product.id" class="rounded-xl bg-white p-3 shadow-sm">
        <img
          :src="product.image_url ?? undefined"
          :alt="product.name"
          class="aspect-square w-full rounded-lg object-cover"
          loading="lazy"
        />
        <h2 class="mt-3 line-clamp-2 font-medium">{{ product.name }}</h2>
        <p class="mt-1 font-semibold text-primary-strong">{{ formatPrice(product.price) }}</p>
      </li>
    </ul>
  </section>
</template>
