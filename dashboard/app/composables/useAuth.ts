export interface AuthUser {
  id: number
  name: string
  email: string
  kind: 'user' | 'student'
  roles: string[]
  role_labels: string[]
  is_admin: boolean
  is_student: boolean
  student_number?: string | null
  department?: string | null
  is_temporary_password?: boolean
}

export const useAuth = () => {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('auth_token', {
    maxAge: 60 * 60 * 24 * 7,
    sameSite: 'lax'
  })
  // Holds the admin's own token while masquerading as another user.
  const originalToken = useCookie<string | null>('auth_token_admin', { sameSite: 'lax' })
  const user = useState<AuthUser | null>('auth_user', () => null)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => !!user.value?.is_admin)
  const isStudent = computed(() => !!user.value?.is_student)
  const isMasquerading = computed(() => !!originalToken.value)

  async function login(email: string, password: string) {
    const res = await $fetch<{ token: string, user: AuthUser }>(`${config.public.apiBase}/login`, {
      method: 'POST',
      body: { email, password }
    })
    token.value = res.token
    user.value = res.user
    return res.user
  }

  async function fetchUser() {
    if (!token.value) {
      user.value = null
      return null
    }
    try {
      const res = await $fetch<{ user: AuthUser }>(`${config.public.apiBase}/me`, {
        headers: { Authorization: `Bearer ${token.value}` }
      })
      user.value = res.user
      return res.user
    } catch {
      token.value = null
      user.value = null
      return null
    }
  }

  async function logout() {
    if (token.value) {
      try {
        await $fetch(`${config.public.apiBase}/logout`, {
          method: 'POST',
          headers: { Authorization: `Bearer ${token.value}` }
        })
      } catch {
        // clear locally regardless
      }
    }
    token.value = null
    originalToken.value = null
    user.value = null
  }

  async function masquerade(userId: number) {
    const res = await $fetch<{ token: string, user: AuthUser }>(`${config.public.apiBase}/users/${userId}/masquerade`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` }
    })
    // Stash the admin token so we can return to it.
    originalToken.value = token.value
    token.value = res.token
    user.value = res.user
  }

  async function stopMasquerade() {
    if (!originalToken.value) return
    token.value = originalToken.value
    originalToken.value = null
    await fetchUser()
  }

  // Students can change their own (temporary) password.
  async function changePassword(currentPassword: string, password: string, passwordConfirmation: string) {
    await $fetch(`${config.public.apiBase}/student/change-password`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        current_password: currentPassword,
        password,
        password_confirmation: passwordConfirmation
      }
    })
    if (user.value) {
      user.value.is_temporary_password = false
    }
  }

  return { token, user, isAuthenticated, isAdmin, isStudent, isMasquerading, login, logout, fetchUser, masquerade, stopMasquerade, changePassword }
}
