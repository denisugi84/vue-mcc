<script setup>
import KanbanBoardComp from '@/views/apps/kanban/KanbanBoard.vue'
import AppDrawerHeaderSection from '@core/components/AppDrawerHeaderSection.vue'

// view mode: 'kanban' | 'list' (persisted)
const viewModeKey = 'kanban.viewMode'
const viewMode = ref('kanban')
try {
  const stored = localStorage.getItem(viewModeKey)
  if (stored === 'list' || stored === 'kanban') viewMode.value = stored
} catch (e) {
  // ignore
}

const setViewMode = mode => {
  viewMode.value = mode
  try { localStorage.setItem(viewModeKey, mode) } catch (e) {}
}

// collapseAll persisted flag
const collapseAllKey = 'kanban.collapseAll'
const collapseAll = ref(false)
try {
  const storedC = localStorage.getItem(collapseAllKey)
  if (storedC === 'true') collapseAll.value = true
  if (storedC === 'false') collapseAll.value = false
} catch (e) {}

const setCollapseAll = val => {
  collapseAll.value = !!val
  try { localStorage.setItem(collapseAllKey, collapseAll.value ? 'true' : 'false') } catch (e) {}
}

const {
  data: kanban,
  execute: refetchKanban,
} = await useApi('/apps/kanban')

// PDF viewer
const pdfUrl = ref('')

definePage({ meta: { action: 'read', subject: 'MSAO Planning' } })

const pdfTitle = ref('')
const pdfDrawer = ref(false)

const addNewBoard = async newBoardName => {
  await $api('/apps/kanban/board/add', {
    method: 'POST',
    body: { title: newBoardName },
  })
  refetchKanban()
}

const deleteBoard = async boardId => {
  await $api(`/apps/kanban/board/${ boardId }`, { method: 'DELETE' })
  refetchKanban()
}

const renameTheBoard = async kanbanBoard => {
  await $api('/apps/kanban/board/rename', {
    method: 'PUT',
    body: kanbanBoard,
  })
  refetchKanban()
}

const addNewItem = async newItem => {
  await $api('/apps/kanban/item/add', {
    method: 'POST',
    body: {
      title: newItem.itemTitle,
      board_id: newItem.boardId,
    },
  })
  refetchKanban()
}

const editItemFn = async editItem => {
  if (editItem.item && editItem.item.id) {
    await $api(`/apps/kanban/item/${editItem.item.id}`, {
      method: 'PUT',
      body: editItem.item,
    })
    refetchKanban()
  }
}

const deleteItemFn = async deleteItem => {
  if (deleteItem.item && deleteItem.item.id) {
    await $api(`/apps/kanban/item/${ deleteItem.item.id }`, {
      method: 'DELETE',
      body: deleteItem,
    })
    refetchKanban()
  }
}

const updateItemState = async kanbanState => {
  await $api('/apps/kanban/item/state-update', {
    method: 'PUT',
    body: kanbanState,
  })
  refetchKanban()
}

const updateBoardState = async kanbanBoardIds => {
  await $api('/apps/kanban/board/state-update', {
    method: 'PUT',
    body: kanbanBoardIds,
  })
  refetchKanban()
}

const viewPdf = (pdfPath, title = 'PDF Document') => {
  pdfUrl.value = pdfPath
  pdfTitle.value = title
  pdfDrawer.value = true
}
 
// DataTable state for List view
const page = ref(1)
const itemsPerPage = ref(10)
const sortBy = ref([])
const selectedRows = ref([])

const headers = [
  { title: 'MSAO', key: 'msao_number' },
  { title: 'AC Type', key: 'ac_type' },
  { title: 'AC Reg', key: 'ac_reg' },
  { title: 'Subject', key: 'subject', sortable: false },
  { title: 'Customer', key: 'customer' },
  { title: 'Category', key: 'category' },
  { title: 'Status', key: 'status' },
  { title: 'PDF', key: 'pdf', sortable: false },
  { title: 'Board', key: 'board' },
]

