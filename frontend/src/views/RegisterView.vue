<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AuthCard from '@/components/auth/AuthCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import FormAlert from '@/components/ui/FormAlert.vue'
import PasswordField from '@/components/ui/PasswordField.vue'
import TextField from '@/components/ui/TextField.vue'
import { useFormState } from '@/composables/useFormState'
import { safeRedirect } from '@/lib/redirect'
import { isEmail, validatePassword } from '@/lib/validators'
import { useAuthStore } from '@/stores/auth'

type Field = 'name' | 'email' | 'password'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const name = ref('')
const email = ref('')
const password = ref('')
const { errors, formError, submitting, submit, fail } = useFormState<Field>()

async function onSubmit(event: SubmitEvent) {
  const form = event.currentTarget as HTMLFormElement
  const address = email.value.trim().toLowerCase()

  const problems: Partial<Record<Field, string>> = {}
  if (!name.value.trim()) problems.name = 'Vui lòng nhập họ tên.'
  if (!address) problems.email = 'Vui lòng nhập email.'
  else if (!isEmail(address)) problems.email = 'Email chưa đúng định dạng.'
  const passwordProblem = validatePassword(password.value)
  if (passwordProblem) problems.password = passwordProblem
  if (Object.keys(problems).length > 0) return fail(form, problems)

  const ok = await submit(form, () =>
    auth.register({ name: name.value.trim(), email: address, password: password.value }),
  )

  if (ok) await router.replace(safeRedirect(route.query.redirect))
}
</script>

<template>
  <AuthCard title="Tạo tài khoản" subtitle="Đăng ký để lưu giỏ hàng và theo dõi đơn hàng của bạn.">
    <div class="space-y-4">
      <FormAlert v-if="formError">{{ formError }}</FormAlert>

      <form class="space-y-4" novalidate @submit.prevent="onSubmit">
        <TextField
          v-model="name"
          label="Họ tên"
          name="name"
          autocomplete="name"
          :maxlength="255"
          :error="errors.name"
          required
        />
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
          autocomplete="new-password"
          hint="Tối thiểu 8 ký tự, gồm cả chữ và số."
          :error="errors.password"
          required
        />
        <BaseButton type="submit" size="lg" class="w-full" :loading="submitting"
          >Đăng ký</BaseButton
        >
      </form>
    </div>

    <template #footer>
      Đã có tài khoản?
      <RouterLink
        :to="{
          name: 'login',
          query: route.query.redirect ? { redirect: route.query.redirect } : undefined,
        }"
        class="font-medium text-link hover:underline"
      >
        Đăng nhập
      </RouterLink>
    </template>
  </AuthCard>
</template>
