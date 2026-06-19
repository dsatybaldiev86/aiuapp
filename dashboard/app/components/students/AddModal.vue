<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'
import type { UserOption } from '~/types'

const props = defineProps<{
  userOptions: UserOption[]
}>()

const emit = defineEmits<{ created: [] }>()

const userItems = computed(() => props.userOptions.map(u => ({ label: u.code ? `${u.name} (${u.code})` : u.name, value: u.id })))

const schema = z.object({
  // Optional — the backend auto-generates it when left blank.
  student_number: z.string().optional(),
  first_name: z.string().min(2, 'Too short'),
  last_name: z.string().min(2, 'Too short'),
  gender: z.enum(['male', 'female', 'other']),
  date_of_birth: z.string().min(1, 'Required'),
  nationality_id: z.number().int().positive(),
  supervisor_id: z.number().int().positive().optional(),
  phone: z.string().optional(),
  status: z.enum(['active', 'inactive', 'graduated', 'suspended']),
  // Optional — the backend assigns a random department when left blank.
  department: z.enum(['COM', 'MAT', 'EEAIR', 'IEMIT']).optional()
})
const open = ref(false)
const loading = ref(false)

type Schema = z.output<typeof schema>

const initialState = (): Partial<Schema> => ({
  student_number: '',
  first_name: '',
  last_name: '',
  gender: undefined,
  date_of_birth: '',
  nationality_id: undefined,
  supervisor_id: undefined,
  phone: '',
  status: 'active',
  department: undefined
})

const state = reactive<Partial<Schema>>(initialState())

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

const toast = useToast()
const config = useRuntimeConfig()

async function onSubmit(event: FormSubmitEvent<Schema>) {
  const data = event.data

  // Build payload, omitting empty optional fields so they don't fail backend validation.
  const payload: Record<string, unknown> = {
    first_name: data.first_name,
    last_name: data.last_name,
    gender: data.gender,
    date_of_birth: data.date_of_birth,
    nationality_id: data.nationality_id,
    status: data.status
  }
  if (data.student_number) payload.student_number = data.student_number
  if (data.phone) payload.phone = data.phone
  if (data.department) payload.department = data.department
  if (data.supervisor_id) payload.supervisor_id = data.supervisor_id

  loading.value = true
  try {
    const res = await $fetch<{ data: { first_name: string, last_name: string, student_number: string } }>(
      `${config.public.apiBase}/students`,
      { method: 'POST', body: payload }
    )

    toast.add({
      title: 'Student added',
      description: `${res.data.first_name} ${res.data.last_name} (${res.data.student_number})`,
      color: 'success'
    })

    Object.assign(state, initialState())
    open.value = false
    emit('created')
  } catch (err: unknown) {
    // Surface backend validation / server errors.
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Could not add student',
      description: firstError ?? e.data?.message ?? 'An unexpected error occurred.',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <UModal v-model:open="open" title="New student" description="Add a new student to the database">
    <UButton label="New student" icon="i-lucide-plus" />

    <template #body>
      <UForm
        :schema="schema"
        :state="state"
        class="space-y-4"
        @submit="onSubmit"
      >
        <div class="grid grid-cols-2 gap-4">
          <UFormField label="First name" placeholder="John" name="first_name">
            <UInput v-model="state.first_name" class="w-full" />
          </UFormField>
          <UFormField label="Last name" placeholder="Doe" name="last_name">
            <UInput v-model="state.last_name" class="w-full" />
          </UFormField>
        </div>

        <UFormField label="Student number" name="student_number" hint="Optional — auto-generated if blank">
          <UInput v-model="state.student_number" placeholder="Auto-generated" class="w-full" />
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
          <UFormField label="Phone" placeholder="+1 202 555 0114" name="phone">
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
          <UFormField label="Department" name="department" hint="Optional — random if blank">
            <USelect
              v-model="state.department"
              :items="departmentItems"
              placeholder="Random"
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
            label="Create"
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
