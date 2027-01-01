<script setup lang="ts">
import { ImageOff, Plus } from '@lucide/vue'
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { categoryMeta } from '@/lib/categories'
import { formatPrice } from '@/lib/format'
import type { Product } from '@/types/api'

const LOW_STOCK = 5

const props = withDefaults(
  defineProps<{ product: Product; canAdd?: boolean; headingTag?: 'h2' | 'h3' }>(),
  { canAdd: false, headingTag: 'h3' },
)

defineEmits<{ add: [product: Product] }>()

const imageFailed = ref(false)
const tint = computed(() => categoryMeta(props.product.category?.slug).tint)
const lowStock = computed(() => props.product.in_stock && props.product.stock <= LOW_STOCK)
</script>

<template>
  <article class="group relative h-full">
    <RouterLink
      :to="{ name: 'product', params: { slug: product.slug } }"
      class="flex h-full flex-col overflow-hidden rounded-xl bg-surface shadow-sm transition-shadow duration-200 hover:shadow-lg"
    >
      <!-- Nền tint luôn sáng: chỉ đặt lên đó ảnh và icon, không đặt chữ theo theme -->
      <div class="relative aspect-square overflow-hidden" :class="tint">
        <img
          v-if="product.image_url && !imageFailed"
          :src="product.image_url"
          alt=""
          loading="lazy"
          decoding="async"
          class="size-full object-contain p-4 transition-transform duration-300 motion-safe:group-hover:scale-[1.04]"
          :class="{ 'opacity-50 grayscale': !product.in_stock }"
          @error="imageFailed = true"
        />
        <ImageOff
          v-else
          class="absolute top-1/2 left-1/2 size-10 -translate-x-1/2 -translate-y-1/2 text-gray-500"
          aria-hidden="true"
        />
      </div>

      <div class="flex flex-1 flex-col p-3">
        <p v-if="product.brand" class="text-xs font-medium tracking-wide text-muted uppercase">
          {{ product.brand.name }}
        </p>
        <component :is="headingTag" class="mt-0.5 line-clamp-2 min-h-11 leading-snug font-semibold">
          {{ product.name }}
        </component>
        <div class="mt-1 min-h-6">
          <BaseBadge v-if="!product.in_stock" tone="danger">Hết hàng</BaseBadge>
          <BaseBadge v-else-if="lowStock" tone="warning">Chỉ còn {{ product.stock }}</BaseBadge>
        </div>
        <p class="mt-2 pr-12 text-lg font-bold">{{ formatPrice(product.price) }}</p>
      </div>
    </RouterLink>

    <!-- Nút riêng, không nằm trong liên kết -->
    <BaseButton
      v-if="canAdd"
      size="icon"
      class="absolute right-3 bottom-3"
      :disabled="!product.in_stock"
      :aria-label="
        product.in_stock ? `Thêm ${product.name} vào giỏ` : `${product.name} đã hết hàng`
      "
      @click="$emit('add', product)"
    >
      <Plus class="size-5" />
    </BaseButton>
  </article>
</template>
