<script setup lang="ts">
import { ExternalLink } from '@lucide/vue'
import { RouterLink } from 'vue-router'
import { useCatalogFilters } from '@/composables/useCatalogFilters'
import { site } from '@/config/site'

const { data } = useCatalogFilters()
</script>

<template>
  <footer class="mt-8 border-t border-line bg-surface">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-3 lg:px-8">
      <div>
        <p class="text-lg font-bold">
          Mini<span class="rounded bg-primary px-1.5 text-on-primary">Shop</span>
        </p>
        <p class="mt-2 max-w-xs text-sm text-muted">{{ site.tagline }}</p>
      </div>

      <nav aria-label="Danh mục ở chân trang">
        <p class="text-sm font-semibold">Danh mục</p>
        <ul class="mt-3 space-y-2 text-sm">
          <li>
            <RouterLink :to="{ name: 'home' }" class="text-muted hover:text-fg hover:underline">
              Tất cả sản phẩm
            </RouterLink>
          </li>
          <li v-for="category in data?.categories" :key="category.id">
            <RouterLink
              :to="{ name: 'home', query: { category: category.slug } }"
              class="text-muted hover:text-fg hover:underline"
            >
              {{ category.name }}
            </RouterLink>
          </li>
        </ul>
      </nav>

      <div>
        <p class="text-sm font-semibold">Về dự án</p>
        <p class="mt-3 text-sm text-muted">
          MiniShop là dự án portfolio. Sản phẩm, đơn hàng và thanh toán chỉ để minh họa.
        </p>
        <a
          :href="site.repoUrl"
          target="_blank"
          rel="noopener noreferrer"
          class="mt-3 inline-flex items-center gap-1.5 text-sm text-link hover:underline"
        >
          Mã nguồn trên GitHub
          <ExternalLink class="size-4" aria-hidden="true" />
          <span class="sr-only">(mở tab mới)</span>
        </a>
      </div>
    </div>

    <div class="border-t border-line">
      <p class="mx-auto max-w-7xl px-4 py-4 text-xs text-muted sm:px-6 lg:px-8">
        © {{ new Date().getFullYear() }} MiniShop · Dự án portfolio
      </p>
    </div>
  </footer>
</template>
