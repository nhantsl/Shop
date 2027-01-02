<script setup lang="ts">
import { LogOut } from '@lucide/vue'
import { watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseDrawer from '@/components/ui/BaseDrawer.vue'
import BaseSkeleton from '@/components/ui/BaseSkeleton.vue'
import { useCategoryNav } from '@/composables/useCategoryNav'
import { useAuthStore } from '@/stores/auth'

const open = defineModel<boolean>('open', { default: false })

const auth = useAuthStore()
const route = useRoute()
const { categories, isPending, allActive, isActive } = useCategoryNav()

// Chuyển trang xong thì đóng menu.
watch(
  () => route.fullPath,
  () => {
    open.value = false
  },
)

const linkClass = (active: boolean) => [
  'flex min-h-11 items-center rounded-lg px-3 font-medium',
  active ? 'bg-primary-soft text-on-primary-soft' : 'hover:bg-subtle',
]
</script>

<template>
  <BaseDrawer v-model:open="open" title="Menu" side="left">
    <nav aria-label="Danh mục" class="p-2">
      <ul class="space-y-1">
        <li>
          <RouterLink
            :to="{ name: 'home' }"
            :class="linkClass(allActive)"
            :aria-current="allActive ? 'true' : undefined"
          >
            Tất cả sản phẩm
          </RouterLink>
        </li>
        <template v-if="isPending">
          <li v-for="n in 5" :key="n" class="px-3 py-2"><BaseSkeleton class="h-6 w-32" /></li>
        </template>
        <li v-for="category in categories" :key="category.id">
          <RouterLink
            :to="{ name: 'home', query: { category: category.slug } }"
            :class="linkClass(isActive(category.slug))"
            :aria-current="isActive(category.slug) ? 'true' : undefined"
          >
            {{ category.name }}
          </RouterLink>
        </li>
      </ul>
    </nav>

    <template #footer>
      <template v-if="auth.isAuthenticated">
        <p class="truncate text-sm font-semibold">{{ auth.user?.name }}</p>
        <p class="truncate text-xs text-muted">{{ auth.user?.email }}</p>
        <BaseButton
          v-if="auth.isAdmin"
          :as="RouterLink"
          :to="{ name: 'admin' }"
          variant="secondary"
          class="mt-3 w-full"
        >
          Quản trị
        </BaseButton>
        <BaseButton variant="secondary" class="mt-3 w-full" @click="auth.logout()">
          <LogOut class="size-4" /> Đăng xuất
        </BaseButton>
      </template>
      <div v-else class="space-y-2">
        <BaseButton :as="RouterLink" :to="{ name: 'login' }" class="w-full">Đăng nhập</BaseButton>
        <BaseButton :as="RouterLink" :to="{ name: 'register' }" variant="secondary" class="w-full">
          Đăng ký
        </BaseButton>
      </div>
    </template>
  </BaseDrawer>
</template>
