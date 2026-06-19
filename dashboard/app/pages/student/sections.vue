<script setup lang="ts">
useSeoMeta({ title: 'Course Sections' })

type EnrollmentStatus = 'pending' | 'supervisor_approved' | 'approved' | 'rejected'

interface StudentSection {
  id: number
  course_code: string
  course_title: string
  course_section: string
  instructor: string | null
  faculty: string | null
  available_seats: number
  registers: number
  is_full: boolean
  status: EnrollmentStatus | null
  remarks: string | null
  unseen: boolean
}

const statusMeta: Record<EnrollmentStatus, { label: string, color: 'warning' | 'success' | 'error' }> = {
  pending: { label: 'Pending review', color: 'warning' },
  supervisor_approved: { label: 'Approved by supervisor', color: 'success' },
  approved: { label: 'Approved', color: 'success' },
  rejected: { label: 'Rejected', color: 'error' }
}

const config = useRuntimeConfig()
const toast = useToast()
const { token } = useAuth()

const authHeader = { Authorization: `Bearer ${token.value}` }

const { data, refresh } = await useFetch<{ semester: string | null, sections: StudentSection[] }>(
  `${config.public.apiBase}/student/sections`,
  {
    // Distinct key + always-revalidate so the page reflects the current
    // status every visit (never a stale cached snapshot).
    key: 'student-sections-page',
    headers: authHeader,
    default: () => ({ semester: null, sections: [] }),
    getCachedData: () => undefined
  }
)

const rejectedSections = computed(() => (data.value?.sections ?? []).filter(s => s.unseen && s.status === 'rejected'))
const approvedSections = computed(() => (data.value?.sections ?? []).filter(s => s.unseen && s.status === 'supervisor_approved'))

const busyId = ref<number | null>(null)
const dismissing = ref(false)

async function dismiss(sections: StudentSection[]) {
  dismissing.value = true
  try {
    await $fetch(`${config.public.apiBase}/student/sections/acknowledge`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: { section_ids: sections.map(s => s.id) }
    })
    await refresh()
  } catch {
    toast.add({ title: 'Could not dismiss', color: 'error' })
  } finally {
    dismissing.value = false
  }
}

async function enroll(section: StudentSection) {
  busyId.value = section.id
  try {
    await $fetch(`${config.public.apiBase}/student/sections/${section.id}/enroll`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` }
    })
    toast.add({ title: 'Request submitted', description: `${section.course_section} — awaiting supervisor review`, color: 'success' })
    await refresh()
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({ title: 'Could not request', description: firstError ?? e.data?.message, color: 'error' })
  } finally {
    busyId.value = null
  }
}

async function drop(section: StudentSection) {
  busyId.value = section.id
  try {
    await $fetch(`${config.public.apiBase}/student/sections/${section.id}/enroll`, {
      method: 'DELETE',
      headers: { Authorization: `Bearer ${token.value}` }
    })
    toast.add({ title: 'Request withdrawn', description: section.course_section, color: 'warning' })
    await refresh()
  } catch {
    toast.add({ title: 'Could not withdraw request', color: 'error' })
  } finally {
    busyId.value = null
  }
}
</script>

<template>
  <UDashboardPanel id="student-sections">
    <template #header>
      <UDashboardNavbar title="Course Sections">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="max-w-3xl mx-auto w-full space-y-4">
        <p class="text-sm text-muted">
          {{ data?.semester ? `Available for ${data.semester}` : 'No active semester' }}
        </p>

        <!-- Summary of any supervisor-approved selections -->
        <UAlert
          v-if="approvedSections.length"
          color="success"
          variant="subtle"
          icon="i-lucide-circle-check"
          title="Your course selection has been approved by your supervisor"
          :description="`${approvedSections.length} course${approvedSections.length === 1 ? '' : 's'} approved.`"
        >
          <template #actions>
            <UButton
              label="Dismiss"
              color="success"
              variant="ghost"
              size="xs"
              :loading="dismissing"
              @click="dismiss(approvedSections)"
            />
          </template>
        </UAlert>

        <!-- Summary of any rejected selections -->
        <UAlert
          v-if="rejectedSections.length"
          color="error"
          variant="subtle"
          icon="i-lucide-triangle-alert"
          :title="`${rejectedSections.length} of your course selection${rejectedSections.length === 1 ? ' was' : 's were'} rejected`"
          description="Please read the reason on each rejected course below and choose an alternative."
        >
          <template #actions>
            <UButton
              label="Dismiss"
              color="error"
              variant="ghost"
              size="xs"
              :loading="dismissing"
              @click="dismiss(rejectedSections)"
            />
          </template>
        </UAlert>

        <div v-if="data?.sections.length" class="space-y-2">
          <div
            v-for="s in data.sections"
            :key="s.id"
            class="rounded-lg border border-default bg-default p-3"
          >
            <div class="flex items-center justify-between gap-4">
              <div class="min-w-0">
                <p class="font-medium text-highlighted">
                  {{ s.course_section }}
                  <UBadge
                    v-if="s.status"
                    :color="statusMeta[s.status].color"
                    variant="subtle"
                    size="sm"
                    class="ml-1"
                  >
                    {{ statusMeta[s.status].label }}
                  </UBadge>
                </p>
                <p class="text-sm text-muted truncate">
                  {{ s.course_title }}
                  <span v-if="s.instructor"> · {{ s.instructor }}</span>
                  <span v-if="s.faculty"> · {{ s.faculty }}</span>
                </p>
                <p class="text-xs text-muted">
                  Seats: {{ s.registers }}/{{ s.available_seats }}
                </p>
              </div>
              <div class="shrink-0">
                <UButton
                  v-if="s.status === 'pending' || s.status === 'supervisor_approved' || s.status === 'approved'"
                  label="Withdraw"
                  color="error"
                  variant="subtle"
                  :loading="busyId === s.id"
                  @click="drop(s)"
                />
                <UButton
                  v-else-if="s.status === 'rejected'"
                  label="Request again"
                  color="primary"
                  :loading="busyId === s.id"
                  @click="enroll(s)"
                />
                <UButton
                  v-else
                  :label="s.is_full ? 'Full' : 'Request enrollment'"
                  :color="s.is_full ? 'neutral' : 'primary'"
                  :variant="s.is_full ? 'subtle' : 'solid'"
                  :disabled="s.is_full"
                  :loading="busyId === s.id"
                  @click="enroll(s)"
                />
              </div>
            </div>

            <!-- Rejection message from the supervisor -->
            <div
              v-if="s.status === 'rejected' && s.remarks"
              class="mt-3 flex gap-2 rounded-md bg-error/10 p-2.5 text-sm text-error"
            >
              <UIcon name="i-lucide-circle-x" class="size-4 shrink-0 mt-0.5" />
              <span>
                Your enrollment has been rejected due to: <span class="font-medium">{{ s.remarks }}</span>
              </span>
            </div>
          </div>
        </div>

        <UCard v-else>
          <p class="text-sm text-muted text-center py-4">
            No course sections are available yet.
          </p>
        </UCard>
      </div>
    </template>
  </UDashboardPanel>
</template>
