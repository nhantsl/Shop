<script lang="ts">
// Chỉ phát hoạt ảnh vào lần đầu trong phiên: quay lại trang chủ không phát lại.
let played = false
</script>

<script setup lang="ts">
import { computed } from 'vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { categoryMeta } from '@/lib/categories'
import { formatPrice } from '@/lib/format'
import { scrollToId } from '@/lib/scroll'
import type { Product } from '@/types/api'

const props = defineProps<{ products: Product[]; loading: boolean }>()

const animate = !played
played = true

// Ba thẻ xếp nghiêng: ưu tiên sản phẩm còn hàng thuộc các danh mục khác nhau, thiếu thì lấy bù.
const picks = computed(() => {
  const seen = new Set<string>()
  const chosen: Product[] = []

  for (const product of props.products) {
    const slug = product.category?.slug ?? ''
    if (!product.in_stock || seen.has(slug)) continue
    seen.add(slug)
    chosen.push(product)
    if (chosen.length === 3) break
  }
  for (const product of props.products) {
    if (chosen.length === 3) break
    if (!chosen.includes(product)) chosen.push(product)
  }

  return chosen
})

const tilt = ['-rotate-6 translate-y-3', 'z-10 rotate-2 -translate-y-3', 'rotate-6 translate-y-5']
const cardSize = 'w-28 sm:w-40 lg:w-36 xl:w-44'
</script>

<template>
  <section
    aria-labelledby="hero-title"
    class="on-dark relative isolate overflow-hidden rounded-3xl bg-hero px-6 py-10 text-white sm:px-10 lg:px-14 lg:py-14"
  >
    <!-- Mảng màu trang trí lấy từ màu nền ảnh của các danh mục -->
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
      <div class="absolute -top-24 -right-16 size-72 rounded-full bg-cat-juice/25 blur-3xl" />
      <div class="absolute -bottom-24 left-1/3 size-72 rounded-full bg-cat-soda/20 blur-3xl" />
      <div class="absolute top-10 -left-10 size-56 rounded-full bg-cat-tea/20 blur-3xl" />
      <div class="absolute right-1/4 -bottom-16 size-64 rounded-full bg-cat-milk/20 blur-3xl" />
    </div>

    <div class="grid items-center gap-10 lg:grid-cols-2">
      <div :class="{ 'animate-hero-in': animate }">
        <p class="inline-flex rounded-full bg-white/10 px-3 py-1 text-sm font-medium text-teal-100">
          Tươi mát mỗi ngày
        </p>
        <h1
          id="hero-title"
          class="mt-4 text-3xl font-extrabold tracking-tight text-balance sm:text-4xl lg:text-5xl"
        >
          Chọn vị bạn thích, giải khát ngay
        </h1>
        <p class="mt-4 max-w-md text-teal-100">
          Soda, sữa, trà, nước ép và nước tăng lực, đủ vị cho mọi khoảnh khắc trong ngày.
        </p>
        <div class="mt-8">
          <BaseButton as="a" href="#products" size="lg" @click.prevent="scrollToId('products')">
            Khám phá sản phẩm
          </BaseButton>
        </div>
      </div>

      <!-- Phần minh họa: trang trí, ẩn khỏi trình đọc màn hình -->
      <div class="relative flex min-h-56 items-center justify-center" aria-hidden="true">
        <template v-if="loading">
          <div
            v-for="n in 3"
            :key="n"
            class="rounded-2xl bg-white p-2 shadow-2xl"
            :class="[cardSize, tilt[n - 1], n > 1 && '-ml-8 sm:-ml-10']"
          >
            <div class="aspect-square rounded-xl bg-gray-200 motion-safe:animate-pulse" />
            <div class="mt-2 h-4 w-3/4 rounded bg-gray-200" />
            <div class="mt-1 h-4 w-1/2 rounded bg-gray-200" />
          </div>
        </template>

        <template v-else>
          <div
            v-for="(product, index) in picks"
            :key="product.id"
            class="rounded-2xl bg-white p-2 text-gray-900 shadow-2xl"
            :class="[
              cardSize,
              tilt[index],
              index > 0 && '-ml-8 sm:-ml-10',
              animate && 'animate-hero-in',
            ]"
            :style="animate ? { animationDelay: `${150 + index * 120}ms` } : undefined"
          >
            <div
              class="aspect-square rounded-xl"
              :class="categoryMeta(product.category?.slug).tint"
            >
              <img
                v-if="product.image_url"
                :src="product.image_url"
                alt=""
                class="size-full object-contain p-3"
              />
            </div>
            <p class="mt-2 truncate px-1 text-sm font-semibold">{{ product.name }}</p>
            <p class="px-1 pb-1 text-sm font-bold text-teal-800">
              {{ formatPrice(product.price) }}
            </p>
          </div>
        </template>
      </div>
    </div>
  </section>
</template>
