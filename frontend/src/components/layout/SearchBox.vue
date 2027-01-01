<script setup lang="ts">
import { Search, X } from '@lucide/vue'
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

const fromRoute = () => (typeof route.query.search === 'string' ? route.query.search : '')
const term = ref(fromRoute())

// Giữ ô tìm kiếm khớp với URL (bấm Back, xóa bộ lọc...).
watch(
  () => route.query.search,
  () => {
    term.value = fromRoute()
  },
)

function submit() {
  const search = term.value.trim()
  router.push({ name: 'home', query: search ? { search } : {} })
}

function clear() {
  term.value = ''
  if (route.query.search) submit()
}
</script>

<template>
  <form role="search" class="relative" @submit.prevent="submit">
    <label for="site-search" class="sr-only">Tìm sản phẩm</label>
    <Search
      class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted"
    />
    <input
      id="site-search"
      v-model="term"
      type="search"
      enterkeyhint="search"
      autocomplete="off"
      maxlength="100"
      placeholder="Tìm nước giải khát…"
      class="h-11 w-full rounded-lg border border-line-strong bg-surface pr-11 pl-10 text-fg placeholder:text-muted [&::-webkit-search-cancel-button]:hidden"
    />
    <button
      v-if="term"
      type="button"
      aria-label="Xóa nội dung tìm kiếm"
      class="absolute top-1/2 right-0.5 flex size-10 -translate-y-1/2 items-center justify-center rounded-md text-muted hover:bg-subtle hover:text-fg"
      @click="clear"
    >
      <X class="size-4" />
    </button>
  </form>
</template>
