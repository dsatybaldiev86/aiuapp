<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'

const route = useRoute()
const toast = useToast()

const open = ref(false)

const { user, isAdmin, isStudent, isMasquerading, stopMasquerade } = useAuth()
const canManageUsers = isAdmin

async function onStopMasquerade() {
  await stopMasquerade()
  await navigateTo('/')
}

// Students get a trimmed dashboard: just their home + course selection.
const studentLinks = computed(() => [[{
  label: 'Home',
  icon: 'i-lucide-house',
  to: '/student/dashboard',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Course Sections',
  icon: 'i-lucide-layers',
  to: '/student/sections',
  onSelect: () => {
    open.value = false
  }
}], []] satisfies NavigationMenuItem[][])

const staffLinks = computed(() => [[{
  label: 'Home',
  icon: 'i-lucide-house',
  to: '/',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Inbox',
  icon: 'i-lucide-inbox',
  to: '/inbox',
  badge: '4',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Students',
  icon: 'i-lucide-graduation-cap',
  to: '/students',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Main Course',
  icon: 'i-lucide-book-open',
  to: '/courses',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Course Sections',
  icon: 'i-lucide-layers',
  to: '/course-sections',
  onSelect: () => {
    open.value = false
  }
}, {
  label: 'Approvals',
  icon: 'i-lucide-clipboard-check',
  to: '/approvals',
  onSelect: () => {
    open.value = false
  }
},
// Users management is restricted to super admins / admins.
...(canManageUsers.value
  ? [{
      label: 'Users',
      icon: 'i-lucide-users',
      to: '/users',
      onSelect: () => {
        open.value = false
      }
    }]
  : []), {
  label: 'Settings',
  to: '/settings',
  icon: 'i-lucide-settings',
  defaultOpen: true,
  type: 'trigger',
  children: [{
    label: 'General',
    to: '/settings',
    exact: true,
    onSelect: () => {
      open.value = false
    }
  }, {
    label: 'Members',
    to: '/settings/members',
    onSelect: () => {
      open.value = false
    }
  }, {
    label: 'Notifications',
    to: '/settings/notifications',
    onSelect: () => {
      open.value = false
    }
  }, {
    label: 'Security',
    to: '/settings/security',
    onSelect: () => {
      open.value = false
    }
  }]
}], [{
  label: 'Feedback',
  icon: 'i-lucide-message-circle',
  to: 'https://github.com/nuxt-ui-templates/dashboard',
  target: '_blank'
}, {
  label: 'Help & Support',
  icon: 'i-lucide-info',
  to: 'https://github.com/nuxt-ui-templates/dashboard',
  target: '_blank'
}]] satisfies NavigationMenuItem[][])

// One sidebar, two faces: students see a limited menu, everyone else the full one.
const links = computed(() => isStudent.value ? studentLinks.value : staffLinks.value)

const groups = computed(() => [{
  id: 'links',
  label: 'Go to',
  items: links.value.flat()
}, {
  id: 'code',
  label: 'Code',
  items: [{
    id: 'source',
    label: 'View page source',
    icon: 'i-simple-icons-github',
    to: `https://github.com/nuxt-ui-templates/dashboard/blob/main/app/pages${route.path === '/' ? '/index' : route.path}.vue`,
    target: '_blank'
  }]
}])

onMounted(async () => {
  const cookie = useCookie('cookie-consent')
  if (cookie.value === 'accepted') {
    return
  }

  toast.add({
    title: 'We use first-party cookies to enhance your experience on our website.',
    duration: 0,
    close: false,
    actions: [{
      label: 'Accept',
      color: 'neutral',
      variant: 'outline',
      onClick: () => {
        cookie.value = 'accepted'
      }
    }, {
      label: 'Opt out',
      color: 'neutral',
      variant: 'ghost'
    }]
  })
})
</script>

<template>
  <div
    v-if="isMasquerading"
    class="fixed top-0 inset-x-0 z-50 flex items-center justify-center gap-3 bg-warning px-4 py-1.5 text-sm font-medium text-inverted"
  >
    <UIcon name="i-lucide-venetian-mask" class="size-4" />
    <span>Masquerading as {{ user?.name }}</span>
    <UButton
      label="Stop"
      color="neutral"
      variant="solid"
      size="xs"
      @click="onStopMasquerade"
    />
  </div>

  <UDashboardGroup unit="rem">
    <UDashboardSidebar
      id="default"
      v-model:open="open"
      collapsible
      resizable
      class="bg-elevated/25"
      :ui="{ footer: 'lg:border-t lg:border-default' }"
    >
      <template #header="{ collapsed }">
        <TeamsMenu :collapsed="collapsed" />
      </template>

      <template #default="{ collapsed }">
        <UDashboardSearchButton :collapsed="collapsed" class="bg-transparent ring-default" />

        <UNavigationMenu
          :collapsed="collapsed"
          :items="links[0]"
          orientation="vertical"
          tooltip
          popover
        />

        <UNavigationMenu
          :collapsed="collapsed"
          :items="links[1]"
          orientation="vertical"
          tooltip
          class="mt-auto"
        />
      </template>

      <template #footer="{ collapsed }">
        <UserMenu :collapsed="collapsed" />
      </template>
    </UDashboardSidebar>

    <UDashboardSearch :groups="groups" />

    <slot />

    <NotificationsSlideover />
  </UDashboardGroup>
</template>
