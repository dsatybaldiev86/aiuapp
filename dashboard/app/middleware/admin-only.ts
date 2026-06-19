// Restricts a page to super_admin / admin. Runs after the global auth
// middleware, so the user is already loaded by this point.
export default defineNuxtRouteMiddleware(() => {
  const { user } = useAuth()

  if (!user.value?.is_admin) {
    return navigateTo('/')
  }
})
