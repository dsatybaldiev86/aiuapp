<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'
import type { Student, UserOption } from '~/types'

const props = defineProps<{
  student: Student | null
  userOptions: UserOption[]
}>()

const userItems = computed(() => props.userOptions.map(u => ({ label: u.code ? `${u.name} (${u.code})` : u.name, value: u.id })))

const emit = defineEmits<{ updated: [] }>()

const open = defineModel<boolean>('open', { default: false })

const schema = z.object({
  student_number: z.string().min(1, 'Required'),
  first_name: z.string().min(2, 'Too short'),
  last_name: z.string().min(2, 'Too short'),
  gender: z.enum(['male', 'female', 'other']),
  date_of_birth: z.string().min(1, 'Required'),
  nationality_id: z.number().int().positive(),
  supervisor_id: z.number().int().positive().optional(),
  phone: z.string().optional(),
  status: z.enum(['active', 'inactive', 'graduated', 'suspended']),
  department: z.enum(['COM', 'MAT', 'EEAIR', 'IEMIT'])
})

type Schema = z.output<typeof schema>

const state = reactive<Partial<Schema>>({})
const loading = ref(false)

const genderItems = [
  { label: 'Male', value: 'male' },
  { label: 'Female', value: 'female' },
  { label: 'Other', value: 'other' }
]

const statusItems = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
  { label: 'Graduated', value: 'graduated' },
  { label: 'Suspended', value: 'suspended' }
]

const departmentItems = [
  { label: 'COM', value: 'COM' },
  { label: 'MAT', value: 'MAT' },
  { label: 'EEAIR', value: 'EEAIR' },
  { label: 'IEMIT', value: 'IEMIT' }
]

const nationalityItems = [
  { label: 'United States', value: 1 },
  { label: 'United Kingdom', value: 2 },
  { label: 'France', value: 3 },
  { label: 'Germany', value: 4 },
  { label: 'Japan', value: 5 },
  { label: 'Australia', value: 6 },
  { label: 'Canada', value: 7 },
  { label: 'Brazil', value: 8 },
  { label: 'India', value: 9 },
  { label: 'Spain', value: 10 },
  { label: 'Kyrgyzstan', value: 11 }
]

// Populate the form whenever the modal opens for a student.
watch(open, (isOpen) => {
  if (isOpen && props.student) {
    Object.assign(state, {
      student_number: props.student.student_number,
      first_name: props.student.first_name,
      last_name: props.student.last_name,
      gender: props.student.gender,
      date_of_birth: props.student.date_of_birth,
      nationality_id: props.student.nationality_id,
      supervisor_id: props.student.supervisor_id ?? undefined,
      phone: props.student.phone ?? '',
      status: props.student.status,
      department: props.student.department
    })
  }
})

const toast = useToast()
const config = useRuntimeConfig()

async function onSubmit(event: FormSubmitEvent<Schema>) {
  if (!props.student) return

  const data = event.data
  const payload = {
    student_number: data.student_number,
    first_name: data.first_name,
    last_name: data.last_name,
    gender: data.gender,
    date_of_birth: data.date_of_birth,
    nationality_id: data.nationality_id,
    supervisor_id: data.supervisor_id ?? null,
    phone: data.phone || null,
    status: data.status,
    department: data.department
  }

  loading.value = true
  try {
    const res = await $fetch<{ data: { first_name: string, last_name: string } }>(
      `${config.public.apiBase}/students/${props.student.id}`,
      { method: 'PATCH', body: payload }
    )

    toast.add({
      title: 'Student updated',
      description: `${res.data.first_name} ${res.data.last_name}`,
      color: 'success'
    })

    open.value = false
    emit('updated')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Could not update student',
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
    title="Edit student"
    :description="student ? `Update ${student.first_name} ${student.last_name}` : ''"
  >
    <template #body>
      <UForm
        :schema="schema"
        :state="state"
        class="space-y-4"
        @submit="onSubmit"
      >
        <div class="grid grid-cols-2 gap-4">
          <UFormField label="First name" name="first_name">
            <UInput v-model="state.first_name" class="w-full" />
          </UFormField>
          <UFormField label="Last name" name="last_name">
            <UInput v-model="state.last_name" class="w-full" />
          </UFormField>
        </div>

        <UFormField label="Student number" name="student_number">
          <UInput v-model="state.student_number" class="w-full" />
        </UFormField>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Gender" name="gender">
            <USelect
              v-model="state.gender"
              :items="genderItems"
              placeholder="Select"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Date of birth" name="date_of_birth">
            <UInput v-model="state.date_of_birth" type="date" class="w-full" />
          </UFormField>
        </div>

        <UFormField label="Nationality" name="nationality_id">
          <USelect
            v-model="state.nationality_id"
            :items="nationalityItems"
            placeholder="Select"
            class="w-full"
          />
        </UFormField>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Phone" name="phone">
            <UInput v-model="state.phone" class="w-full" />
          </UFormField>
          <UFormField label="Status" name="status">
            <USelect
              v-model="state.status"
              :items="statusItems"
              placeholder="Select"
              class="w-full"
            />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Department" name="department">
            <USelect
              v-model="state.department"
              :items="departmentItems"
              placeholder="Select"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Supervisor" name="supervisor_id" hint="Reviews enrollment requests">
            <USelectMenu
              v-model="state.supervisor_id"
              value-key="value"
              :items="userItems"
              placeholder="Select a user"
              class="w-full"
            />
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
            label="Save changes"
            color="primary"
            variant="solid"
            type="submit"
            :loading="loading"
          />
        </div>
      </UForm>
    </template>
  </UModal>
</template>
