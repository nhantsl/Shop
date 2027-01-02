<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AuthCard from '@/components/auth/AuthCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import FormAlert from '@/components/ui/FormAlert.vue'
import PasswordField from '@/components/ui/PasswordField.vue'
import TextField from '@/components/ui/TextField.vue'
import { FormError, useFormState } from '@/composables/useFormState'
import { ApiError } from '@/lib/api'
import { safeRedirect } from '@/lib/redirect'
import { isEmail } from '@/lib/validators'
import { useAuthStore } from '@/stores/auth'

type Field = 'email' | 'password'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const { errors, formError, submitting, submit, fail } = useFormState<Field>()

async function onSubmit(event: SubmitEvent) {
  const form = event.currentTarget as HTMLFormElement // lấy trước mọi await
  const address = email.value.trim().toLowerCase()

  const problems: Partial<Record<Field, string>> = {}
  if (!address) problems.email = 'Vui lòng nhập email.'
  else if (!isEmail(address)) problems.email = 'Email chưa đúng định dạng.'
  if (!password.value) problems.password = 'Vui lòng nhập mật khẩu.'
  if (Object.keys(problems).length > 0) return fail(form, problems)

  const ok = await submit(form, async () => {
    try {
      await auth.login(address, password.value)
    } catch (error) {
      // 401 ở đây nghĩa là sai thông tin đăng nhập: hiện đúng thông báo của máy chủ.
      if (error instanceof ApiError && error.status === 401) throw new FormError(error.message)
      throw error
    }
  })

  if (ok) await router.replace(safeRedirect(route.query.redirect))
}
</script>

<template>
  <AuthCard title="Đăng nhập" subtitle="Chào mừng bạn quay lại MiniShop.">
    <div class="space-y-4">
      <FormAlert v-if="route.query.redirect" tone="info">Vui lòng đăng nhập để tiếp tục.</FormAlert>
      <FormAlert v-if="route.query.reset" tone="success">
        Đã đặt lại mật khẩu. Bạn hãy đăng nhập bằng mật khẩu mới.
      </FormAlert>
      <FormAlert v-if="formError">{{ formError }}</FormAlert>

      <form class="space-y-4" novalidate @submit.prevent="onSubmit">
        <TextField
          v-model="email"
          label="Email"
          type="email"
          name="email"
          autocomplete="email"
          inputmode="email"
          :error="errors.email"
          required
        />
        <PasswordField
          v-model="password"
          label="Mật khẩu"
          name="password"
          autocomplete="current-password"
          :error="errors.password"
          required
        />
        <div class="text-right">
          <RouterLink :to="{ name: 'forgot-password' }" class="text-sm text-link hover:underline">
            Quên mật khẩu?
          </RouterLink>
        </div>
        <BaseButton type="submit" size="lg" class="w-full" :loading="submitting"
          >Đăng nhập</BaseButton
        >
      </form>
    </div>

    <template #footer>
      Chưa có tài khoản?
      <RouterLink
        :to="{
          name: 'register',
          query: route.query.redirect ? { redirect: route.query.redirect } : undefined,
        }"
        class="font-medium text-link hover:underline"
      >
        Đăng ký
      </RouterLink>
    </template>
  </AuthCard>
</template>
