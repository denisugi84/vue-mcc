import { setupLayouts } from 'virtual:meta-layouts'
import { createRouter, createWebHistory } from 'vue-router/auto'
import { redirects, routes } from './additional-routes'
import { setupGuards } from './guards'

function recursiveLayouts(route) {
  if (route.children) {
    for (let i = 0; i < route.children.length; i++)
      route.children[i] = recursiveLayouts(route.children[i])
    
    return route
  }
  
  return setupLayouts([route])[0]
}

// Prefer an explicit meta tag `app-base` from the server if present (useful for subpath deployments)
let metaBase = '/'
if (typeof document !== 'undefined') {
  const m = document.querySelector('meta[name="app-base"]')
  if (m && m.getAttribute('content')) metaBase = m.getAttribute('content')
}

const rawBase = import.meta.env.VITE_APP_BASE || metaBase || import.meta.env.BASE_URL || '/'

// Strip a trailing "build" segment and ensure a single trailing slash
const routerBase = rawBase.replace(/\/build\/?$/, '/').replace(/\/+$/, '/')

const router = createRouter({
  history: createWebHistory(routerBase),
  scrollBehavior(to) {
    if (to.hash)
      return { el: to.hash, behavior: 'smooth', top: 60 }
    
    return { top: 0 }
  },
  extendRoutes: pages => [
    ...redirects,
    ...[
      ...pages,
      ...routes,
    ].map(route => recursiveLayouts(route)),
  ],
})

setupGuards(router)
export { router }
export default function (app) {
  app.use(router)
}
