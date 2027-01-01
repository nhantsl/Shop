<script setup lang="ts">
import { PackageSearch, SearchX } from '@lucide/vue'
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import CategoryTiles from '@/components/home/CategoryTiles.vue'
import HomeHero from '@/components/home/HomeHero.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ProductCardSkeleton from '@/components/product/ProductCardSkeleton.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import { useCatalogFilters } from '@/composables/useCatalogFilters'
import { useProducts } from '@/composables/useProducts'
import { isFiltering, parseProductQuery, showIntro } from '@/lib/productQuery'

const route = useRoute()
const router = useRouter()

const params = computed(() => parseProductQuery(route.query))
const intro = computed(() => showIntro(params.value))
const filtering = computed(() => isFiltering(params.value))

const { data, error, isPending, isError, isFetching, isPlaceholderData, refetch } =
  useProducts(params)
const filters = useCatalogFilters()

const products = computed(() => data.value?.data ?? [])
const gridClass = 'grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4'

const heading = computed(() => {
  const { search, category } = params.value
  if (search) return `Kết quả cho “${search}”`
  if (category.length === 1) {
    return (
      filters.data.value?.categories.find((item) => item.slug === category[0])?.name ??
      'Sản phẩm theo danh mục'
    )
  }
  return filtering.value ? 'Sản phẩm phù hợp' : 'Tất cả sản phẩm'
})

// Hero giữ thẻ h1 ở trang chủ; khi đang tìm/lọc thì tiêu đề kết quả là h1.
const headingTag = computed(() => (intro.value ? 'h2' : 'h1'))
const cardHeading = computed(() => (intro.value ? 'h3' : 'h2'))

const pageTo = (page: number) => ({
  name: 'home',
  query: { ...route.query, page: page > 1 ? String(page) : undefined },
})

const backToStart = () => router.push({ name: 'home' })
</script>

<template>
  <div class="space-y-10">
    <HomeHero v-if="intro" :products="products" :loading="isPending" />
    <CategoryTiles
      v-if="intro"
      :categories="filters.data.value?.categories ?? []"
      :loading="filters.isPending.value"
    />

    <section
      id="products"
      tabindex="-1"
      aria-labelledby="products-heading"
      class="scroll-mt-32 focus:outline-none"
    >
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <component :is="headingTag" id="products-heading" class="text-2xl font-bold">{{
          heading
        }}</component>
        <p v-if="data" class="text-sm text-muted" aria-live="polite">
          {{ data.meta.total }} sản phẩm
        </p>
      </div>

      <!-- Đang tải lần đầu -->
      <div v-if="isPending" class="mt-6" role="status">
        <span class="sr-only">Đang tải sản phẩm…</span>
        <ul :class="gridClass">
          <li v-for="n in 8" :key="n"><ProductCardSkeleton /></li>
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
      <template v-else-if="data && products.length === 0">
        <EmptyState
          v-if="params.page > 1 && data.meta.total > 0"
          class="mt-6"
          :icon="PackageSearch"
          title="Trang này không có sản phẩm"
          description="Có thể danh sách đã thay đổi. Hãy quay về trang đầu nhé."
        >
          <BaseButton
            @click="router.push({ name: 'home', query: { ...route.query, page: undefined } })"
          >
            Về trang đầu
          </BaseButton>
        </EmptyState>
        <EmptyState
          v-else-if="filtering"
          class="mt-6"
          :icon="SearchX"
          title="Không tìm thấy sản phẩm phù hợp"
          description="Hãy thử từ khóa khác hoặc bỏ bớt bộ lọc."
        >
          <BaseButton @click="backToStart">Xóa tìm kiếm và bộ lọc</BaseButton>
        </EmptyState>
        <EmptyState
          v-else
          class="mt-6"
          :icon="PackageSearch"
          title="Chưa có sản phẩm nào"
          description="Bạn hãy quay lại sau nhé."
        />
      </template>

      <!-- Có dữ liệu -->
      <template v-else-if="data">
        <ul
          class="mt-6 transition-opacity"
          :class="[gridClass, { 'opacity-60': isPlaceholderData }]"
          :aria-busy="isPlaceholderData"
        >
          <li v-for="product in products" :key="product.id">
            <ProductCard :product="product" :heading-tag="cardHeading" />
          </li>
        </ul>
        <BasePagination
          :page="data.meta.current_page"
          :last-page="data.meta.last_page"
          :to="pageTo"
        />
      </template>
    </section>
  </div>
</template>
