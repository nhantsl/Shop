<script setup lang="ts">
import { RouterLink } from 'vue-router'
import BaseSkeleton from '@/components/ui/BaseSkeleton.vue'
import { useCategoryNav } from '@/composables/useCategoryNav'

const { categories, isPending, allActive, isActive } = useCategoryNav()

const linkClass = (active: boolean) => [
  'inline-flex h-9 items-center rounded-lg px-3 text-sm font-medium transition-colors',
  active ? 'bg-primary-soft text-on-primary-soft' : 'hover:bg-subtle',
]
</script>

<template>
  <nav aria-label="Danh mục" class="hidden border-t border-line lg:block">
    <ul class="mx-auto flex h-11 max-w-7xl items-center gap-1 px-8">
      <li>
        <RouterLink
          :to="{ name: 'home' }"
          :class="linkClass(allActive)"
          :aria-current="allActive ? 'true' : undefined"
        >
          Tất cả
        </RouterLink>
      </li>
      <template v-if="isPending">
        <li v-for="n in 5" :key="n" class="px-3"><BaseSkeleton class="h-5 w-14" /></li>
      </template>
      <li v-for="category in categories" :key="category.id">
        <RouterLink
          :to="{ name: 'home', query: { category: category.slug } }"
          :class="linkClass(isActive(category.slug))"
          :aria-current="isActive(category.slug) ? 'true' : undefined"
        >
          {{ category.name }}
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>
