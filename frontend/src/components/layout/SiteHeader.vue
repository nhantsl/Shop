<script setup lang="ts">
import { RouterLink } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <header class="border-b border-gray-200 bg-white">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
      <RouterLink :to="{ name: 'home' }" class="text-xl font-bold">
        Mini<span class="rounded bg-primary px-1.5 text-on-primary">Shop</span>
      </RouterLink>

      <nav aria-label="Chính" class="flex items-center gap-2 text-sm font-medium">
        <template v-if="auth.isAuthenticated">
          <RouterLink
            v-if="auth.isAdmin"
            :to="{ name: 'admin' }"
            class="px-2 text-primary-strong hover:underline"
          >
            Quản trị
          </RouterLink>
          <span class="hidden text-gray-600 sm:inline">{{ auth.user?.email }}</span>
          <BaseButton variant="ghost" @click="auth.logout()">Đăng xuất</BaseButton>
        </template>
        <RouterLink v-else :to="{ name: 'login' }" class="px-2 text-primary-strong hover:underline">
          Đăng nhập
        </RouterLink>
      </nav>
    </div>
  </header>
</template>
