<script setup lang="ts">
import { useQueryClient } from '@tanstack/vue-query'
import { watch } from 'vue'
import { RouterView, useRoute, useRouter } from 'vue-router'
import CartDrawer from '@/components/cart/CartDrawer.vue'
import SiteFooter from '@/components/layout/SiteFooter.vue'
import SiteHeader from '@/components/layout/SiteHeader.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const queryClient = useQueryClient()

// Phiên hết hạn hoặc bị thu hồi khi đang ở trang cần đăng nhập: chuyển về trang đăng nhập.
watch(
  () => auth.isAuthenticated,
  (loggedIn) => {
    if (!loggedIn && (route.meta.requiresAuth || route.meta.requiresAdmin)) {
      router.replace({ name: 'login', query: { redirect: route.fullPath } })
    }
  },
)

// Đổi người dùng (đăng nhập, đăng xuất, đổi tài khoản): bỏ dữ liệu riêng tư đã cache.
watch(
  () => auth.user?.id,
  () => {
    queryClient.removeQueries({
      predicate: (query) => ['cart', 'orders', 'admin'].includes(String(query.queryKey[0])),
    })
  },
)

// Dùng handler thay cho href="#main" để router không cuộn trang về đầu.
function focusMain() {
  document.getElementById('main')?.focus()
}
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <a
      href="#main"
      class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:font-semibold focus:text-on-primary"
      @click.prevent="focusMain"
    >
      Bỏ qua, tới nội dung chính
    </a>

    <SiteHeader />

    <main
      id="main"
      tabindex="-1"
      class="mx-auto w-full max-w-7xl flex-1 scroll-mt-32 px-4 py-6 focus:outline-none sm:px-6 lg:px-8"
    >
      <RouterView />
    </main>

    <SiteFooter />
    <CartDrawer />
  </div>
</template>
