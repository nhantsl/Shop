<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink, type RouteLocationRaw } from 'vue-router'
import { pageWindow } from '@/lib/pagination'

const props = defineProps<{
  page: number
  lastPage: number
  to: (page: number) => RouteLocationRaw
}>()

const items = computed(() => pageWindow(props.page, props.lastPage))

const box = 'inline-flex size-11 items-center justify-center rounded-lg text-sm font-medium'
</script>

<template>
  <nav v-if="lastPage > 1" aria-label="Phân trang" class="mt-8">
    <ul class="flex flex-wrap items-center justify-center gap-1">
      <li>
        <RouterLink
          v-if="page > 1"
          :to="to(page - 1)"
          :class="[box, 'hover:bg-subtle']"
          aria-label="Trang trước"
        >
          <ChevronLeft class="size-5" />
        </RouterLink>
        <span v-else :class="[box, 'text-muted opacity-50']" aria-hidden="true">
          <ChevronLeft class="size-5" />
        </span>
      </li>

      <li v-for="(item, index) in items" :key="`${item}-${index}`">
        <span v-if="item === '…'" :class="[box, 'text-muted']" aria-hidden="true">…</span>
        <RouterLink
          v-else
          :to="to(item)"
          :class="[box, item === page ? 'bg-primary text-on-primary' : 'hover:bg-subtle']"
          :aria-current="item === page ? 'page' : undefined"
          :aria-label="`Trang ${item}`"
        >
          {{ item }}
        </RouterLink>
      </li>

      <li>
        <RouterLink
          v-if="page < lastPage"
          :to="to(page + 1)"
          :class="[box, 'hover:bg-subtle']"
          aria-label="Trang sau"
        >
          <ChevronRight class="size-5" />
        </RouterLink>
        <span v-else :class="[box, 'text-muted opacity-50']" aria-hidden="true">
          <ChevronRight class="size-5" />
        </span>
      </li>
    </ul>
  </nav>
</template>
