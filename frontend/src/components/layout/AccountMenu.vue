<script setup lang="ts">
import { ChevronDown, LayoutDashboard, LogOut, User } from '@lucide/vue'
import {
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuPortal,
  DropdownMenuRoot,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from 'reka-ui'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const initial = computed(() => auth.user?.name.trim().charAt(0).toUpperCase() || '?')
// Tên người Việt: từ cuối cùng là tên gọi ("Nguyễn Văn An" -> "An").
const givenName = computed(() => auth.user?.name.trim().split(/\s+/).at(-1) ?? '')

const itemClass =
  'flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2.5 text-sm outline-none data-[highlighted]:bg-subtle'
</script>

<template>
  <DropdownMenuRoot v-if="auth.isAuthenticated">
    <DropdownMenuTrigger as-child>
      <button
        type="button"
        class="flex min-h-11 items-center gap-2 rounded-lg px-1.5 hover:bg-subtle"
        :aria-label="`Tài khoản của ${auth.user?.name}`"
      >
        <span
          class="flex size-8 items-center justify-center rounded-full bg-primary text-sm font-bold text-on-primary"
          aria-hidden="true"
        >
          {{ initial }}
        </span>
        <span class="hidden max-w-28 truncate text-sm font-medium lg:inline">{{ givenName }}</span>
        <ChevronDown class="hidden size-4 text-muted lg:block" />
      </button>
    </DropdownMenuTrigger>

    <DropdownMenuPortal>
      <DropdownMenuContent
        align="end"
        :side-offset="8"
        class="z-50 w-60 rounded-xl border border-line bg-surface p-1.5 shadow-lg data-[state=closed]:animate-pop-out data-[state=open]:animate-pop-in"
      >
        <DropdownMenuLabel class="px-3 py-2">
          <p class="truncate text-sm font-semibold">{{ auth.user?.name }}</p>
          <p class="truncate text-xs text-muted">{{ auth.user?.email }}</p>
        </DropdownMenuLabel>
        <DropdownMenuSeparator class="my-1 h-px bg-line" />

        <DropdownMenuItem v-if="auth.isAdmin" as-child>
          <RouterLink :to="{ name: 'admin' }" :class="itemClass">
            <LayoutDashboard class="size-4" /> Quản trị
          </RouterLink>
        </DropdownMenuItem>
        <DropdownMenuItem :class="itemClass" @select="auth.logout()">
          <LogOut class="size-4" /> Đăng xuất
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenuPortal>
  </DropdownMenuRoot>

  <template v-else>
    <span class="sm:hidden">
      <BaseButton
        :as="RouterLink"
        :to="{ name: 'login' }"
        variant="ghost"
        size="icon"
        aria-label="Đăng nhập"
      >
        <User class="size-5" />
      </BaseButton>
    </span>
    <span class="hidden items-center gap-1 sm:inline-flex">
      <BaseButton :as="RouterLink" :to="{ name: 'login' }" variant="ghost">Đăng nhập</BaseButton>
      <BaseButton :as="RouterLink" :to="{ name: 'register' }">Đăng ký</BaseButton>
    </span>
  </template>
</template>
