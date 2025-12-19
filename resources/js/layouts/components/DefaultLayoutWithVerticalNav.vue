<script setup>
import navItems from '@/navigation/vertical'
import { useAbility } from '@/plugins/casl/composables/useAbility'
import { themeConfig } from '@themeConfig'
import { computed } from 'vue'

// Components
import DevAbilityDebug from '@/components/DevAbilityDebug.vue'
import Footer from '@/layouts/components/Footer.vue'
import NavBarNotifications from '@/layouts/components/NavBarNotifications.vue'
import NavSearchBar from '@/layouts/components/NavSearchBar.vue'
import NavbarShortcuts from '@/layouts/components/NavbarShortcuts.vue'
import NavbarThemeSwitcher from '@/layouts/components/NavbarThemeSwitcher.vue'
import UserProfile from '@/layouts/components/UserProfile.vue'
import NavBarI18n from '@core/components/I18n.vue'

// @layouts plugin
import { VerticalNavLayout } from '@layouts'

const ability = useAbility()

// Map nav item to required permission check
const requiresPermission = item => {
  // If ability isn't configured (no rules), allow everything by default
  if (!ability || !ability.rules || !ability.rules.length) return true

  // Headings always pass
  if ('heading' in item) return true

  // If item has children, its permission is determined by filtered children
  if ('children' in item) return true

  const title = (item.title || '').toLowerCase()

  if (title.includes('msao planning')) return ability.can('read', 'MSAO Planning')
  if (title.includes('msao list')) return ability.can('read', 'MSAO')
  if (title.includes('add msa') || title.includes('add msao')) return ability.can('create', 'MSAO')
  if (title.includes('users')) return ability.can('read', 'User Management')
  if (title.includes('roles')) return ability.can('read', 'User Management')

  // Default: allow
  return true
}

const filterNav = items => {
  return items.reduce((acc, item) => {
    if ('heading' in item) {
      acc.push(item)
      
      return acc
    }

    if ('children' in item) {
      const children = item.children.filter(child => requiresPermission(child))
      if (children.length) {
        acc.push({ ...item, children })
      }
      
      return acc
    }

    if (requiresPermission(item)) acc.push(item)
    
    return acc
  }, [])
}

const navItemsFiltered = computed(() => filterNav(navItems))
</script>

<template>
  <VerticalNavLayout :nav-items="navItemsFiltered">
    <!-- 👉 navbar -->
    <template #navbar="{ toggleVerticalOverlayNavActive }">
      <div class="d-flex h-100 align-center">
        <IconBtn
          id="vertical-nav-toggle-btn"
          class="ms-n3 d-lg-none"
          @click="toggleVerticalOverlayNavActive(true)"
        >
          <VIcon
            size="26"
            icon="tabler-menu-2"
          />
        </IconBtn>

        <NavSearchBar class="ms-lg-n3" />

        <VSpacer />

        <NavBarI18n
          v-if="themeConfig.app.i18n.enable && themeConfig.app.i18n.langConfig?.length"
          :languages="themeConfig.app.i18n.langConfig"
        />
        <NavbarThemeSwitcher />
        <NavbarShortcuts />
        <NavBarNotifications class="me-1" />
        <UserProfile />
        <DevAbilityDebug />
      </div>
    </template>

    <!-- 👉 Pages -->
    <slot />

    <!-- 👉 Footer -->
    <template #footer>
      <Footer />
    </template>

    <!-- 👉 Customizer -->
    <TheCustomizer />
  </VerticalNavLayout>
</template>
