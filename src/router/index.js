import { setupLayouts } from 'virtual:generated-layouts'
import { createRouter, createWebHistory } from 'vue-router'
import routes from '~pages'

const base_path =  document
  .querySelector("meta[name=base_path]")
  .getAttribute("content")

const router = createRouter({
  base:
  document
    .querySelector("meta[name=base_api]")
    .getAttribute("content") ,
  mode: "history",
  history: createWebHistory(base_path),

  // history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    // ℹ️ We are redirecting to different pages based on role.
    // NOTE: Role is just for UI purposes. ACL is based on abilities.
    {
      path: '/',

      redirect: to => {
        // const userData = JSON.parse(localStorage.getItem('userData') || '{}')
        // const userRole = userData && userData.role ? userData.role : null
        const userData = {
          username:"admin",
          role:"admin",
        }

        localStorage.setItem('userData',userData)

        const userRole = userData && userData.role ? userData.role : null

        // if (userRole === 'admin')
        // if (userRole === 'client')
        //   return { name: 'access-control' }
        return { name: 'analytics-inscriptions' }

        // return { name: '/dashboards/analytics' , query: to.query  }
      },
    },
    {
      path: '/pages/user-profile',
      redirect: () => ({ name: 'pages-user-profile-tab', params: { tab: 'profile' } }),
    },
    {
      path: '/pages/account-settings',
      redirect: () => ({ name: 'pages-account-settings-tab', params: { tab: 'account' } }),
    },
    ...setupLayouts(routes),
  ],
})


// Docs: https://router.vuejs.org/guide/advanced/navigation-guards.html#global-before-guards
// router.beforeEach((to, from, next) => {
//   let is = false
//   if(is){
    
//     return next('analytics/lostobject')
//   }
  
//   console.log(to)
  
//   return next()

// const isLoggedIn = isUserLoggedIn()

//   /*
  
//     ℹ️ Commented code is legacy code
  
// if (!canNavigate(to)) {
//   // Redirect to login if not logged in
//   // ℹ️ Only add `to` query param if `to` route is not index route
//   if (!isLoggedIn)
//     return next({ name: 'login', query: { to: to.name !== 'index' ? to.fullPath : undefined } })
  
//   // If logged in => not authorized
//   return next({ name: 'not-authorized' })
// }
  
// // Redirect if logged in
// if (to.meta.redirectIfLoggedIn && isLoggedIn)
//   next('/')
  
  
//   */
// if (canNavigate(to)) {
//   if (to.meta.redirectIfLoggedIn && isLoggedIn)
//     return '/'
// }
// else {
//   if (isLoggedIn)
//     return { name: 'not-authorized' }
//   else
//     return { name: 'login', query: { to: to.name !== 'index' ? to.fullPath : undefined } }
// }
// })
export default router
