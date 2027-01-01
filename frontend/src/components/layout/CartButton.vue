<script setup lang="ts">
import { ShoppingCart } from '@lucide/vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useCart } from '@/composables/useCart'
import { useCartDrawer } from '@/composables/useCartDrawer'

const { count } = useCart()
const { show } = useCartDrawer()
</script>

<template>
  <BaseButton
    variant="ghost"
    size="icon"
    class="relative"
    :aria-label="count > 0 ? `Giỏ hàng, ${count} sản phẩm` : 'Giỏ hàng'"
    @click="show()"
  >
    <ShoppingCart class="size-5" />
    <span
      v-if="count > 0"
      class="absolute -top-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1 text-xs font-bold text-on-primary ring-2 ring-surface"
      aria-hidden="true"
    >
      {{ count > 99 ? '99+' : count }}
    </span>
  </BaseButton>
</template>
