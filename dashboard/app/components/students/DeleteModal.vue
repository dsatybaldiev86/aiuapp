<script setup lang="ts">
const props = withDefaults(defineProps<{
  ids?: number[]
}>(), {
  ids: () => []
})

const emit = defineEmits<{ deleted: [] }>()

const open = ref(false)
const loading = ref(false)
const toast = useToast()
const config = useRuntimeConfig()

const count = computed(() => props.ids.length)

async function onSubmit() {
  if (!props.ids.length) {
    open.value = false
    return
  }

  loading.value = true
  try {
    // Single bulk request — one round-trip, one SQL delete.
    await $fetch(`${config.public.apiBase}/students`, {
      method: 'DELETE',
      body: { ids: props.ids }
    })

    toast.add({
      title: count.value > 1 ? `${count.value} students deleted` : 'Student deleted',
      color: 'success'
    })

    open.value = false
    emit('deleted')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string } }
    toast.add({
      title: 'Could not delete',
      description: e.data?.message ?? 'An unexpected error occurred.',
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
    :title="`Delete ${count} student${count > 1 ? 's' : ''}`"
    :description="`Are you sure, this action cannot be undone.`"
  >
    <slot />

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
          variant="solid"
          :loading="loading"
          @click="onSubmit"
        />
      </div>
    </template>
  </UModal>
</template>
