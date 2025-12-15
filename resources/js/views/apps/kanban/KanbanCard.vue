<script setup>
const props = defineProps({
  item: {
    type: null,
    required: true,
  },
  boardId: {
    type: Number,
    required: true,
  },
  boardName: {
    type: String,
    required: true,
  },
})

const emit = defineEmits(['deleteKanbanItem', 'view-pdf'])

const resolveLabelColor = label => {
  // Default category colors for MSAO
  const colors = {
    'UX': 'success',
    'Image': 'warning',
    'Code Review': 'error',
    'Dashboard': 'info',
    'App': 'secondary',
    'Charts & Maps': 'primary',
  }
  
  return colors[label] || 'primary'
}

const resolveCategory = category => {
  if (category === 'HIL')
    return { color: 'error', icon: 'tabler-alert-circle' }
  if (category === 'REP')
    return { color: 'warning', icon: 'tabler-repeat' }
  if (category === 'CNR')
    return { color: 'info', icon: 'tabler-bell' }
  if (category === 'ENG')
    return { color: 'default', icon: 'tabler-tool' }
  if (category === 'PIR')
    return { color: 'secondary', icon: 'tabler-plane' }
  if (category === 'MAR')
    return { color: 'success', icon: 'tabler-report' }
  
  return { color: 'default', icon: 'tabler-tag' }
}

const resolveStatus = statusMsg => {
  const status = statusMsg?.toLowerCase() || ''
  
  if (status === 'open')
    return { text: 'Open', color: 'info' }
  if (status === 'progress')
    return { text: 'Progress', color: 'warning' }
  if (status === 'waiting dfp')
    return { text: 'Waiting DFP', color: 'secondary' }
  if (status === 'closed')
    return { text: 'Closed', color: 'success' }
  if (status === 'cancel')
    return { text: 'Cancel', color: 'error' }
  
  return { text: statusMsg || 'Unknown', color: 'secondary' }
}

// Hide options menu for MSAO Planning - MSAOs should be managed from MSAO List page
const moreOptions = []

// choose a tonal variant for card color based on theme preference
import { computed, onMounted } from 'vue'

const themeIsDark = computed(() => {
  try {
    // Vuetify adds a theme class to the root; fallback to prefers-color-scheme
    const root = document.documentElement
    if (root.classList && root.classList.contains('v-theme--dark')) return true
    if (window && window.matchMedia) return window.matchMedia('(prefers-color-scheme: dark)').matches
  } catch (e) {
    return false
  }
  
  return false
})

const categoryColor = computed(() => (props.item && props.item.msao_data && resolveCategory(props.item.msao_data.category_code)?.color) || null)

const cardColor = computed(() => {
  if (!categoryColor.value) return 'surface'

  // use a lighter tonal in light mode, darker in dark mode
  return themeIsDark.value ? `${categoryColor.value} darken-2` : `${categoryColor.value} lighten-4`
})

// ensure reactive to system changes (optional)
onMounted(() => {
  if (window && window.matchMedia) {
    const mq = window.matchMedia('(prefers-color-scheme: dark)')

    mq.addEventListener && mq.addEventListener('change', () => {
      // force recompute by touching a dummy reactive (we rely on computed reading matchMedia each time)
    })
  }
})
</script>

