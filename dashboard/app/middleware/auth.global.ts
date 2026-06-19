// Pages a student is allowed to reach. Everything else (admin tooling)
// bounces them back to their own dashboard.
const STUDENT_PATHS = ['/student/dashboard', '/student/sections']

export default defineNuxtRouteMiddleware(async (to) => {
  const { token, user, isStudent, fetchUser } = useAuth()
  const isLoginPage = to.path === '/login'

  // No token → only the login page is accessible.
  if (!token.value) {
    return isLoginPage ? undefined : navigateTo('/login')
  }

  // Have a token but the principal isn't loaded yet → validate it once.
  if (!user.value) {
    const valid = await fetchUser()
    if (!valid) {
      return isLoginPage ? undefined : navigateTo('/login')
    }
  }

  // Where this principal "lives".
  const home = isStudent.value ? '/student/dashboard' : '/'

  // Authenticated principals shouldn't see the login page.
  if (isLoginPage) {
    return navigateTo(home)
  }

  if (isStudent.value) {
    // Students are confined to their own pages.
    if (!STUDENT_PATHS.includes(to.path)) {
      return navigateTo('/student/dashboard')
    }
  } else if (to.path.startsWith('/student/')) {
    // Staff/admins don't use the student pages.
    return navigateTo('/')
  }
})
