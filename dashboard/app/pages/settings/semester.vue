<script setup lang="ts">
import type { Semester } from '~/types'

const config = useRuntimeConfig()
const toast = useToast()

const { data: semesters, refresh } = await useFetch<Semester[]>(`${config.public.apiBase}/semesters`, {
  default: () => []
})
const { data: current, refresh: refreshCurrent } = await useFetch<Semester | null>(`${config.public.apiBase}/semesters/current`, {
  default: () => null
})

const semesterItems = computed(() => semesters.value.map(s => ({ label: s.name, value: s.id })))
const selectedId = ref<number | undefined>(current.value?.id ?? undefined)
watch(current, c => (selectedId.value = c?.id ?? undefined))

const saving = ref(false)
async function setCurrent() {
  if (!selectedId.value) return
  saving.value = true
  try {
    await $fetch(`${config.public.apiBase}/semesters/${selectedId.value}/set-current`, { method: 'POST' })
    await Promise.all([refreshCurrent(), refresh()])
    toast.add({ title: 'Current semester updated', description: current.value?.name, color: 'success' })
  } catch {
    toast.add({ title: 'Could not update semester', color: 'error' })
  } finally {
    saving.value = false
  }
}

const termItems = [
  { label: 'Spring', value: 'spring' },
  { label: 'Summer', value: 'summer' },
  { label: 'Fall', value: 'fall' }
]
const addState = reactive<{ term: string, year: number | undefined }>({ term: 'fall', year: undefined })
const adding = ref(false)

async function addSemester() {
  if (!addState.year) {
    toast.add({ title: 'Enter a year', color: 'warning' })
    return
  }
  adding.value = true
  try {
    await $fetch(`${config.public.apiBase}/semesters`, {
      method: 'POST',
      body: { term: addState.term, year: Number(addState.year) }
    })
    await refresh()
    toast.add({ title: 'Semester added', color: 'success' })
    addState.year = undefined
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({ title: 'Could not add semester', description: firstError ?? e.data?.message, color: 'error' })
  } finally {
    adding.value = false
  }
}
</script>

<template>
  <UPageCard
    title="Current semester"
    description="Select the semester the institution is currently in."
    variant="subtle"
  >
    <div class="flex items-end gap-3 w-full max-w-md">
      <UFormField label="Semester" class="flex-1">
        <USelect v-model="selectedId" :items="semesterItems" class="w-full" />
      </UFormField>
      <UButton label="Set as current" :loading="saving" @click="setCurrent" />
    </div>

    <template #footer>
      <p class="text-sm text-muted">
        Currently active:
        <span class="font-medium text-highlighted">{{ current?.name ?? '—' }}</span>
      </p>
    </template>
  </UPageCard>

  <UPageCard
    title="Add semester"
    description="Create a new semester so it appears in the list above."
    variant="subtle"
  >
    <div class="flex items-end gap-3 w-full max-w-md">
      <UFormField label="Term" class="flex-1">
        <USelect v-model="addState.term" :items="termItems" class="w-full" />
      </UFormField>
      <UFormField label="Year" class="flex-1">
        <UInput
          v-model="addState.year"
          type="number"
          placeholder="2028"
          class="w-full"
        />
      </UFormField>
      <UButton
        label="Add"
        color="neutral"
        :loading="adding"
        @click="addSemester"
      />
    </div>
  </UPageCard>
</template>
