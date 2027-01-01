<script setup lang="ts">
import { Menu } from '@lucide/vue'
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import ThemeToggle from '@/components/ui/ThemeToggle.vue'
import AccountMenu from './AccountMenu.vue'
import CartButton from './CartButton.vue'
import CategoryNav from './CategoryNav.vue'
import MobileNav from './MobileNav.vue'
import SearchBox from './SearchBox.vue'

const mobileNavOpen = ref(false)
</script>

<template>
  <header class="sticky top-0 z-30 border-b border-line bg-surface">
    <div
      class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-1 gap-y-2 px-4 py-2 sm:px-6 lg:flex-nowrap lg:justify-between lg:gap-x-6 lg:px-8"
    >
      <div class="lg:hidden">
        <BaseButton variant="ghost" size="icon" aria-label="Mở menu" @click="mobileNavOpen = true">
          <Menu class="size-5" />
        </BaseButton>
      </div>

      <RouterLink :to="{ name: 'home' }" class="mr-auto shrink-0 text-xl font-bold lg:mr-0">
        Mini<span class="rounded bg-primary px-1.5 text-on-primary">Shop</span>
      </RouterLink>

      <!-- Mobile: xuống hàng thứ hai, rộng hết cỡ. Desktop: nằm giữa logo và nhóm nút. -->
      <div class="order-last w-full lg:order-none lg:max-w-xl lg:flex-1">
        <SearchBox />
      </div>

      <div class="flex items-center gap-0.5">
        <ThemeToggle />
        <CartButton />
        <AccountMenu />
      </div>
    </div>

    <CategoryNav />
    <MobileNav v-model:open="mobileNavOpen" />
  </header>
</template>
