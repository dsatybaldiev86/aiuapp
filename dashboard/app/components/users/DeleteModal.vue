<script setup lang="ts">
import type { ManagedUser } from '~/types'

const props = defineProps<{
  user: ManagedUser | null
}>()

const emit = defineEmits<{ deleted: [] }>()

const open = defineModel<boolean>('open', { default: false })

const loading = ref(false)
const toast = useToast()
const config = useRuntimeConfig()

async function onConfirm() {
  if (!props.user) return

  loading.value = true
  try {
    await $fetch(`${config.public.apiBase}/users/${props.user.id}`, { method: 'DELETE' })
    toast.add({ title: 'User deleted', description: props.user.name, color: 'success' })
    open.value = false
    emit('deleted')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Could not delete user',
      description: firstError ?? e.data?.message ?? 'An unexpected error occurred.',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Delete user"
    :description="user ? `Delete ${user.name}? This cannot be undone.` : ''"
  >
    <template #body>
      <div class="flex justify-end gap-2">
        <UButton
          label="Cancel"
          color="neutral"
          variant="subtle"
          :disabled="loading"
          @click="open = false"
        />
        <UButton
          label="Delete"
          color="error"
          :loading="loading"
          @click="onConfirm"
        />
      </div>
    </template>
  </UModal>
</template>
