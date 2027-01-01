<script setup lang="ts">
import { Inbox, ShoppingCart } from '@lucide/vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseSkeleton from '@/components/ui/BaseSkeleton.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import { ApiError } from '@/lib/api'

const variants = ['primary', 'secondary', 'ghost', 'danger'] as const
const sizes = ['sm', 'md', 'lg'] as const
const tones = ['neutral', 'primary', 'success', 'warning', 'danger', 'info'] as const
const tints = [
  ['Soda', 'bg-cat-soda'],
  ['Milk', 'bg-cat-milk'],
  ['Tea', 'bg-cat-tea'],
  ['Juice', 'bg-cat-juice'],
  ['Energy', 'bg-cat-energy'],
] as const

import ProductCard from '@/components/product/ProductCard.vue'
import type { Product } from '@/types/api'

const sample = (overrides: Partial<Product>): Product => ({
  id: 1,
  name: 'Nước ngọt có ga hương cola',
  slug: 'mau',
  description: null,
  price: 10600,
  stock: 100,
  in_stock: true,
  image_url: '/images/products/1.jpg',
  category: { id: 1, name: 'Soda', slug: 'soda' },
  brand: { id: 1, name: 'Cocacola', slug: 'cocacola' },
  ...overrides,
})

const cards = [
  sample({ id: 1 }),
  sample({
    id: 2,
    name: 'Sữa tươi tiệt trùng',
    category: { id: 2, name: 'Milk', slug: 'milk' },
    stock: 3,
  }),
  sample({
    id: 3,
    name: 'Trà xanh',
    category: { id: 3, name: 'Tea', slug: 'tea' },
    stock: 0,
    in_stock: false,
  }),
  sample({
    id: 4,
    name: 'Nước ép cam nguyên chất không đường ít đá ly lớn đặc biệt',
    category: { id: 4, name: 'Juice', slug: 'juice' },
  }),
  sample({
    id: 5,
    name: 'Nước tăng lực',
    category: { id: 5, name: 'Energy', slug: 'energy' },
    image_url: null,
  }),
  sample({ id: 6, name: 'Danh mục mới', category: { id: 6, name: 'Mới', slug: 'moi' } }),
]
</script>

<template>
  <div class="space-y-10">
    <h1 class="text-2xl font-bold">UI kit (chỉ dùng khi phát triển)</h1>

    <section class="space-y-3">
      <h2 class="text-lg font-semibold">Button</h2>
      <div v-for="variant in variants" :key="variant" class="flex flex-wrap items-center gap-3">
        <BaseButton v-for="size in sizes" :key="size" :variant="variant" :size="size">
          {{ variant }} {{ size }}
        </BaseButton>
        <BaseButton :variant="variant" size="icon" aria-label="Giỏ hàng"
          ><ShoppingCart class="size-5"
        /></BaseButton>
        <BaseButton :variant="variant" loading>Đang xử lý</BaseButton>
        <BaseButton :variant="variant" disabled>Vô hiệu</BaseButton>
      </div>
    </section>

    <section class="space-y-3">
      <h2 class="text-lg font-semibold">Badge</h2>
      <div class="flex flex-wrap gap-2">
        <BaseBadge v-for="tone in tones" :key="tone" :tone="tone">{{ tone }}</BaseBadge>
        <BaseBadge tone="danger">Hết hàng</BaseBadge>
        <BaseBadge tone="warning">Chỉ còn 3</BaseBadge>
      </div>
    </section>

    <section class="space-y-3">
      <h2 class="text-lg font-semibold">Nền ảnh theo danh mục</h2>
      <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        <div
          v-for="[name, cls] in tints"
          :key="name"
          class="rounded-xl p-6 text-center font-medium text-gray-900"
          :class="cls"
        >
          {{ name }}
        </div>
      </div>
    </section>

    <section class="space-y-3">
      <h2 class="text-lg font-semibold">ProductCard (có nút thêm nhanh)</h2>
      <ul class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <li v-for="card in cards" :key="card.id"><ProductCard :product="card" can-add /></li>
      </ul>
    </section>

    <section class="space-y-3">
      <h2 class="text-lg font-semibold">Skeleton</h2>
      <div class="max-w-xs rounded-xl bg-surface p-3 shadow-sm">
        <BaseSkeleton class="aspect-square" />
        <BaseSkeleton class="mt-3 h-4 w-3/4" />
        <BaseSkeleton class="mt-2 h-4 w-1/3" />
      </div>
    </section>

    <section class="grid gap-6 md:grid-cols-2">
      <EmptyState
        :icon="Inbox"
        title="Giỏ hàng đang trống"
        description="Hãy chọn vài món nước bạn thích nhé."
      >
        <BaseButton>Tiếp tục mua sắm</BaseButton>
      </EmptyState>
      <ErrorState :error="new ApiError(0, 'x')" />
    </section>
  </div>
</template>
