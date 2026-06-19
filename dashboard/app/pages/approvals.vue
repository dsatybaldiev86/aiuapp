<script setup lang="ts">
interface PendingSection {
  id: number
  course_section: string | null
  course_title: string | null
}

interface PendingStudent {
  student_id: number
  student: string | null
  student_number: string | null
  department: string | null
  requested_at: string | null
  sections: PendingSection[]
}

const config = useRuntimeConfig()
const toast = useToast()
const { user } = useAuth()

const supervisorId = computed(() => user.value?.id)

const { data, refresh } = await useFetch<PendingStudent[]>(`${config.public.apiBase}/enrollments/pending`, {
  query: { supervisor_id: supervisorId },
  default: () => []
})

const busyId = ref<number | null>(null)

async function approveAll(item: PendingStudent) {
  busyId.value = item.student_id
  try {
    const res = await $fetch<{ count: number }>(`${config.public.apiBase}/enrollments/approve`, {
      method: 'POST',
      body: { reviewer_id: user.value?.id, ids: item.sections.map(s => s.id) }
    })
    toast.add({
      title: 'Selection approved',
      description: `${item.student} — ${res.count} course${res.count === 1 ? '' : 's'}`,
      color: 'success'
    })
    await refresh()
  } catch {
    toast.add({ title: 'Could not approve', color: 'error' })
  } finally {
    busyId.value = null
  }
}

// Reject modal — one reason applies to the student's whole selection.
const rejectOpen = ref(false)
const rejecting = ref<PendingStudent | null>(null)
const rejectRemarks = ref('')
const rejectLoading = ref(false)

function openReject(item: PendingStudent) {
  rejecting.value = item
  rejectRemarks.value = ''
  rejectOpen.value = true
}

async function confirmReject() {
  if (!rejecting.value) return
  if (!rejectRemarks.value.trim()) {
    toast.add({ title: 'A reason is required to reject', color: 'warning' })
    return
  }
  rejectLoading.value = true
  try {
    await $fetch(`${config.public.apiBase}/enrollments/reject`, {
      method: 'POST',
      body: {
        reviewer_id: user.value?.id,
        ids: rejecting.value.sections.map(s => s.id),
        remarks: rejectRemarks.value
      }
    })
    toast.add({ title: 'Selection rejected', description: rejecting.value.student ?? undefined, color: 'warning' })
    rejectOpen.value = false
    await refresh()
  } catch (err: unknown) {
    const e = err as { data?: { message?: string } }
    toast.add({ title: 'Could not reject', description: e.data?.message, color: 'error' })
  } finally {
    rejectLoading.value = false
  }
}
</script>

<template>
  <UDashboardPanel id="approvals">
    <template #header>
      <UDashboardNavbar title="Approvals">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <p class="text-sm text-muted">
        Course selections from students you supervise. Review each student's full
        selection and approve or reject it in one action.
      </p>

      <div v-if="data && data.length" class="space-y-3 mt-2">
        <UCard
          v-for="item in data"
          :key="item.student_id"
          :ui="{ body: 'space-y-3' }"
        >
          <template #header>
            <div class="flex items-center justify-between gap-4">
              <div class="min-w-0">
                <p class="font-medium text-highlighted">
                  {{ item.student }}
                  <span class="text-muted font-normal">({{ item.student_number }})</span>
                </p>
                <p class="text-xs text-muted">
                  {{ item.sections.length }} course{{ item.sections.length === 1 ? '' : 's' }} selected
                  <span v-if="item.department"> · {{ item.department }}</span>
                </p>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <UButton
                  label="Reject"
                  color="error"
                  variant="subtle"
                  :disabled="busyId === item.student_id"
                  @click="openReject(item)"
                />
                <UButton
                  label="Approve all"
                  color="primary"
                  icon="i-lucide-check"
                  :loading="busyId === item.student_id"
                  @click="approveAll(item)"
                />
              </div>
            </div>
          </template>

          <ul class="divide-y divide-default">
            <li
              v-for="s in item.sections"
              :key="s.id"
              class="flex items-center gap-3 py-2 text-sm"
            >
              <UIcon name="i-lucide-book-open" class="size-4 text-muted shrink-0" />
              <span class="font-medium text-highlighted">{{ s.course_section }}</span>
              <span class="text-muted truncate">{{ s.course_title }}</span>
            </li>
          </ul>
        </UCard>
      </div>

      <UCard v-else class="mt-2">
        <p class="text-sm text-muted text-center py-4">
          No pending requests. 🎉
        </p>
      </UCard>

      <UModal
        v-model:open="rejectOpen"
        title="Reject selection"
        :description="rejecting ? `${rejecting.student} — ${rejecting.sections.length} course(s)` : ''"
      >
        <template #body>
          <UFormField label="Reason for rejection" required>
            <UTextarea
              v-model="rejectRemarks"
              placeholder="Explain why this selection is rejected. The student will see this."
              class="w-full"
              :rows="4"
              autofocus
            />
          </UFormField>
          <div class="flex justify-end gap-2 mt-4">
            <UButton
              label="Cancel"
              color="neutral"
              variant="subtle"
              :disabled="rejectLoading"
              @click="rejectOpen = false"
            />
            <UButton
              label="Reject selection"
              color="error"
              :loading="rejectLoading"
              @click="confirmReject"
            />
          </div>
        </template>
      </UModal>
    </template>
  </UDashboardPanel>
</template>
