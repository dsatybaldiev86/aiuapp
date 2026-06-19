<script setup lang="ts">
interface ImportResult {
  imported: number
  failed: number
  errors: { row: number, messages: string[] }[]
}

const emit = defineEmits<{ imported: [] }>()

const config = useRuntimeConfig()
const toast = useToast()

const open = ref(false)
const loading = ref(false)
const file = ref<File | null>(null)
const result = ref<ImportResult | null>(null)

const templateUrl = computed(() => `${config.public.apiBase}/students/template`)

watch(open, (isOpen) => {
  if (!isOpen) {
    file.value = null
    result.value = null
  }
})

function onFileChange(event: Event) {
  const target = event.target as HTMLInputElement
  file.value = target.files?.[0] ?? null
  result.value = null
}

async function onImport() {
  if (!file.value) {
    toast.add({ title: 'Choose a file first', color: 'warning' })
    return
  }

  const form = new FormData()
  form.append('file', file.value)

  loading.value = true
  try {
    const res = await $fetch<ImportResult>(`${config.public.apiBase}/students/import`, {
      method: 'POST',
      body: form
    })
    result.value = res

    if (res.imported > 0) {
      toast.add({
        title: `Imported ${res.imported} student${res.imported > 1 ? 's' : ''}`,
        description: res.failed > 0 ? `${res.failed} row(s) skipped — see details.` : undefined,
        color: res.failed > 0 ? 'warning' : 'success'
      })
      emit('imported')
    } else {
      toast.add({
        title: 'Nothing imported',
        description: `${res.failed} row(s) had errors — see details.`,
        color: 'error'
      })
    }
  } catch (err: unknown) {
    const e = err as { data?: { message?: string, errors?: Record<string, string[]> } }
    const firstError = e.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    toast.add({
      title: 'Import failed',
      description: firstError ?? e.data?.message ?? 'Could not process the file.',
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
    title="Import students"
    description="Upload an Excel (.xlsx) or CSV file to add students in bulk."
  >
    <UButton
      label="Import"
      icon="i-lucide-upload"
      color="neutral"
      variant="subtle"
    />

    <template #body>
      <div class="space-y-4">
        <div class="flex items-start gap-3 rounded-lg bg-elevated/50 p-3 text-sm">
          <UIcon name="i-lucide-info" class="size-5 shrink-0 text-primary mt-0.5" />
          <div class="space-y-1">
            <p class="text-muted">
              Use the template so the columns match. Required: <b>first_name, last_name, gender, date_of_birth, nationality</b>.
              Optional: phone, department, status, student_number (auto-filled if blank).
            </p>
            <UButton
              :to="templateUrl"
              target="_blank"
              external
              label="Download template"
              icon="i-lucide-download"
              size="xs"
              color="primary"
              variant="link"
              class="px-0"
            />
          </div>
        </div>

        <UFormField label="File" name="file">
          <input
            type="file"
            accept=".xlsx,.xls,.csv"
            class="block w-full text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-inverted hover:file:bg-primary/90 cursor-pointer"
            @change="onFileChange"
          >
        </UFormField>

        <!-- Result summary -->
        <div v-if="result" class="space-y-2">
          <div class="flex items-center gap-2 text-sm">
            <UBadge color="success" variant="subtle" :label="`Imported: ${result.imported}`" />
            <UBadge
              v-if="result.failed > 0"
              color="error"
              variant="subtle"
              :label="`Failed: ${result.failed}`"
            />
          </div>

          <div v-if="result.errors.length" class="max-h-48 overflow-auto rounded-lg border border-default divide-y divide-default text-sm">
            <div
              v-for="err in result.errors"
              :key="err.row"
              class="flex gap-2 px-3 py-1.5"
            >
              <span class="shrink-0 font-medium text-highlighted">Row {{ err.row }}:</span>
              <span class="text-error">{{ err.messages.join('; ') }}</span>
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-2">
          <UButton
            label="Close"
            color="neutral"
            variant="subtle"
            :disabled="loading"
            @click="open = false"
          />
          <UButton
            label="Import"
            icon="i-lucide-upload"
            color="primary"
            :loading="loading"
            :disabled="!file"
            @click="onImport"
          />
        </div>
      </div>
    </template>
  </UModal>
</template>
