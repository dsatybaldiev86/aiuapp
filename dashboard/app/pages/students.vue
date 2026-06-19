<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import { upperFirst } from 'scule'
import { getPaginationRowModel } from '@tanstack/table-core'
import type { Row, Table } from '@tanstack/table-core'
import type { Student, UserOption } from '~/types'

const UButton = resolveComponent('UButton')
const UDropdownMenu = resolveComponent('UDropdownMenu')
const UCheckbox = resolveComponent('UCheckbox')

const toast = useToast()
const table = useTemplateRef<{ tableApi: Table<Student> }>('table')

const editingStudent = ref<Student | null>(null)
const editOpen = ref(false)

function openEdit(student: Student) {
  editingStudent.value = student
  editOpen.value = true
}

// --- Generate credentials (welcome PDF) ---
const credLoading = ref(false)
const credConfirmOpen = ref(false)
const credStudent = ref<Student | null>(null)

async function downloadCredentials(student: Student) {
  credLoading.value = true
  try {
    const blob = await $fetch<Blob>(`${config.public.apiBase}/students/${student.id}/credentials`, {
      method: 'POST',
      responseType: 'blob'
    })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `credentials-${student.student_number}.pdf`
    document.body.appendChild(a)
    a.click()
    a.remove()
    URL.revokeObjectURL(url)

    toast.add({
      title: 'Credentials generated',
      description: `Welcome PDF downloaded for ${student.first_name} ${student.last_name}.`,
      color: 'success'
    })
    refresh()
  } catch {
    toast.add({ title: 'Could not generate credentials', color: 'error' })
  } finally {
    credLoading.value = false
    credConfirmOpen.value = false
  }
}

function onGenerateCredentials(student: Student) {
  if (student.has_credentials) {
    // Existing credentials → confirm before resetting the password.
    credStudent.value = student
    credConfirmOpen.value = true
  } else {
    downloadCredentials(student)
  }
}

const nationalities: Record<number, string> = {
  1: 'United States',
  2: 'United Kingdom',
  3: 'France',
  4: 'Germany',
  5: 'Japan',
  6: 'Australia',
  7: 'Canada',
  8: 'Brazil',
  9: 'India',
  10: 'Spain',
  11: 'Kyrgyzstan'
}

const columnFilters = ref([{
  id: 'name',
  value: ''
}])
const columnVisibility = ref()
const rowSelection = ref({})

// Fetch students from the Laravel API. The table paginates/filters client-side,
// so we pull a large page in one request and unwrap the paginated payload.
const config = useRuntimeConfig()
const { data, status, refresh } = await useFetch(`${config.public.apiBase}/students`, {
  query: { per_page: 100 },
  lazy: true,
  transform: (res: { data: Student[] }) => res.data
})

const { data: userOptions } = await useFetch<UserOption[]>(`${config.public.apiBase}/users/options`, {
  default: () => []
})

