<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'
import type { CourseSection, CourseRef, Semester, UserOption } from '~/types'

const props = defineProps<{
  section: CourseSection | null
  courseOptions: CourseRef[]
  semesters: Semester[]
  userOptions: UserOption[]
  defaultSemesterId: number | undefined
}>()

const emit = defineEmits<{ saved: [] }>()

const open = defineModel<boolean>('open', { default: false })

const config = useRuntimeConfig()
const toast = useToast()
const loading = ref(false)

const isEdit = computed(() => !!props.section)

const courseItems = computed(() => props.courseOptions.map(c => ({ label: `${c.code} — ${c.title_en}`, value: c.id })))
const semesterItems = computed(() => props.semesters.map(s => ({ label: s.name, value: s.id })))
const userItems = computed(() => props.userOptions.map(u => ({ label: u.code ? `${u.name} (${u.code})` : u.name, value: u.id })))

const schema = z.object({
  course_id: z.number().int().positive('Select a course'),
  semester_id: z.number().int().positive('Select a semester'),
  section_number: z.coerce.number().int().min(1),
  instructor_id: z.number().int().positive().optional(),
  supervisor_id: z.number().int().positive().optional(),
  faculty: z.string().optional(),
  restrict_group: z.string().optional(),
  suggestion_group: z.string().optional(),
  available_seats: z.coerce.number().int().min(0)
})

type Schema = z.output<typeof schema>

const initialState = (): Partial<Schema> => ({
  course_id: undefined,
  semester_id: props.defaultSemesterId,
  section_number: 1,
  instructor_id: undefined,
  supervisor_id: undefined,
  faculty: '',
  restrict_group: '',
  suggestion_group: '',
  available_seats: 30
})

const state = reactive<Partial<Schema>>(initialState())

watch(open, (isOpen) => {
  if (!isOpen) return
  const s = props.section
  if (s) {
    Object.assign(state, {
      course_id: s.course_id,
      semester_id: s.semester_id,
      section_number: s.section_number,
      instructor_id: s.instructor_id ?? undefined,
      supervisor_id: s.supervisor_id ?? undefined,
      faculty: s.faculty ?? '',
      restrict_group: s.restrict_group ?? '',
      suggestion_group: s.suggestion_group ?? '',
      available_seats: s.available_seats
    })
  } else {
    Object.assign(state, initialState())
  }
})

async function onSubmit(event: FormSubmitEvent<Schema>) {
  const d = event.data
  const payload = {
    course_id: d.course_id,
    semester_id: d.semester_id,
    section_number: d.section_number,
    instructor_id: d.instructor_id ?? null,
    supervisor_id: d.supervisor_id ?? null,
    faculty: d.faculty || null,
    restrict_group: d.restrict_group || null,
    suggestion_group: d.suggestion_group || null,
    available_seats: d.available_seats
  }

  loading.value = true
  try {
    await $fetch(`${config.public.apiBase}/course-sections${isEdit.value ? '/' + props.section!.id : ''}`, {
      method: isEdit.value ? 'PATCH' : 'POST',
      body: payload
    })
    toast.add({ title: isEdit.value ? 'Section updated' : 'Section created', color: 'success' })
    open.value = false
    emit('saved')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({ title: 'Could not save section', description: firstError ?? e.data?.message, color: 'error' })
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    :title="isEdit ? 'Edit Course Section' : 'New Course Section'"
    description="Offer a course section for a semester"
    :ui="{ content: 'max-w-2xl' }"
  >
    <template #body>
      <UForm
        :schema="schema"
        :state="state"
        class="space-y-4"
        @submit="onSubmit"
      >
        <UFormField label="Course" name="course_id" required>
          <USelectMenu
            v-model="state.course_id"
            value-key="value"
            :items="courseItems"
            placeholder="Search course code or name"
            class="w-full"
          />
        </UFormField>

        <div class="grid grid-cols-3 gap-3">
          <UFormField label="Semester" name="semester_id" required>
            <USelect v-model="state.semester_id" :items="semesterItems" class="w-full" />
          </UFormField>
          <UFormField label="Section #" name="section_number" required>
            <UInput
              v-model="state.section_number"
              type="number"
              min="1"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Available Seats" name="available_seats" required>
            <UInput
              v-model="state.available_seats"
              type="number"
              min="0"
              class="w-full"
            />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <UFormField label="Instructor (Teacher)" name="instructor_id">
            <USelectMenu
              v-model="state.instructor_id"
              value-key="value"
              :items="userItems"
              placeholder="Select a user"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Supervisor" name="supervisor_id">
            <USelectMenu
              v-model="state.supervisor_id"
              value-key="value"
              :items="userItems"
              placeholder="Select a user"
              class="w-full"
            />
          </UFormField>
        </div>

        <div class="grid grid-cols-3 gap-3">
          <UFormField label="Faculty" name="faculty">
            <UInput v-model="state.faculty" placeholder="MBA" class="w-full" />
          </UFormField>
          <UFormField label="Restrict Group" name="restrict_group">
            <UInput v-model="state.restrict_group" class="w-full" />
          </UFormField>
          <UFormField label="Suggestion Group" name="suggestion_group">
            <UInput v-model="state.suggestion_group" class="w-full" />
          </UFormField>
        </div>

        <div class="flex justify-end gap-2">
          <UButton
            label="Cancel"
            color="neutral"
            variant="subtle"
            :disabled="loading"
            @click="open = false"
          />
          <UButton
            :label="isEdit ? 'Save changes' : 'Create section'"
            color="primary"
            type="submit"
            :loading="loading"
          />
        </div>
      </UForm>
    </template>
  </UModal>
</template>
