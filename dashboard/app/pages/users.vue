<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import { getPaginationRowModel } from '@tanstack/table-core'
import type { Row, Table } from '@tanstack/table-core'
import type { ManagedUser, RoleOption } from '~/types'

definePageMeta({
  middleware: 'admin-only'
})

const UButton = resolveComponent('UButton')
const UBadge = resolveComponent('UBadge')
const UDropdownMenu = resolveComponent('UDropdownMenu')

const toast = useToast()
const config = useRuntimeConfig()
const { masquerade } = useAuth()
const table = useTemplateRef<{ tableApi: Table<ManagedUser> }>('table')

const { data, status, refresh } = await useFetch(`${config.public.apiBase}/users`, {
  query: { per_page: 100 },
  lazy: true,
  transform: (res: { data: ManagedUser[] }) => res.data
})

const { data: roleOptions } = await useFetch<RoleOption[]>(`${config.public.apiBase}/roles`, {
  default: () => []
})

// Filters (client-side over the loaded set).
const search = ref('')
const statusFilter = ref('all')
const genderFilter = ref('all')
const roleFilter = ref('all')

const filtered = computed<ManagedUser[]>(() => {
  let rows = data.value ?? []
  if (search.value) {
    const t = search.value.toLowerCase()
    rows = rows.filter(u => `${u.name} ${u.email} ${u.username ?? ''}`.toLowerCase().includes(t))
  }
  if (statusFilter.value !== 'all') rows = rows.filter(u => u.status === statusFilter.value)
  if (genderFilter.value !== 'all') rows = rows.filter(u => u.gender === genderFilter.value)
  if (roleFilter.value !== 'all') rows = rows.filter(u => u.roles.some(r => r.slug === roleFilter.value))
  return rows
})

const editingUser = ref<ManagedUser | null>(null)
const editOpen = ref(false)
const deletingUser = ref<ManagedUser | null>(null)
const deleteOpen = ref(false)

async function onMasquerade(user: ManagedUser) {
  try {
    await masquerade(user.id)
    toast.add({ title: `Masquerading as ${user.name}`, color: 'success' })
    await navigateTo('/')
  } catch {
    toast.add({ title: 'Could not masquerade', color: 'error' })
  }
}

function getRowItems(row: Row<ManagedUser>) {
  return [
    { type: 'label', label: 'Actions' },
    {
      label: 'Copy email',
      icon: 'i-lucide-copy',
      onSelect() {
        navigator.clipboard.writeText(row.original.email)
        toast.add({ title: 'Copied', description: 'Email copied to clipboard' })
      }
    },
    { type: 'separator' },
    {
      label: 'Edit user',
      icon: 'i-lucide-pencil',
      onSelect() {
        editingUser.value = row.original
        editOpen.value = true
      }
    },
    {
      label: 'Delete user',
      icon: 'i-lucide-trash',
      color: 'error',
      onSelect() {
        deletingUser.value = row.original
        deleteOpen.value = true
      }
    }
  ]
}

const columns: TableColumn<ManagedUser>[] = [
  { id: 'no', header: 'No.', cell: ({ row }) => row.index + 1 },
  { accessorKey: 'user_id', header: 'User ID' },
  { accessorKey: 'username', header: 'Username', cell: ({ row }) => row.original.username ?? '—' },
  { accessorKey: 'name', header: 'Full Name', cell: ({ row }) => h('span', { class: 'font-medium text-highlighted' }, row.original.name) },
  { accessorKey: 'email', header: 'Email' },
  { accessorKey: 'phone', header: 'Phone Number', cell: ({ row }) => row.original.phone ?? '—' },
  {
    id: 'roles',
    header: 'Roles',
    cell: ({ row }) => row.original.roles.length
      ? h('div', { class: 'flex flex-col gap-0.5' }, row.original.roles.map(r => h('span', { class: 'text-xs text-muted' }, `• ${r.name}`)))
      : h('span', { class: 'text-muted' }, '—')
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }) => h(UBadge, { class: 'capitalize', variant: 'subtle', color: row.original.status === 'active' ? 'success' : 'neutral' }, () => row.original.status)
  },
  {
    id: 'actions',
    cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-1.5' }, [
      h(UButton, {
        label: 'Masquerade',
        icon: 'i-lucide-venetian-mask',
        color: 'neutral',
        variant: 'subtle',
        size: 'xs',
        onClick: () => onMasquerade(row.original)
      }),
      h(UDropdownMenu, { content: { align: 'end' }, items: getRowItems(row) }, () =>
        h(UButton, { icon: 'i-lucide-ellipsis-vertical', color: 'neutral', variant: 'ghost' }))
    ])
  }
]

const pagination = ref({ pageIndex: 0, pageSize: 10 })
</script>

<template>
  <UDashboardPanel id="users">
    <template #header>
      <UDashboardNavbar title="User List">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
        <template #right>
          <UsersAddModal :roles="roleOptions" @created="() => refresh()" />
        </template>
      </UDashboardNavbar>

      <UsersEditModal
        v-model:open="editOpen"
        :user="editingUser"
        :roles="roleOptions"
        @updated="() => refresh()"
      />
      <UsersDeleteModal
        v-model:open="deleteOpen"
        :user="deletingUser"
        @deleted="() => refresh()"
      />
    </template>

    <template #body>
      <div class="flex flex-wrap items-center gap-1.5">
        <UInput
          v-model="search"
          class="max-w-xs"
          icon="i-lucide-search"
          placeholder="Search name, email, username..."
        />
        <USelect
          v-model="statusFilter"
          :items="[{ label: 'All status', value: 'all' }, { label: 'Active', value: 'active' }, { label: 'Inactive', value: 'inactive' }]"
          class="min-w-32"
        />
        <USelect
          v-model="genderFilter"
          :items="[{ label: 'All genders', value: 'all' }, { label: 'Male', value: 'male' }, { label: 'Female', value: 'female' }]"
          class="min-w-32"
        />
        <USelect
          v-model="roleFilter"
          :items="[{ label: 'All roles', value: 'all' }, ...roleOptions.map(r => ({ label: r.name, value: r.slug }))]"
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
          {{ filtered.length }} user(s).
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
