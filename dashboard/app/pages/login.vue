<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'

definePageMeta({
  layout: false
})

useSeoMeta({ title: 'Sign in' })

const { login } = useAuth()
const toast = useToast()
const loading = ref(false)

const schema = z.object({
  email: z.string().min(1, 'Email, username or student ID is required'),
  password: z.string().min(1, 'Password is required')
})

type Schema = z.output<typeof schema>

const state = reactive<Partial<Schema>>({
  email: '',
  password: ''
})

async function onSubmit(event: FormSubmitEvent<Schema>) {
  loading.value = true
  try {
    const user = await login(event.data.email, event.data.password)
    toast.add({ title: `Welcome, ${user.name}`, color: 'success' })
    await navigateTo(user.is_student ? '/student/dashboard' : '/')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Sign in failed',
      description: firstError ?? e.data?.message ?? 'Invalid email or password.',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center p-4 bg-muted/30">
    <UCard class="w-full max-w-sm">
      <template #header>
        <div class="flex flex-col items-center gap-1 text-center">
          <UIcon name="i-lucide-graduation-cap" class="size-8 text-primary" />
          <h1 class="text-lg font-semibold text-highlighted">
            AIU Portal
          </h1>
          <p class="text-sm text-muted">
            Staff and students sign in here
          </p>
        </div>
      </template>

      <UForm
        :schema="schema"
        :state="state"
        class="space-y-4"
        @submit="onSubmit"
      >
        <UFormField label="Email, username or student ID" name="email">
          <UInput
            v-model="state.email"
            placeholder="you@aiu.edu.kg, username or 24000001"
            icon="i-lucide-user"
            autocomplete="username"
            class="w-full"
          />
        </UFormField>

        <UFormField label="Password" name="password">
          <UInput
            v-model="state.password"
            type="password"
            placeholder="••••••••"
            icon="i-lucide-lock"
            autocomplete="current-password"
            class="w-full"
          />
        </UFormField>

        <UButton
          type="submit"
          label="Sign in"
          block
          :loading="loading"
        />
      </UForm>
    </UCard>
  </div>
</template>
