<script setup lang="ts">
import * as z from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'

useSeoMeta({ title: 'My Dashboard' })

interface StudentProfile {
  id: number
  student_number: string
  first_name: string
  last_name: string
  email: string
  gender: string | null
  date_of_birth: string | null
  department: string | null
  status: string | null
  nationality: string | null
  enrolled_at: string | null
  is_temporary_password: boolean
  last_login: string | null
}

const config = useRuntimeConfig()
const toast = useToast()
const { user, token, changePassword } = useAuth()

const authHeader = { Authorization: `Bearer ${token.value}` }

const { data, refresh } = await useFetch<{ student: StudentProfile }>(
  `${config.public.apiBase}/student/me`,
  { headers: authHeader, default: () => ({ student: null as unknown as StudentProfile }) }
)
const student = computed(() => data.value?.student ?? null)

// Supervisor decisions — surfaced as notices the student sees on login,
// and dismissible (the `unseen` flag is cleared server-side on acknowledge).
interface SectionStatus {
  id: number
  course_section: string
  status: string | null
  remarks: string | null
  unseen: boolean
}
const { data: sectionData, refresh: refreshSections } = await useFetch<{ sections: SectionStatus[] }>(
  `${config.public.apiBase}/student/sections`,
  {
    // Own key (so it doesn't collide with the Course Sections page) + always
    // revalidate, so notices reflect the latest supervisor decisions.
    key: 'student-dashboard-sections',
    headers: authHeader,
    default: () => ({ sections: [] }),
    getCachedData: () => undefined
  }
)
const rejected = computed(() => (sectionData.value?.sections ?? []).filter(s => s.unseen && s.status === 'rejected'))
const approved = computed(() => (sectionData.value?.sections ?? []).filter(s => s.unseen && s.status === 'supervisor_approved'))

const dismissing = ref(false)
async function dismiss(sections: SectionStatus[]) {
  dismissing.value = true
  try {
    await $fetch(`${config.public.apiBase}/student/sections/acknowledge`, {
      method: 'POST',
      headers: authHeader,
      body: { section_ids: sections.map(s => s.id) }
    })
    await refreshSections()
  } catch {
    toast.add({ title: 'Could not dismiss', color: 'error' })
  } finally {
    dismissing.value = false
  }
}

const showChangePassword = ref(false)
const pwLoading = ref(false)

const profileRows = computed(() => {
  const s = student.value
  if (!s) return []
  return [
    { label: 'Full name', value: `${s.first_name} ${s.last_name}` },
    { label: 'Student ID', value: s.student_number },
    { label: 'Email', value: s.email },
    { label: 'Department / Class', value: s.department ?? '—' },
    { label: 'Nationality', value: s.nationality ?? '—' },
    { label: 'Status', value: s.status ?? '—' },
    { label: 'Date of enrollment', value: s.enrolled_at ? s.enrolled_at.slice(0, 10) : '—' }
  ]
})

const schema = z.object({
  current_password: z.string().min(1, 'Required'),
  password: z.string().min(8, 'At least 8 characters'),
  password_confirmation: z.string().min(1, 'Required')
}).refine(d => d.password === d.password_confirmation, {
  message: 'Passwords do not match',
  path: ['password_confirmation']
})

type Schema = z.output<typeof schema>

const state = reactive<Partial<Schema>>({
  current_password: '',
  password: '',
  password_confirmation: ''
})

async function onChangePassword(event: FormSubmitEvent<Schema>) {
  pwLoading.value = true
  try {
    await changePassword(event.data.current_password, event.data.password, event.data.password_confirmation)
    toast.add({ title: 'Password changed', color: 'success' })
    showChangePassword.value = false
    state.current_password = ''
    state.password = ''
    state.password_confirmation = ''
    await refresh()
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Could not change password',
      description: firstError ?? e.data?.message ?? 'An error occurred.',
      color: 'error'
    })
  } finally {
    pwLoading.value = false
  }
}
</script>

