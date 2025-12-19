<script setup>
import { useAbility } from '@/plugins/casl/composables/useAbility'

const ability = useAbility()
const userAbilityRules = useCookie('userAbilityRules')
const userData = useCookie('userData')
</script>

<template>
  <div
    v-if="import.meta.env.DEV"
    class="d-none d-md-flex align-center gap-x-2"
    style="font-size:12px;"
  >
    <div class="badge bg-surface text-secondary px-2 py-1 rounded">
      <strong>Rules:</strong>
      <span v-if="userAbilityRules">{{ JSON.stringify(userAbilityRules) }}</span>
      <span v-else>—</span>
    </div>
    <div class="badge bg-surface text-secondary px-2 py-1 rounded">
      <strong>User:</strong>
      <span v-if="userData">{{ JSON.stringify(userData?.value?.username || userData) }}</span>
    </div>
  </div>
</template>

<style scoped>
.badge {
  font-size: 12px;
}
</style>
