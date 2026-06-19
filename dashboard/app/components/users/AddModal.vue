<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'
import type { RoleOption } from '~/types'

const props = defineProps<{
  roles: RoleOption[]
}>()

const emit = defineEmits<{ created: [] }>()

const config = useRuntimeConfig()
const toast = useToast()

const open = ref(false)
const loading = ref(false)

const { data: nationalities } = await useFetch<{ data: { id: number, name: string }[] }>(
  `${config.public.apiBase}/nationalities`,
  { default: () => ({ data: [] }) }
)
const nationalityItems = computed(() => (nationalities.value?.data ?? []).map(n => ({ label: n.name, value: n.id })))
const roleItems = computed(() => props.roles.map(r => ({ label: r.name, value: r.id })))

const departmentItems = [
  { label: '— None —', value: '' },
  { label: 'COM', value: 'COM' },
  { label: 'MAT', value: 'MAT' },
  { label: 'EEAIR', value: 'EEAIR' },
  { label: 'IEMIT', value: 'IEMIT' }
]

const schema = z.object({
  first_name: z.string().min(1, 'Required'),
  middle_name: z.string().optional(),
  last_name: z.string().min(1, 'Required'),
  gender: z.enum(['male', 'female']),
  date_of_birth: z.string().min(1, 'Required'),
  nationality_id: z.number().int().positive(),
  is_married: z.enum(['yes', 'no']),
  phone: z.string().min(3, 'Required'),
  email: z.string().email('Invalid email'),
  password: z.string().min(8, 'At least 8 characters'),
  password_confirmation: z.string().min(1, 'Required'),
  department: z.string().optional(),
  roles: z.array(z.number()).min(1, 'Select at least one role')
}).refine(d => d.password === d.password_confirmation, {
  message: 'Passwords do not match',
  path: ['password_confirmation']
})

type Schema = z.output<typeof schema>

const initialState = (): Partial<Schema> => ({
  first_name: '',
  middle_name: '',
  last_name: '',
  gender: undefined,
  date_of_birth: '',
  nationality_id: undefined,
  is_married: 'no',
  phone: '',
  email: '',
  password: '',
  password_confirmation: '',
  department: '',
  roles: []
})

const state = reactive<Partial<Schema>>(initialState())

async function onSubmit(event: FormSubmitEvent<Schema>) {
  const d = event.data
  loading.value = true
  try {
    const res = await $fetch<{ data: { name: string, username: string } }>(`${config.public.apiBase}/users`, {
      method: 'POST',
      body: {
        first_name: d.first_name,
        middle_name: d.middle_name || null,
        last_name: d.last_name,
        gender: d.gender,
        date_of_birth: d.date_of_birth,
        nationality_id: d.nationality_id,
        is_married: d.is_married === 'yes',
        phone: d.phone,
        email: d.email,
        password: d.password,
        department: d.department || null,
        roles: d.roles
      }
    })
    toast.add({ title: 'User registered', description: `${res.data.name} (username: ${res.data.username})`, color: 'success' })
    Object.assign(state, initialState())
    open.value = false
    emit('created')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Could not register user',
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
    title="Register User"
    description="Create a staff/user account"
    :ui="{ content: 'max-w-2xl' }"
  >
    <UButton label="Create" icon="i-lucide-plus" />

    <template #body>
      <UForm
        :schema="schema"
        :state="state"
        class="space-y-4"
        @submit="onSubmit"
      >
        <div class="grid grid-cols-3 gap-3">
          <UFormField label="First name" name="first_name" required>
            <UInput v-model="state.first_name" class="w-full" />
          </UFormField>
          <UFormField label="Middle name" name="middle_name">
            <UInput v-model="state.middle_name" class="w-full" />
          </UFormField>
          <UFormField label="Last name" name="last_name" required>
            <UInput v-model="state.last_name" class="w-full" />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <UFormField label="Gender" name="gender" required>
            <URadioGroup
              v-model="state.gender"
              orientation="horizontal"
              :items="[{ label: 'Male', value: 'male' }, { label: 'Female', value: 'female' }]"
            />
          </UFormField>
          <UFormField label="Married?" name="is_married" required>
            <URadioGroup
              v-model="state.is_married"
              orientation="horizontal"
              :items="[{ label: 'Yes', value: 'yes' }, { label: 'No', value: 'no' }]"
            />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <UFormField label="Date of birth" name="date_of_birth" required>
            <UInput v-model="state.date_of_birth" type="date" class="w-full" />
          </UFormField>
          <UFormField label="Nationality" name="nationality_id" required>
            <USelect
              v-model="state.nationality_id"
              :items="nationalityItems"
              placeholder="Select"
              class="w-full"
            />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <UFormField label="Phone number" name="phone" required>
            <UInput v-model="state.phone" placeholder="+855 ..." class="w-full" />
          </UFormField>
          <UFormField label="Email" name="email" required>
            <UInput v-model="state.email" type="email" class="w-full" />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <UFormField label="Roles" name="roles" required>
            <USelectMenu
              v-model="state.roles"
              multiple
              value-key="value"
              :items="roleItems"
              placeholder="Select one or more roles"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Department" name="department" hint="For Head of Department">
            <USelect v-model="state.department" :items="departmentItems" class="w-full" />
          </UFormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <UFormField label="Password" name="password" required>
            <UInput v-model="state.password" type="password" class="w-full" />
          </UFormField>
          <UFormField label="Confirm password" name="password_confirmation" required>
            <UInput v-model="state.password_confirmation" type="password" class="w-full" />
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
            label="Register User"
            color="primary"
            type="submit"
            :loading="loading"
          />
        </div>
      </UForm>
    </template>
  </UModal>
</template>
