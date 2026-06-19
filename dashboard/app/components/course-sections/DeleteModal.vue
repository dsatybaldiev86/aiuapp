<script setup lang="ts">
import type { CourseSection } from '~/types'

const props = defineProps<{
  section: CourseSection | null
}>()

const emit = defineEmits<{ deleted: [] }>()

const open = defineModel<boolean>('open', { default: false })

const loading = ref(false)
const toast = useToast()
const config = useRuntimeConfig()

async function onConfirm() {
  if (!props.section) return
  loading.value = true
  try {
    await $fetch(`${config.public.apiBase}/course-sections/${props.section.id}`, { method: 'DELETE' })
    toast.add({ title: 'Section deleted', description: props.section.course_section, color: 'success' })
    open.value = false
    emit('deleted')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string } }
    toast.add({ title: 'Could not delete section', description: e.data?.message, color: 'error' })
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Delete section"
    :description="section ? `Delete ${section.course_section}? Enrolled students will be removed.` : ''"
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
