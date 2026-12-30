<template>
  <div class="py-16 text-center">
    <h1 class="text-2xl font-bold">Không tìm thấy trang</h1>
    <RouterLink
      :to="{ name: 'home' }"
      class="mt-4 inline-block text-primary-strong hover:underline"
    >
      Về trang chủ
    </RouterLink>
  </div>
</template>
