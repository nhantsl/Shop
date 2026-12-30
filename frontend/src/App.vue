<script setup lang="ts">
import { watch } from 'vue'
import { RouterView, useRoute, useRouter } from 'vue-router'
import SiteFooter from '@/components/layout/SiteFooter.vue'
import SiteHeader from '@/components/layout/SiteHeader.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

// Phiên hết hạn hoặc bị thu hồi khi đang ở trang cần đăng nhập: chuyển về trang đăng nhập.
watch(
  () => auth.isAuthenticated,
  (loggedIn) => {
    if (!loggedIn && (route.meta.requiresAuth || route.meta.requiresAdmin)) {
      router.replace({ name: 'login', query: { redirect: route.fullPath } })
    }
  },
)
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <SiteHeader />
    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
      <RouterView />
    </main>
    <SiteFooter />
  </div>
</template>