<template>
  <UDashboardPanel id="student-home">
    <template #header>
      <UDashboardNavbar title="My Dashboard">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
        <template #right>
          <UButton
            label="Course Sections"
            icon="i-lucide-layers"
            color="neutral"
            variant="subtle"
            to="/student/sections"
          />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="max-w-3xl mx-auto w-full space-y-5">
        <div>
          <h1 class="text-xl font-semibold text-highlighted mb-1">
            Welcome, {{ user?.name }}
          </h1>
          <p class="text-sm text-muted">
            Here is your student profile.
          </p>
        </div>

        <!-- Approved enrollment notice -->
        <div
          v-if="approved.length"
          class="rounded-lg border border-success/30 bg-success/5 p-4 space-y-3"
        >
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-medium text-success">
              <UIcon name="i-lucide-circle-check" class="size-5 shrink-0" />
              <span>Selection approved</span>
            </div>
            <UButton
              icon="i-lucide-x"
              color="success"
              variant="ghost"
              size="xs"
              aria-label="Dismiss"
              :loading="dismissing"
              @click="dismiss(approved)"
            />
          </div>
          <p class="text-sm text-highlighted">
            Your course selection has been approved by your supervisor.
          </p>
          <ul class="space-y-1.5 text-sm">
            <li v-for="a in approved" :key="a.id">
              <span class="font-medium text-highlighted">{{ a.course_section }}</span>
            </li>
          </ul>
          <div class="flex items-center gap-2">
            <UButton
              label="View course selection"
              icon="i-lucide-layers"
              color="success"
              variant="subtle"
              size="xs"
              to="/student/sections"
            />
            <UButton
              label="Dismiss"
              color="neutral"
              variant="ghost"
              size="xs"
              :loading="dismissing"
              @click="dismiss(approved)"
            />
          </div>
        </div>

        <!-- Rejected enrollment notice -->
        <div
          v-if="rejected.length"
          class="rounded-lg border border-error/30 bg-error/5 p-4 space-y-3"
        >
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-medium text-error">
              <UIcon name="i-lucide-circle-x" class="size-5 shrink-0" />
              <span>Enrollment update</span>
            </div>
            <UButton
              icon="i-lucide-x"
              color="error"
              variant="ghost"
              size="xs"
              aria-label="Dismiss"
              :loading="dismissing"
              @click="dismiss(rejected)"
            />
          </div>
          <ul class="space-y-1.5 text-sm">
            <li v-for="r in rejected" :key="r.id">
              <span class="font-medium text-highlighted">{{ r.course_section }}</span>:
              your enrollment has been rejected due to:
              <span class="text-error">{{ r.remarks || 'no reason provided' }}</span>
            </li>
          </ul>
          <div class="flex items-center gap-2">
            <UButton
              label="Review course selection"
              icon="i-lucide-layers"
              color="error"
              variant="subtle"
              size="xs"
              to="/student/sections"
            />
            <UButton
              label="Dismiss"
              color="neutral"
              variant="ghost"
              size="xs"
              :loading="dismissing"
              @click="dismiss(rejected)"
            />
          </div>
        </div>

        <!-- Temporary password notice -->
        <UAlert
          v-if="student?.is_temporary_password"
          color="warning"
          variant="subtle"
          icon="i-lucide-triangle-alert"
          title="You're using a temporary password"
          description="Please change your password to keep your account secure."
        >
          <template #actions>
            <UButton
              :label="showChangePassword ? 'Hide' : 'Change password'"
              color="warning"
              variant="solid"
              size="xs"
              @click="showChangePassword = !showChangePassword"
            />
          </template>
        </UAlert>

        <!-- Change password form -->
        <UCard v-if="showChangePassword">
          <template #header>
            <span class="font-medium text-highlighted">Change password</span>
          </template>
          <UForm
            :schema="schema"
            :state="state"
            class="space-y-4"
            @submit="onChangePassword"
          >
            <UFormField label="Current password" name="current_password">
              <UInput v-model="state.current_password" type="password" class="w-full" />
            </UFormField>
            <UFormField label="New password" name="password">
              <UInput v-model="state.password" type="password" class="w-full" />
            </UFormField>
            <UFormField label="Confirm new password" name="password_confirmation">
              <UInput v-model="state.password_confirmation" type="password" class="w-full" />
            </UFormField>
            <div class="flex justify-end">
              <UButton type="submit" label="Update password" :loading="pwLoading" />
            </div>
          </UForm>
        </UCard>

        <!-- Read-only profile -->
        <UCard>
          <template #header>
            <span class="font-medium text-highlighted">My profile</span>
          </template>
          <dl class="divide-y divide-default">
            <div
              v-for="row in profileRows"
              :key="row.label"
              class="flex items-center justify-between py-2.5 text-sm"
            >
              <dt class="text-muted">
                {{ row.label }}
              </dt>
              <dd class="font-medium text-highlighted">
                {{ row.value }}
              </dd>
            </div>
          </dl>
        </UCard>

        <p class="text-xs text-muted text-center">
          This is a read-only view. Contact your administrator to update your details.
        </p>
      </div>
    </template>
  </UDashboardPanel>
</template>