function getRowItems(row: Row<Student>) {
  return [
    {
      type: 'label',
      label: 'Actions'
    },
    {
      label: 'Copy student number',
      icon: 'i-lucide-copy',
      onSelect() {
        navigator.clipboard.writeText(row.original.student_number)
        toast.add({
          title: 'Copied to clipboard',
          description: 'Student number copied to clipboard'
        })
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Edit student',
      icon: 'i-lucide-pencil',
      onSelect() {
        openEdit(row.original)
      }
    },
    {
      label: 'Generate credentials',
      icon: 'i-lucide-key-round',
      onSelect() {
        onGenerateCredentials(row.original)
      }
    },
    {
      type: 'separator'
    },
    {
      label: 'Delete student',
      icon: 'i-lucide-trash',
      color: 'error',
      async onSelect() {
        try {
          await $fetch(`${config.public.apiBase}/students/${row.original.id}`, { method: 'DELETE' })
          toast.add({
            title: 'Student deleted',
            description: `${row.original.first_name} ${row.original.last_name}`,
            color: 'success'
          })
          refresh()
        } catch {
          toast.add({ title: 'Could not delete student', color: 'error' })
        }
      }
    }
  ]
}

const columns: TableColumn<Student>[] = [
  {
    id: 'select',
    header: ({ table }) =>
      h(UCheckbox, {
        'modelValue': table.getIsSomePageRowsSelected()
          ? 'indeterminate'
          : table.getIsAllPageRowsSelected(),
        'onUpdate:modelValue': (value: boolean | 'indeterminate') =>
          table.toggleAllPageRowsSelected(!!value),
        'ariaLabel': 'Select all'
      }),
    cell: ({ row }) =>
      h(UCheckbox, {
        'modelValue': row.getIsSelected(),
        'onUpdate:modelValue': (value: boolean | 'indeterminate') => row.toggleSelected(!!value),
        'ariaLabel': 'Select row'
      })
  },
  {
    accessorKey: 'student_number',
    header: 'Student #'
  },
  {
    id: 'name',
    header: 'Name',
    // Combined value so the search box matches name, email, or student number.
    accessorFn: row => `${row.first_name} ${row.last_name} ${row.email} ${row.student_number} ${row.department}`,
    filterFn: 'includesString',
    cell: ({ row }) => h('p', { class: 'font-medium text-highlighted' }, `${row.original.first_name} ${row.original.last_name}`)
  },
  {
    accessorKey: 'email',
    header: ({ column }) => {
      const isSorted = column.getIsSorted()

      return h(UButton, {
        color: 'neutral',
        variant: 'ghost',
        label: 'Email',
        icon: isSorted
          ? isSorted === 'asc'
            ? 'i-lucide-arrow-up-narrow-wide'
            : 'i-lucide-arrow-down-wide-narrow'
          : 'i-lucide-arrow-up-down',
        class: '-mx-2.5',
        onClick: () => column.toggleSorting(column.getIsSorted() === 'asc')
      })
    }
  },
  {
    accessorKey: 'phone',
    header: 'Phone',
    cell: ({ row }) => row.original.phone
  },
  {
    accessorKey: 'gender',
    header: 'Gender',
    cell: ({ row }) => h('span', { class: 'capitalize' }, row.original.gender)
  },
  {
    accessorKey: 'date_of_birth',
    header: 'Date of birth',
    cell: ({ row }) => row.original.date_of_birth
  },
  {
    accessorKey: 'nationality_id',
    header: 'Nationality',
    cell: ({ row }) => nationalities[row.original.nationality_id] ?? '—'
  },
  {
    accessorKey: 'status',
    header: 'Status',
    filterFn: 'equals',
    cell: ({ row }) => h('span', { class: 'capitalize' }, row.original.status)
  },
  {
    accessorKey: 'department',
    header: 'Department',
    filterFn: 'equals',
    cell: ({ row }) => row.original.department
  },
  {
    id: 'actions',
    cell: ({ row }) => {
      return h(
        'div',
        { class: 'text-right' },
        h(
          UDropdownMenu,
          {
            content: {
              align: 'end'
            },
            items: getRowItems(row)
          },
          () =>
            h(UButton, {
              icon: 'i-lucide-ellipsis-vertical',
              color: 'neutral',
              variant: 'ghost',
              class: 'ml-auto'
            })
        )
      )
    }
  }
]

const statusFilter = ref('all')

watch(() => statusFilter.value, (newVal) => {
  if (!table?.value?.tableApi) return

  const statusColumn = table.value.tableApi.getColumn('status')
  if (!statusColumn) return

  if (newVal === 'all') {
    statusColumn.setFilterValue(undefined)
  } else {
    statusColumn.setFilterValue(newVal)
  }
})

const departmentFilter = ref('all')

watch(() => departmentFilter.value, (newVal) => {
  if (!table?.value?.tableApi) return

  const departmentColumn = table.value.tableApi.getColumn('department')
  if (!departmentColumn) return

  departmentColumn.setFilterValue(newVal === 'all' ? undefined : newVal)
})

const search = computed({
  get: (): string => {
    return (table.value?.tableApi?.getColumn('name')?.getFilterValue() as string) || ''
  },
  set: (value: string) => {
    table.value?.tableApi?.getColumn('name')?.setFilterValue(value || undefined)
  }
})

const pagination = ref({
  pageIndex: 0,
  pageSize: 10
})

const selectedIds = computed<number[]>(() =>
  table.value?.tableApi?.getFilteredSelectedRowModel().rows.map(r => r.original.id) ?? []
)

function onDeleted() {
  table.value?.tableApi?.resetRowSelection()
  refresh()
}
</script>

<template>
  <UDashboardPanel id="students">
    <template #header>
      <UDashboardNavbar title="Students">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>

        <template #right>
          <div class="flex items-center gap-1.5">
            <StudentsImportModal @imported="() => refresh()" />
            <StudentsAddModal :user-options="userOptions" @created="() => refresh()" />
          </div>
        </template>
      </UDashboardNavbar>

      <StudentsEditModal
        v-model:open="editOpen"
        :student="editingStudent"
        :user-options="userOptions"
        @updated="() => refresh()"
      />

      <UModal
        v-model:open="credConfirmOpen"
        title="Reset credentials?"
        description="This will reset the student's password. Continue?"
      >
        <template #body>
          <p class="text-sm text-muted">
            A new temporary password will be generated for
            <span class="font-medium text-highlighted">{{ credStudent?.first_name }} {{ credStudent?.last_name }}</span>
            and the welcome PDF will be downloaded. Their current password will stop working.
          </p>
          <div class="flex justify-end gap-2 mt-4">
            <UButton
              label="Cancel"
              color="neutral"
              variant="subtle"
              :disabled="credLoading"
              @click="credConfirmOpen = false"
            />
            <UButton
              label="Reset & download"
              color="error"
              icon="i-lucide-key-round"
              :loading="credLoading"
              @click="credStudent && downloadCredentials(credStudent)"
            />
          </div>
        </template>
      </UModal>
    </template>

    <template #body>
      <div class="flex flex-wrap items-center justify-between gap-1.5">
        <UInput
          v-model="search"
          class="max-w-sm"
          icon="i-lucide-search"
          placeholder="Search name, email, or number..."
        />

        <div class="flex flex-wrap items-center gap-1.5">
          <StudentsDeleteModal :ids="selectedIds" @deleted="onDeleted">
            <UButton
              v-if="selectedIds.length"
              label="Delete"
              color="error"
              variant="subtle"
              icon="i-lucide-trash"
            >
              <template #trailing>
                <UKbd>
                  {{ selectedIds.length }}
                </UKbd>
              </template>
            </UButton>
          </StudentsDeleteModal>

          <USelect
            v-model="statusFilter"
            :items="[
              { label: 'All', value: 'all' },
              { label: 'Active', value: 'active' },
              { label: 'Inactive', value: 'inactive' },
              { label: 'Graduated', value: 'graduated' },
              { label: 'Suspended', value: 'suspended' }
            ]"
            :ui="{ trailingIcon: 'group-data-[state=open]:rotate-180 transition-transform duration-200' }"
            placeholder="Filter status"
            class="min-w-28"
          />
          <USelect
            v-model="departmentFilter"
            :items="[
              { label: 'All departments', value: 'all' },
              { label: 'COM', value: 'COM' },
              { label: 'MAT', value: 'MAT' },
              { label: 'EEAIR', value: 'EEAIR' },
              { label: 'IEMIT', value: 'IEMIT' }
            ]"
            :ui="{ trailingIcon: 'group-data-[state=open]:rotate-180 transition-transform duration-200' }"
            placeholder="Filter department"
            class="min-w-28"
          />
          <UDropdownMenu
            :items="
              table?.tableApi
                ?.getAllColumns()
                .filter((column: any) => column.getCanHide())
                .map((column: any) => ({
                  label: upperFirst(column.id),
                  type: 'checkbox' as const,
                  checked: column.getIsVisible(),
                  onUpdateChecked(checked: boolean) {
                    table?.tableApi?.getColumn(column.id)?.toggleVisibility(!!checked)
                  },
                  onSelect(e?: Event) {
                    e?.preventDefault()
                  }
                }))
            "
            :content="{ align: 'end' }"
          >
            <UButton
              label="Display"
              color="neutral"
              variant="outline"
              trailing-icon="i-lucide-settings-2"
            />
          </UDropdownMenu>
        </div>
      </div>

      <UTable
        ref="table"
        v-model:column-filters="columnFilters"
        v-model:column-visibility="columnVisibility"
        v-model:row-selection="rowSelection"
        v-model:pagination="pagination"
        :pagination-options="{
          getPaginationRowModel: getPaginationRowModel()
        }"
        class="shrink-0"
        :data="data"
        :columns="columns"
        :loading="status === 'pending'"
        :ui="{
          base: 'table-fixed border-separate border-spacing-0',
          thead: '[&>tr]:bg-elevated/50 [&>tr]:after:content-none',
          tbody: '[&>tr]:last:[&>td]:border-b-0',
          th: 'py-2 first:rounded-l-lg last:rounded-r-lg border-y border-default first:border-l last:border-r',
          td: 'border-b border-default',
          separator: 'h-0'
        }"
      />

      <div class="flex items-center justify-between gap-3 border-t border-default pt-4 mt-auto">
        <div class="text-sm text-muted">
          {{ table?.tableApi?.getFilteredSelectedRowModel().rows.length || 0 }} of
          {{ table?.tableApi?.getFilteredRowModel().rows.length || 0 }} row(s) selected.
        </div>

        <div class="flex items-center gap-1.5">
          <UPagination
            :default-page="(table?.tableApi?.getState().pagination.pageIndex || 0) + 1"
            :items-per-page="table?.tableApi?.getState().pagination.pageSize"
            :total="table?.tableApi?.getFilteredRowModel().rows.length"
            @update:page="(p: number) => table?.tableApi?.setPageIndex(p - 1)"
          />
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