const totalItems = computed(() => (kanban && kanban.value && Array.isArray(kanban.value.items) ? kanban.value.items.length : 0))

// small helpers
const resolveCategory = code => {
  if (!code) return { color: 'default', icon: 'tabler-tag' }

  const map = {
    'HIL': { color: 'error', icon: 'tabler-alert-circle' },
    'REP': { color: 'warning', icon: 'tabler-repeat' },
    'CNR': { color: 'info', icon: 'tabler-bell' },
    'ENG': { color: 'default', icon: 'tabler-tool' },
    'PIR': { color: 'secondary', icon: 'tabler-plane' },
    'MAR': { color: 'success', icon: 'tabler-report' },
  }

  
  return map[code] || { color: 'default', icon: 'tabler-tag' }
}

const resolveStatus = statusMsg => {
  const status = (statusMsg || '').toLowerCase()
  if (status === 'open') return { text: 'Open', color: 'info' }
  if (status === 'progress') return { text: 'Progress', color: 'warning' }
  if (status === 'waiting dfp') return { text: 'Waiting DFP', color: 'secondary' }
  if (status === 'closed') return { text: 'Closed', color: 'success' }
  if (status === 'cancel') return { text: 'Cancel', color: 'error' }
  
  return { text: statusMsg || '-', color: 'secondary' }
}

const findBoardForItem = itemId => {
  if (!kanban || !kanban.value || !Array.isArray(kanban.value.boards)) return null
  for (const b of kanban.value.boards) {
    const ids = b.items ? b.items.map(i => i.id) : (b.itemsIds || [])
    if (ids && ids.includes(itemId)) return b
  }
  
  return null
}

const updateOptions = options => {
  if (options && options.sortBy && options.sortBy.length > 0) {
    sortBy.value = [{ key: options.sortBy[0]?.key, order: options.sortBy[0]?.order }]
  }
}

// Widget data and related computed properties removed (widgets were removed from List view)

// (Widget-related state removed)

const closePdfDrawer = () => {
  pdfDrawer.value = false
  pdfUrl.value = ''
  pdfTitle.value = ''
}

// Themed confirmation dialog
const confirmDialog = ref(false)
const confirmTitle = ref('')
const confirmMessage = ref('')
const confirmActionText = ref('OK')
const confirmActionColor = ref('primary')
let confirmResolver = null

// showConfirm(message, title?, actionText?, actionColor?) -> Promise<boolean>
const showConfirm = (message, title = 'Confirm', actionText = 'OK', actionColor = 'primary') => {
  confirmMessage.value = message
  confirmTitle.value = title
  confirmActionText.value = actionText
  confirmActionColor.value = actionColor
  confirmDialog.value = true

  return new Promise(resolve => {
    confirmResolver = resolve
  })
}

const handleConfirmCancel = () => {
  confirmDialog.value = false
  if (confirmResolver) confirmResolver(false)
  confirmResolver = null
}

const handleConfirmOk = () => {
  confirmDialog.value = false
  if (confirmResolver) confirmResolver(true)
  confirmResolver = null
}

// Themed snackbar for alerts
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('primary')

