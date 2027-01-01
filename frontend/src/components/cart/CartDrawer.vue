<script setup lang="ts">
import { ShoppingBag } from '@lucide/vue'
import { RouterLink, useRoute } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseDrawer from '@/components/ui/BaseDrawer.vue'
import BaseSkeleton from '@/components/ui/BaseSkeleton.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import { useCart } from '@/composables/useCart'
import { useCartDrawer } from '@/composables/useCartDrawer'
import { formatPrice } from '@/lib/format'
import { useAuthStore } from '@/stores/auth'

const { open, hide } = useCartDrawer()
const auth = useAuthStore()
const route = useRoute()
const { data, error, isPending, isError, isFetching, refetch, count } = useCart()
</script>

<template>
  <BaseDrawer v-model:open="open" title="Giỏ hàng của bạn" side="right">
    <div class="p-4">
      <EmptyState
        v-if="!auth.isAuthenticated"
        :icon="ShoppingBag"
        title="Đăng nhập để xem giỏ hàng"
        description="Giỏ hàng được lưu theo tài khoản của bạn."
      >
        <BaseButton
          :as="RouterLink"
          :to="{ name: 'login', query: { redirect: route.fullPath } }"
          @click="hide()"
        >
          Đăng nhập
        </BaseButton>
      </EmptyState>

      <div v-else-if="isPending" role="status" class="space-y-3">
        <span class="sr-only">Đang tải giỏ hàng…</span>
        <BaseSkeleton v-for="n in 3" :key="n" class="h-20" />
      </div>

      <ErrorState v-else-if="isError" :error="error" :retrying="isFetching" @retry="refetch()" />

      <EmptyState
        v-else-if="data?.items.length === 0"
        :icon="ShoppingBag"
        title="Giỏ hàng đang trống"
        description="Hãy chọn vài món nước bạn thích nhé."
      >
        <BaseButton :as="RouterLink" :to="{ name: 'home' }" @click="hide()"
          >Tiếp tục mua sắm</BaseButton
        >
      </EmptyState>

      <!-- 6E: danh sách dòng hàng, đổi số lượng, thanh toán -->
      <p v-else class="text-muted">
        {{ count }} sản phẩm · {{ formatPrice(data?.summary.subtotal ?? 0) }}
      </p>
    </div>
  </BaseDrawer>
</template>
