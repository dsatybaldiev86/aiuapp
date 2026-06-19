<script setup lang="ts">
import type { Course } from '~/types'

const props = defineProps<{
  course: Course | null
}>()

const emit = defineEmits<{ deleted: [] }>()

const open = defineModel<boolean>('open', { default: false })

const loading = ref(false)
const toast = useToast()
const config = useRuntimeConfig()

async function onConfirm() {
  if (!props.course) return
  loading.value = true
  try {
    await $fetch(`${config.public.apiBase}/courses/${props.course.id}`, { method: 'DELETE' })
    toast.add({ title: 'Course deleted', description: props.course.code, color: 'success' })
    open.value = false
    emit('deleted')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string } }
    toast.add({ title: 'Could not delete course', description: e.data?.message, color: 'error' })
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Delete course"
    :description="course ? `Delete ${course.code} — ${course.title_en}? This cannot be undone.` : ''"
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
