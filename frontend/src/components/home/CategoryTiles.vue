<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { categoryMeta } from '@/lib/categories'
import type { Taxonomy } from '@/types/api'

defineProps<{ categories: Taxonomy[]; loading: boolean }>()
</script>

<template>
  <section aria-labelledby="category-heading">
    <h2 id="category-heading" class="text-xl font-bold">Mua theo danh mục</h2>

    <ul class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-5">
      <template v-if="loading">
        <li v-for="n in 5" :key="n" class="last:col-span-2 md:last:col-span-1">
          <div class="h-32 rounded-xl bg-subtle motion-safe:animate-pulse" aria-hidden="true" />
        </li>
      </template>

      <li
        v-for="category in categories"
        :key="category.id"
        class="last:col-span-2 md:last:col-span-1"
      >
        <!-- Nền tint luôn sáng nên dùng chữ tối cố định -->
        <RouterLink
          :to="{ name: 'home', query: { category: category.slug } }"
          class="flex h-full flex-col gap-3 rounded-xl p-4 text-gray-900 transition duration-200 hover:-translate-y-0.5 hover:shadow-md"
          :class="categoryMeta(category.slug).tint"
        >
          <span class="flex size-11 items-center justify-center rounded-full bg-white/70">
            <component :is="categoryMeta(category.slug).icon" class="size-6" aria-hidden="true" />
          </span>
          <span>
            <span class="block font-semibold">{{ category.name }}</span>
            <span v-if="category.products_count !== undefined" class="block text-sm text-gray-700">
              {{ category.products_count }} sản phẩm
            </span>
          </span>
        </RouterLink>
      </li>
    </ul>
  </section>
</template>
