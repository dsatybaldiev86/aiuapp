<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'
import type { ManagedUser, RoleOption } from '~/types'

const props = defineProps<{
  user: ManagedUser | null
  roles: RoleOption[]
}>()

const emit = defineEmits<{ updated: [] }>()

const open = defineModel<boolean>('open', { default: false })

const config = useRuntimeConfig()
const toast = useToast()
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
  status: z.enum(['active', 'inactive']),
  department: z.string().optional(),
  roles: z.array(z.number()).min(1, 'Select at least one role'),
  password: z.string().min(8, 'At least 8 characters').optional().or(z.literal(''))
})

type Schema = z.output<typeof schema>

const state = reactive<Partial<Schema>>({})

watch(open, (isOpen) => {
  if (isOpen && props.user) {
    Object.assign(state, {
      first_name: props.user.first_name,
      middle_name: props.user.middle_name ?? '',
      last_name: props.user.last_name,
      gender: props.user.gender ?? undefined,
      date_of_birth: props.user.date_of_birth ?? '',
      nationality_id: props.user.nationality_id ?? undefined,
      is_married: props.user.is_married ? 'yes' : 'no',
      phone: props.user.phone ?? '',
      email: props.user.email,
      status: props.user.status,
      department: props.user.department ?? '',
      roles: props.user.roles.map(r => r.id),
      password: ''
    })
  }
})

async function onSubmit(event: FormSubmitEvent<Schema>) {
  if (!props.user) return
  const d = event.data
  const payload: Record<string, unknown> = {
    first_name: d.first_name,
    middle_name: d.middle_name || null,
    last_name: d.last_name,
    gender: d.gender,
    date_of_birth: d.date_of_birth,
    nationality_id: d.nationality_id,
    is_married: d.is_married === 'yes',
    phone: d.phone,
    email: d.email,
    status: d.status,
    department: d.department || null,
    roles: d.roles
  }
  if (d.password) payload.password = d.password

  loading.value = true
  try {
    const res = await $fetch<{ data: { name: string } }>(`${config.public.apiBase}/users/${props.user.id}`, {
      method: 'PATCH',
      body: payload
    })
    toast.add({ title: 'User updated', description: res.data.name, color: 'success' })
    open.value = false
    emit('updated')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Could not update user',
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
    title="Edit user"
    :description="user ? `Update ${user.name}` : ''"
    :ui="{ content: 'max-w-2xl' }"
  >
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

        <div class="grid grid-cols-3 gap-3">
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
          <UFormField label="Status" name="status" required>
            <USelect
              v-model="state.status"
              :items="[{ label: 'Active', value: 'active' }, { label: 'Inactive', value: 'inactive' }]"
              class="w-full"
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
            <UInput v-model="state.phone" class="w-full" />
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

        <UFormField label="New password" name="password" hint="Leave blank to keep current">
          <UInput v-model="state.password" type="password" class="w-full" />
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
            label="Save changes"
            color="primary"
            type="submit"
            :loading="loading"
          />
        </div>
      </UForm>
    </template>
  </UModal>
</template>
