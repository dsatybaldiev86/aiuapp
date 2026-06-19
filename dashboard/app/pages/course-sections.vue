<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import { getPaginationRowModel } from '@tanstack/table-core'
import type { Row, Table } from '@tanstack/table-core'
import type { CourseSection, CourseRef, Semester, UserOption } from '~/types'

const UButton = resolveComponent('UButton')
const UDropdownMenu = resolveComponent('UDropdownMenu')

const config = useRuntimeConfig()
const table = useTemplateRef<{ tableApi: Table<CourseSection> }>('table')

const { data: semesters } = await useFetch<Semester[]>(`${config.public.apiBase}/semesters`, { default: () => [] })
const { data: current } = await useFetch<Semester | null>(`${config.public.apiBase}/semesters/current`, { default: () => null })
const { data: courseOptions } = await useFetch<CourseRef[]>(`${config.public.apiBase}/courses/options`, { default: () => [] })
const { data: userOptions } = await useFetch<UserOption[]>(`${config.public.apiBase}/users/options`, { default: () => [] })

const selectedSemester = ref<number | undefined>(current.value?.id ?? undefined)
watch(current, c => (selectedSemester.value = c?.id ?? undefined))

const { data, status, refresh } = await useFetch(`${config.public.apiBase}/course-sections`, {
  query: { semester_id: selectedSemester, per_page: 200 },
  lazy: true,
  transform: (res: { data: CourseSection[] }) => res.data
})

const semesterItems = computed(() => semesters.value.map(s => ({ label: s.name, value: s.id })))

const editingSection = ref<CourseSection | null>(null)
const formOpen = ref(false)
const deletingSection = ref<CourseSection | null>(null)
const deleteOpen = ref(false)

function openCreate() {
  editingSection.value = null
  formOpen.value = true
}

function getRowItems(row: Row<CourseSection>) {
  return [
    { type: 'label', label: 'Actions' },
    {
      label: 'Edit section',
      icon: 'i-lucide-pencil',
      onSelect() {
        editingSection.value = row.original
        formOpen.value = true
      }
    },
    {
      label: 'Delete section',
      icon: 'i-lucide-trash',
      color: 'error',
      onSelect() {
        deletingSection.value = row.original
        deleteOpen.value = true
      }
    }
  ]
}

const columns: TableColumn<CourseSection>[] = [
  { id: 'no', header: 'No', cell: ({ row }) => row.index + 1 },
  { accessorKey: 'course_code', header: 'Course Code', cell: ({ row }) => h('span', { class: 'font-medium text-highlighted' }, row.original.course_code) },
  { accessorKey: 'course_section', header: 'Course Section' },
  { accessorKey: 'course_title', header: 'Course Title' },
  { accessorKey: 'instructor', header: 'Instructor', cell: ({ row }) => row.original.instructor ?? '—' },
  { accessorKey: 'supervisor', header: 'Supervisor', cell: ({ row }) => row.original.supervisor ?? '—' },
  { accessorKey: 'restrict_group', header: 'Restrict Group', cell: ({ row }) => row.original.restrict_group ?? '—' },
  { accessorKey: 'suggestion_group', header: 'Suggestion Group', cell: ({ row }) => row.original.suggestion_group ?? '—' },
  { accessorKey: 'faculty', header: 'Faculty', cell: ({ row }) => row.original.faculty ?? '—' },
  { accessorKey: 'available_seats', header: 'Available Seats' },
  { accessorKey: 'registers', header: 'Number of Registers' },
  {
    id: 'actions',
    cell: ({ row }) => h('div', { class: 'text-right' }, h(UDropdownMenu, { content: { align: 'end' }, items: getRowItems(row) }, () =>
      h(UButton, { icon: 'i-lucide-ellipsis-vertical', color: 'neutral', variant: 'ghost', class: 'ml-auto' })))
  }
]

const pagination = ref({ pageIndex: 0, pageSize: 15 })
</script>

<template>
  <UDashboardPanel id="course-sections">
    <template #header>
      <UDashboardNavbar title="Course Sections">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
        <template #right>
          <UButton label="Create" icon="i-lucide-plus" @click="openCreate" />
        </template>
      </UDashboardNavbar>

      <CourseSectionsFormModal
        v-model:open="formOpen"
        :section="editingSection"
        :course-options="courseOptions"
        :semesters="semesters"
        :user-options="userOptions"
        :default-semester-id="selectedSemester"
        @saved="() => refresh()"
      />
      <CourseSectionsDeleteModal
        v-model:open="deleteOpen"
        :section="deletingSection"
        @deleted="() => refresh()"
      />
    </template>

    <template #body>
      <div class="flex flex-wrap items-center gap-1.5">
        <UFormField label="Semester" :ui="{ root: 'flex items-center gap-2', label: 'text-sm text-muted' }">
          <USelect v-model="selectedSemester" :items="semesterItems" class="min-w-40" />
        </UFormField>
      </div>

      <div class="overflow-x-auto">
        <UTable
          ref="table"
          v-model:pagination="pagination"
          :pagination-options="{ getPaginationRowModel: getPaginationRowModel() }"
          class="shrink-0 min-w-[1100px]"
          :data="data"
          :columns="columns"
          :loading="status === 'pending'"
          :ui="{
            base: 'border-separate border-spacing-0',
            thead: '[&>tr]:bg-elevated/50 [&>tr]:after:content-none',
            tbody: '[&>tr]:last:[&>td]:border-b-0',
            th: 'py-2 whitespace-nowrap first:rounded-l-lg last:rounded-r-lg border-y border-default first:border-l last:border-r',
            td: 'border-b border-default',
            separator: 'h-0'
          }"
        />
      </div>

      <div class="flex items-center justify-between gap-3 border-t border-default pt-4 mt-auto">
        <div class="text-sm text-muted">
          {{ data?.length || 0 }} section(s).
        </div>
        <UPagination
          :default-page="(table?.tableApi?.getState().pagination.pageIndex || 0) + 1"
          :items-per-page="table?.tableApi?.getState().pagination.pageSize"
          :total="data?.length || 0"
          @update:page="(p: number) => table?.tableApi?.setPageIndex(p - 1)"
        />
      </div>
    </template>
  </UDashboardPanel>
</template>
