<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'
import type { Course, CourseRef } from '~/types'

const props = defineProps<{
  course: Course | null
  courseOptions: CourseRef[]
}>()

const emit = defineEmits<{ saved: [] }>()

const open = defineModel<boolean>('open', { default: false })

const config = useRuntimeConfig()
const toast = useToast()
const loading = ref(false)

const isEdit = computed(() => !!props.course)

const departmentItems = [
  { label: 'COM', value: 'COM' },
  { label: 'MAT', value: 'MAT' },
  { label: 'EEAIR', value: 'EEAIR' },
  { label: 'IEMIT', value: 'IEMIT' }
]

const gradingItems = [
  { label: 'Regular Course', value: 'regular' },
  { label: 'Pass / Fail', value: 'pass_fail' },
  { label: 'Audit', value: 'audit' }
]

// Exclude the current course from its own prerequisite options.
const prereqItems = computed(() =>
  props.courseOptions
    .filter(o => o.id !== props.course?.id)
    .map(o => ({ label: `${o.code} — ${o.title_en}`, value: o.id }))
)

const schema = z.object({
  code: z.string().min(1, 'Required'),
  credits: z.coerce.number().int('Whole numbers only').min(0, 'Required'),
  title_en: z.string().min(1, 'Required'),
  department: z.enum(['COM', 'MAT', 'EEAIR', 'IEMIT']),
  grading_type: z.enum(['regular', 'pass_fail', 'audit']),
  manually_entering_grade: z.boolean(),
  prerequisites_one_of: z.array(z.number()),
  prerequisites_all: z.array(z.number())
})

type Schema = z.output<typeof schema>

const initialState = (): Partial<Schema> => ({
  code: '',
  credits: undefined,
  title_en: '',
  department: undefined,
  grading_type: 'regular',
  manually_entering_grade: false,
  prerequisites_one_of: [],
  prerequisites_all: []
})

const state = reactive<Partial<Schema>>(initialState())

watch(open, (isOpen) => {
  if (!isOpen) return
  const c = props.course
  if (c) {
    Object.assign(state, {
      code: c.code,
      credits: c.credits,
      title_en: c.title_en,
      department: c.department,
      grading_type: c.grading_type,
      manually_entering_grade: c.manually_entering_grade,
      prerequisites_one_of: c.prerequisites_one_of.map(p => p.id),
      prerequisites_all: c.prerequisites_all.map(p => p.id)
    })
  } else {
    Object.assign(state, initialState())
  }
})

async function onSubmit(event: FormSubmitEvent<Schema>) {
  const d = event.data
  const payload = {
    code: d.code,
    credits: d.credits,
    title_en: d.title_en,
    department: d.department,
    grading_type: d.grading_type,
    manually_entering_grade: d.manually_entering_grade,
    prerequisites_one_of: d.prerequisites_one_of,
    prerequisites_all: d.prerequisites_all
  }

  loading.value = true
  try {
    await $fetch(`${config.public.apiBase}/courses${isEdit.value ? '/' + props.course!.id : ''}`, {
      method: isEdit.value ? 'PATCH' : 'POST',
      body: payload
    })
    toast.add({ title: isEdit.value ? 'Course updated' : 'Course created', description: `${d.code} — ${d.title_en}`, color: 'success' })
    open.value = false
    emit('saved')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Could not save course',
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
    :title="isEdit ? 'Edit Course' : 'Main Course'"
    :description="isEdit ? 'Update course details' : 'Create a new course'"
    :ui="{ content: 'max-w-2xl' }"
  >
    <template #body>
      <UForm
        :schema="schema"
        :state="state"
        class="space-y-4"
        @submit="onSubmit"
      >
        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Course Code" name="code" required>
            <UInput v-model="state.code" placeholder="CS101" class="w-full" />
          </UFormField>
          <UFormField label="Credits" name="credits" required>
            <UInput
              v-model="state.credits"
              type="number"
              step="1"
              min="0"
              placeholder="3"
              class="w-full"
            />
          </UFormField>
        </div>

        <UFormField label="Course Title (English)" name="title_en" required>
          <UInput v-model="state.title_en" class="w-full" />
        </UFormField>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Department" name="department" required>
            <USelect
              v-model="state.department"
              :items="departmentItems"
              placeholder="Select"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Grading Type" name="grading_type" required>
            <USelect v-model="state.grading_type" :items="gradingItems" class="w-full" />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 items-start gap-4">
          <UCheckbox v-model="state.manually_entering_grade" label="Manually Entering Grade" class="mt-7" />
          <UFormField label="Course Prerequisites — One Of" name="prerequisites_one_of">
            <USelectMenu
              v-model="state.prerequisites_one_of"
              multiple
              value-key="value"
              :items="prereqItems"
              placeholder="Search for course code or name"
              class="w-full"
            />
          </UFormField>
        </div>

        <UFormField label="Course Prerequisites — All" name="prerequisites_all">
          <USelectMenu
            v-model="state.prerequisites_all"
            multiple
            value-key="value"
            :items="prereqItems"
            placeholder="Search for course code or name"
            class="w-full"
          />
        </UFormField>

        <div class="flex justify-end gap-2">
          <UButton
            label="Cancel"
            color="neutral"
            variant="subtle"
            :disabled="loading"
            @click="open = false"
          />
          <UButton
            :label="isEdit ? 'Save changes' : 'Create course'"
            color="primary"
            type="submit"
            :loading="loading"
          />
        </div>
      </UForm>
    </template>
  </UModal>
</template>