const showSnackbar = (text, color = 'primary') => {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

// Restore all items into the Pool board
const restoreAllToPool = async () => {
  if (!kanban || !kanban.value) return

  const ok = await showConfirm('Restore all items to the Pool board? This will move every item.', 'Restore All', 'Restore', 'error')
  if (!ok) return

  const boards = Array.isArray(kanban.value.boards) ? kanban.value.boards : []
  const items = Array.isArray(kanban.value.items) ? kanban.value.items : []

  const pool = boards.find(b => b.title === 'Pool')
  if (!pool) {
    showSnackbar('Pool board not found', 'error')
    
    return
  }

  const allIds = items.map(i => i.id)

  // Prepare API calls: set pool board ids to allIds, clear other boards
  const calls = boards.map(b => {
    const ids = (b.id === pool.id) ? allIds : []
    
    return $api('/apps/kanban/item/state-update', {
      method: 'PUT',
      body: { boardId: b.id, ids },
    })
  })

  try {
    await Promise.all(calls)
    refetchKanban()
  } catch (e) {
    // fallback: refetch to ensure UI correctness
    refetchKanban()
    console.error('restoreAllToPool failed', e)
  }
}
</script>

<template>
  <div
    v-if="kanban"
    class="d-flex flex-column gap-4"
  >
    <div class="d-flex align-center justify-space-between mb-2">
      <div />
      <div class="d-flex align-center gap-2">
        <!-- Single toggle button: click to switch between Kanban and List views -->
        <VBtn
          type="button"
          icon
          variant="tonal"
          color="primary"
          class="text-primary"
          :title="viewMode === 'kanban' ? 'Switch to list view' : 'Switch to kanban view'"
          :aria-pressed="viewMode === 'kanban'"
          @click="setViewMode(viewMode === 'kanban' ? 'list' : 'kanban')"
        >
          <VIcon :icon="viewMode === 'kanban' ? 'tabler-list' : 'tabler-layout-kanban'" />
        </VBtn>
        <div class="d-flex align-center">
          <VBtn
            type="button"
            icon
            variant="tonal"
            color="primary"
            class="text-primary"
            :title="collapseAll ? 'Expand all boards' : 'Collapse all boards'"
            @click="setCollapseAll(!collapseAll)"
          >
            <VIcon :icon="collapseAll ? 'tabler-arrows-maximize' : 'tabler-arrows-minimize'" />
          </VBtn>
        </div>

        <!-- Restore All to Pool -->
        <VBtn
          type="button"
          icon
          variant="tonal"
          color="primary"
          class="text-primary"
          title="Restore all items to Pool"
          @click="restoreAllToPool"
        >
          <VIcon icon="tabler-rotate-ccw" />
        </VBtn>
      </div>
    </div>

    <KanbanBoardComp
      v-if="kanban && viewMode === 'kanban'"
      :kanban-data="kanban"
      :global-collapse="collapseAll"
      @add-new-board="addNewBoard"
      @delete-board="deleteBoard"
      @rename-board="renameTheBoard"
      @add-new-item="addNewItem"
      @edit-item="editItemFn"
      @delete-item="deleteItemFn"
      @update-items-state="updateItemState"
      @update-board-state="updateBoardState"
      @view-pdf="viewPdf"
    />

    <!-- List view -->
    <div v-if="kanban && viewMode === 'list'">
      <!-- List view content without widgets and debug line -->

      <VDataTableServer
        v-model:items-per-page="itemsPerPage"
        v-model:model-value="selectedRows"
        v-model:page="page"
        v-model:sort-by="sortBy"
        :headers="headers"
        class="msao-planning-datatable text-no-wrap"
        :items="kanban.items"
        :items-length="totalItems"
        @update:options="updateOptions"
      >
        <template #item.msao_number="{ item }">
          <span class="text-body-1 font-weight-medium text-high-emphasis">{{ item.msao_number || item.title }}</span>
        </template>

        <template #item.ac_type="{ item }">
          <span class="text-body-1 text-high-emphasis">{{ item.msao_data?.ac_type || item.msao_data?.aircraft_type || '-' }}</span>
        </template>

        <template #item.ac_reg="{ item }">
          <span class="text-body-1 text-high-emphasis">{{ item.msao_data?.aircraft || item.msao_data?.ac_reg || '-' }}</span>
        </template>

        <template #item.subject="{ item }">
          <span class="text-body-2 text-high-emphasis">{{ item.description || item.subject || '' }}</span>
        </template>

        <template #item.customer="{ item }">
          <span class="text-body-1 text-high-emphasis">{{ item.msao_data?.customer || '-' }}</span>
        </template>

        <template #item.category="{ item }">
          <VAvatar
            size="30"
            variant="tonal"
            :color="resolveCategory(item.msao_data?.category_code)?.color"
            class="me-4"
          >
            <VIcon
              :icon="resolveCategory(item.msao_data?.category_code)?.icon"
              size="18"
            />
          </VAvatar>
          <span class="text-body-1 text-high-emphasis">{{ item.msao_data?.category_code || '-' }}</span>
        </template>

        <template #item.status="{ item }">
          <VChip
            v-bind="resolveStatus(item.msao_data?.status)"
            density="default"
            label
            size="small"
          />
        </template>

        <template #item.pdf="{ item }">
          <VAvatar
            size="30"
            variant="tonal"
            :color="item.msao_data?.pdf_path ? 'error' : 'default'"
            :style="item.msao_data?.pdf_path ? 'cursor: pointer;' : ''"
            @click="item.msao_data?.pdf_path && viewPdf(item.msao_data.pdf_path, item.title)"
          >
            <VIcon
              :icon="item.msao_data?.pdf_path ? 'tabler-file-type-pdf' : 'tabler-file-off'"
              size="18"
            />
          </VAvatar>
        </template>

        <template #item.board="{ item }">
          <span class="text-body-2 text-medium-emphasis">{{ findBoardForItem(item.id)?.title || '-' }}</span>
        </template>

        <template #bottom>
          <TablePagination
            v-model:page="page"
            :items-per-page="itemsPerPage"
            :total-items="totalItems"
          />
        </template>
      </VDataTableServer>
    </div>
  </div>

  <!-- PDF Viewer Drawer -->
  <VNavigationDrawer
    v-model="pdfDrawer"
    temporary
    location="end"
    width="650"
    class="scrollable-content"
  >
    <AppDrawerHeaderSection
      :title="pdfTitle"
      @cancel="closePdfDrawer"
    />

    <VDivider />

    <div style="height: calc(100vh - 64px);">
      <iframe
        :src="pdfUrl"
        style="width: 100%; height: 100%; border: none;"
        title="PDF Viewer"
      />
    </div>
  </VNavigationDrawer>

  <!-- Themed confirmation dialog -->
  <VDialog
    v-model="confirmDialog"
    width="420"
  >
    <VCard>
      <VCardTitle>
        {{ confirmTitle }}
      </VCardTitle>
      <VCardText class="text-body-2">
        {{ confirmMessage }}
      </VCardText>
      <VCardActions class="pa-4">
        <VSpacer />
        <VBtn
          variant="tonal"
          color="secondary"
          @click="handleConfirmCancel"
        >
          Cancel
        </VBtn>
        <VBtn
          variant="text"
          :color="confirmActionColor"
          @click="handleConfirmOk"
        >
          {{ confirmActionText }}
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>

  <!-- Themed snackbar -->
  <VSnackbar
    v-model="snackbar"
    :color="snackbarColor"
    timeout="4000"
  >
    {{ snackbarText }}
    <template #actions>
      <VBtn
        text
        @click="snackbar = false"
      >
        Close
      </VBtn>
    </template>
  </VSnackbar>
</template>

<style scoped>
.msao-planning-datatable {
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

/* ensure table header/footer background matches surface when elevated */
.msao-planning-datatable .v-data-table__wrapper,
.msao-planning-datatable .v-data-table-header,
.msao-planning-datatable .v-data-table__bottom {
  background-color: rgb(var(--v-theme-surface));
}

/* Status widget chip styling */
.status-chip {
  font-weight: 600;
  border-radius: 8px;
  padding-inline: 8px;
  box-shadow: none;
  text-transform: none;
}

.status-chip.status-open {
  /* tonal variant + color prop handles background; ensure readable text */
}

.status-chip.status-progress {
}

.status-chip.status-waiting {
}

/* Widget wrapper shadowing and layout */
/* Note: outer widget wrapper removed; per-widget wrappers remain */

/* Widget-related styles removed (widgets were removed from List view) */

/* status-avatar-text removed — using VChip styled like list status chips */

/* Status stacked-bar visualization */
/* Status visualization is now simple rows with icons, so previous stacked-bar CSS removed */
</style>