<template>
  <VCard
    v-if="item"
    :ripple="false"
    :link="false"
    class="position-relative kanban-card-inner"
    :color="cardColor"
    variant="tonal"
  >
    <VCardText class="d-flex flex-column gap-2">
      <div class="d-flex align-start gap-2">
        <div class="d-flex align-center gap-2">
          <!-- Category with Icon -->
          <div
            v-if="item.msao_data?.category_code"
            class="d-flex align-center gap-2"
          >
            <VAvatar
              size="26"
              variant="tonal"
              :color="resolveCategory(item.msao_data.category_code)?.color"
            >
              <VIcon
                :icon="resolveCategory(item.msao_data.category_code)?.icon"
                size="16"
              />
            </VAvatar>
            <span class="text-sm font-weight-medium">{{ item.msao_data.category_code }}</span>
          </div>
        </div>

        <VSpacer />

        <!-- Status Badge align right -->
        <VChip
          v-if="item.msao_data?.status"
          v-bind="resolveStatus(item.msao_data.status)"
          density="default"
          label
          size="small"
        />

        <VMenu v-if="moreOptions.length > 0">
          <template #activator="{ props: p, isActive }">
            <VIcon
              v-bind="p"
              icon="tabler-dots-vertical"
              class="position-absolute more-options"
              style="inset-block-start: 16px; inset-inline-end: 10px;"
              :style="isActive ? 'opacity: 1' : ''"
              size="20"
              @click.stop
            />
          </template>
          <VList
            :items="moreOptions"
            item-props
          />
        </VMenu>
      </div>

      <!-- MSAO Number (Title) -->
      <p class="text-base font-weight-medium text-high-emphasis mb-0">
        {{ item.title }}
      </p>

      <!-- Description/Subject -->
      <p
        v-if="item.description"
        class="text-sm text-medium-emphasis mb-0"
        style="overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;"
      >
        {{ item.description }}
      </p>

      <!-- MSAO Details -->
      <div
        v-if="item.msao_data"
        class="d-flex flex-column gap-1"
      >
        <div
          v-if="item.msao_data.aircraft"
          class="d-flex align-center gap-2 text-body-2"
        >
          <VIcon
            size="16"
            icon="tabler-plane"
            class="text-primary"
          />
          <span>{{ item.msao_data.aircraft }}</span>
        </div>
        <div
          v-if="item.msao_data.customer"
          class="d-flex align-center gap-2 text-body-2"
        >
          <VIcon
            size="16"
            icon="tabler-building"
            class="text-info"
          />
          <span>{{ item.msao_data.customer }}</span>
        </div>
        <div class="d-flex align-center gap-2 text-body-2">
          <VIcon
            size="16"
            icon="tabler-file-type-pdf"
            class="text-error"
            title="PDF File"
            :style="{ cursor: item.msao_data.pdf_path ? 'pointer' : 'default' }"
            @click.stop="item.msao_data.pdf_path ? $emit('view-pdf', item.msao_data.pdf_path) : null"
          />
        </div>
      </div>

      <!-- Create Date removed per request -->

      <!-- footer  -->
      <div class="task-footer d-flex align-center flex-wrap justify-space-between">
        <div
          v-if="item.attachments || item.commentsCount"
          class="d-flex align-center gap-4"
        >
          <div v-if="item.attachments">
            <VIcon
              size="20"
              icon="tabler-paperclip"
              class="me-1"
            />
            <span class="text-body-1 d-inline-block">{{ item.attachments }}</span>
          </div>

          <div v-if="item.commentsCount">
            <VIcon
              size="20"
              icon="tabler-message-2"
              class="me-1"
            />
            <span class="text-body-1 d-inline-block">{{ item.commentsCount }}</span>
          </div>
        </div>

        <div
          v-if="item.members && item.members.length"
          class="v-avatar-group"
        >
          <VAvatar
            v-for="avatar in item.members"
            :key="avatar.name"
            size="30"
          >
            <VImg :src="avatar.img" />
            <VTooltip activator="parent">
              {{ avatar.name }}
            </VTooltip>
          </VAvatar>
        </div>
      </div>
    </VCardText>
  </VCard>
</template>

<style lang="scss" scoped>
.kanban-card {
  cursor: grab;

  :active {
    cursor: grabbing;
  }

  &[style^="z-index"] {
    cursor: grabbing !important;
  }

  .more-options {
    opacity: 0;
  }

  &:hover .more-options {
    opacity: 1;
  }
}

.kanban-card-inner {
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.kanban-card-inner {
  inline-size: calc(100% - 1.5rem);
  max-inline-size: 14.5rem;
  margin-inline: auto;
}
</style>
