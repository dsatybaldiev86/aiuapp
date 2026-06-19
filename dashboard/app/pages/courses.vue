<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import { getPaginationRowModel } from '@tanstack/table-core'
import type { Row, Table } from '@tanstack/table-core'
import type { Course, CourseRef } from '~/types'

const UButton = resolveComponent('UButton')
const UBadge = resolveComponent('UBadge')
const UDropdownMenu = resolveComponent('UDropdownMenu')

const config = useRuntimeConfig()
const table = useTemplateRef<{ tableApi: Table<Course> }>('table')

const { data, status, refresh } = await useFetch(`${config.public.apiBase}/courses`, {
  query: { per_page: 200 },
  lazy: true,
  transform: (res: { data: Course[] }) => res.data
})

const { data: courseOptions, refresh: refreshOptions } = await useFetch<CourseRef[]>(`${config.public.apiBase}/courses/options`, {
  default: () => []
})

const search = ref('')
const departmentFilter = ref('all')

const filtered = computed<Course[]>(() => {
  let rows = data.value ?? []
  if (search.value) {
    const t = search.value.toLowerCase()
    rows = rows.filter(c => `${c.code} ${c.title_en}`.toLowerCase().includes(t))
  }
  if (departmentFilter.value !== 'all') rows = rows.filter(c => c.department === departmentFilter.value)
  return rows
})

const editingCourse = ref<Course | null>(null)
const formOpen = ref(false)
const deletingCourse = ref<Course | null>(null)
const deleteOpen = ref(false)

function openCreate() {
  editingCourse.value = null
  formOpen.value = true
}

function openEdit(course: Course) {
  editingCourse.value = course
  formOpen.value = true
}

function onSaved() {
  refresh()
  refreshOptions()
}

function getRowItems(row: Row<Course>) {
  return [
    { type: 'label', label: 'Actions' },
    {
      label: 'Edit course',
      icon: 'i-lucide-pencil',
      onSelect() {
        openEdit(row.original)
      }
    },
    {
      label: 'Delete course',
      icon: 'i-lucide-trash',
      color: 'error',
      onSelect() {
        deletingCourse.value = row.original
        deleteOpen.value = true
      }
    }
  ]
}

const columns: TableColumn<Course>[] = [
  { accessorKey: 'code', header: 'Course Code', cell: ({ row }) => h('span', { class: 'font-medium text-highlighted' }, row.original.code) },
  { accessorKey: 'title_en', header: 'Course Title' },
  { accessorKey: 'credits', header: 'Credits' },
  { accessorKey: 'department', header: 'Department', cell: ({ row }) => h(UBadge, { variant: 'subtle', color: 'neutral' }, () => row.original.department) },
  { accessorKey: 'grading_type', header: 'Grading Type', cell: ({ row }) => row.original.grading_type_label },
  {
    id: 'prerequisites',
    header: 'Prerequisites',
    cell: ({ row }) => {
      const one = row.original.prerequisites_one_of.map(p => p.code)
      const all = row.original.prerequisites_all.map(p => p.code)
      if (!one.length && !all.length) return h('span', { class: 'text-muted' }, '—')
      return h('div', { class: 'text-xs text-muted' }, [
        one.length ? h('p', {}, `One of: ${one.join(', ')}`) : null,
        all.length ? h('p', {}, `All: ${all.join(', ')}`) : null
      ])
    }
  },
  {
    id: 'actions',
    cell: ({ row }) => h('div', { class: 'text-right' }, h(UDropdownMenu, { content: { align: 'end' }, items: getRowItems(row) }, () =>
      h(UButton, { icon: 'i-lucide-ellipsis-vertical', color: 'neutral', variant: 'ghost', class: 'ml-auto' })))
  }
]

const pagination = ref({ pageIndex: 0, pageSize: 10 })
</script>

<template>
  <UDashboardPanel id="courses">
    <template #header>
      <UDashboardNavbar title="Main Course">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
        <template #right>
          <UButton label="Create" icon="i-lucide-plus" @click="openCreate" />
        </template>
      </UDashboardNavbar>

      <CoursesFormModal
        v-model:open="formOpen"
        :course="editingCourse"
        :course-options="courseOptions"
        @saved="onSaved"
      />
      <CoursesDeleteModal
        v-model:open="deleteOpen"
        :course="deletingCourse"
        @deleted="() => refresh()"
      />
    </template>

    <template #body>
      <div class="flex flex-wrap items-center gap-1.5">
        <UInput
          v-model="search"
          class="max-w-xs"
          icon="i-lucide-search"
          placeholder="Search code or title..."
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
          class="min-w-36"
        />
      </div>

      <UTable
        ref="table"
        v-model:pagination="pagination"
        :pagination-options="{ getPaginationRowModel: getPaginationRowModel() }"
        class="shrink-0"
        :data="filtered"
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
          {{ filtered.length }} course(s).
        </div>
        <UPagination
          :default-page="(table?.tableApi?.getState().pagination.pageIndex || 0) + 1"
          :items-per-page="table?.tableApi?.getState().pagination.pageSize"
          :total="filtered.length"
          @update:page="(p: number) => table?.tableApi?.setPageIndex(p - 1)"
        />
      </div>
    </template>
  </UDashboardPanel>
</template>
