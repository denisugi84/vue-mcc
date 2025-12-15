<script setup>
import KanbanCard from '@/views/apps/kanban/KanbanCard.vue'
import {
  animations,
  handleEnd,
  performTransfer,
} from '@formkit/drag-and-drop'
import { dragAndDrop } from '@formkit/drag-and-drop/vue'
import { VForm } from 'vuetify/components/VForm'

const props = defineProps({
  kanbanIds: {
    type: Array,
    required: true,
  },
  groupName: {
    type: String,
    required: true,
  },
  boardName: {
    type: String,
    required: true,
  },
  boardId: {
    type: Number,
    required: true,
  },
  kanbanData: {
    type: null,
    required: true,
  },
  initialCollapsed: {
    type: Boolean,
    required: false,
    default: false,
  },
  globalCollapse: {
    type: [Boolean, null],
    required: false,
    default: null,
  },
})

const emit = defineEmits([
  'renameBoard',
  'deleteBoard',
  'addNewItem',
  'editItem',
  'updateItemsState',
  'deleteItem',
  'view-pdf',
])

const refKanbanBoard = ref()
const localBoardName = ref(props.boardName)
const localIds = ref(props.kanbanIds)
const isAddNewFormVisible = ref(false)
const isBoardNameEditing = ref(false)
const isCollapsed = ref(false)

// localStorage key for storing collapsed state for this board
const storageKey = `kanban.board.${ props.boardId }.collapsed`

// initialize collapse state from localStorage if present, otherwise use initialCollapsed
onMounted(() => {
  try {
    const stored = localStorage.getItem(storageKey)
    if (stored !== null) {
      isCollapsed.value = stored === 'true'
    } else {
      isCollapsed.value = !!props.initialCollapsed
    }
  } catch (e) {
    isCollapsed.value = !!props.initialCollapsed
  }

  nextTick(initDrag)
})

// react to global collapse command from parent; override persisted value
// Apply global collapse/expand override from parent, but do NOT overwrite per-board stored preference.
watch(() => props.globalCollapse, val => {
  if (val === true || val === false) {
    isCollapsed.value = val

    // Do NOT write to per-board localStorage here; keep per-board persisted preference intact.
  }
}, { immediate: true })

const refForm = ref()
const newTaskTitle = ref('')
const refKanbanBoardTitle = ref()
const boardHeader = ref()

// Drag visual helpers
const isDragging = ref(false)
const isDragOver = ref(false)

const onDocumentPointerDown = e => {
  try {
    if (e.target && e.target.closest && e.target.closest('.kanban-card')) {
      isDragging.value = true
    }
  } catch (err) {
    // ignore
  }
}

const onDocumentPointerUp = () => {
  isDragging.value = false
  isDragOver.value = false
}

onMounted(() => {
  document.addEventListener('pointerdown', onDocumentPointerDown)
  document.addEventListener('pointerup', onDocumentPointerUp)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onDocumentPointerDown)
  document.removeEventListener('pointerup', onDocumentPointerUp)
})

// 👉 Get board color based on status
const getBoardColor = statusName => {
  const colorMap = {
    'Open': 'info',
    'Progress': 'warning',
    'Waiting DFP': 'secondary',
    'Closed': 'success',
    'Cancel': 'error',
  }
  
  return colorMap[statusName] || 'surface'
}

// 👉 required validator
const boardActions = [
  {
    title: 'Rename',
    prependIcon: 'tabler-pencil',
    onClick: () => {
      isBoardNameEditing.value = true
    },
  },
  {
    title: 'Delete',
    prependIcon: 'tabler-trash',
    onClick: () => emit('deleteBoard', props.boardId),
  },
]

// 👉 emit rename board event
const renameBoard = () => {
  refKanbanBoardTitle.value?.validate().then(valid => {
    if (valid.valid) {
      emit('renameBoard', {
        oldName: props.boardName,
        newName: localBoardName.value,
        boardId: props.boardId,
      })
      isBoardNameEditing.value = false
    }
  })
}

// 👉 emit add new item event
const addNewItem = () => {
  refForm.value?.validate().then(valid => {
    if (valid.valid) {
      emit('addNewItem', {
        itemTitle: newTaskTitle.value,
        boardName: props.boardName,
        boardId: props.boardId,
      })
      isAddNewFormVisible.value = false
      newTaskTitle.value = ''
    }
  })
}

// 👉 initialize draggable (safe init + re-init when board becomes visible)
const dragBound = ref(false)

const initDrag = () => {
  if (!refKanbanBoard.value || !refKanbanBoard.value) return
  if (dragBound.value) return

  const el = refKanbanBoard.value
  try {
    const style = window.getComputedStyle(el)
    if (style && (style.display === 'none' || style.visibility === 'hidden')) return
  } catch (e) {
    // ignore (server-side or unexpected)
  }

  dragAndDrop({
    parent: refKanbanBoard,
    values: localIds,
    group: props.groupName,
    draggable: child => child.classList.contains('kanban-card'),
    plugins: [animations()],
    performTransfer: (state, data) => {
      performTransfer(state, data)

      // Accept drops silently when collapsed (do not auto-expand)
      emit('updateItemsState', {
        boardId: props.boardId,
        ids: localIds.value,
      })
    },
    handleEnd: data => {
      handleEnd(data)

      // Do not auto-expand on drag end; keep collapsed state as-is
      isDragging.value = false
      isDragOver.value = false
      emit('updateItemsState', {
        boardId: props.boardId,
        ids: localIds.value,
      })
    },
  })

  dragBound.value = true
}

// persist collapse state when changed
watch(() => isCollapsed.value, val => {
  try {
    localStorage.setItem(storageKey, val ? 'true' : 'false')
  } catch (e) {
    // ignore storage errors
  }
})

// re-init when the board is expanded so bindings attach when element becomes visible
watch(() => isCollapsed.value, collapsed => {
  if (!collapsed) {
    nextTick(() => {
      initDrag()
    })
  }
})

// 👉 watch kanbanIds its is useful when you add new task
watch(() => props, () => {
  localIds.value = props.kanbanIds
}, {
  immediate: true,
  deep: true,
})

const resolveItemUsingId = id => props.kanbanData.items.find(item => item.id === id)

const deleteItem = item => {
  emit('deleteItem', item)
}

// 👉 reset add new item form when esc or close
const hideAddNewForm = () => {
  isAddNewFormVisible.value = false
  refForm.value?.reset()
}

// close add new item form when you loose focus from the form
onClickOutside(refForm, hideAddNewForm)

// close board name form when you loose focus from the form
onClickOutside(refKanbanBoardTitle, () => {
  isBoardNameEditing.value = false
})

// 👉 reset board rename form when esc or close
const hideResetBoardNameForm = () => {
  isBoardNameEditing.value = false
  localBoardName.value = props.boardName
}

const handleEnterKeydown = event => {
  if (event.key === 'Enter' && !event.shiftKey)
    addNewItem()
}

// computed helper: whether this board currently has items (safe check)
const hasItems = computed(() => Array.isArray(localIds.value) && localIds.value.length > 0)
</script>

<template>
  <VCard
    class="kanban-board"
    :class="{ 'collapsed': isCollapsed }"
  >
    <!-- 👉 board heading and title -->
    <div
      ref="boardHeader"
      class="kanban-board-header pa-4 pb-2"
      :class="{ 'collapsed': isCollapsed, 'drag-over': isDragOver }"
    >
      <VForm
        v-if="isBoardNameEditing"
        ref="refKanbanBoardTitle"
        @submit.prevent="renameBoard"
      >
        <VTextField
          v-model="localBoardName"
          autofocus
          variant="underlined"
          :rules="[requiredValidator]"
          hide-details
          class="border-0"
          @keydown.esc="hideResetBoardNameForm"
        >
          <template #append-inner>
            <VIcon
              size="20"
              color="success"
              icon="tabler-check"
              class="me-1"
              @click="renameBoard"
            />

            <VIcon
              size="20"
              color="error"
              icon="tabler-x"
              @click="hideResetBoardNameForm"
            />
          </template>
        </VTextField>
      </VForm>

      <div
        v-else
        class="d-flex align-center justify-space-between"
        @pointerenter="isDragging && (isDragOver = true)"
        @pointerleave="isDragOver = false"
      >
        <div
          v-if="!isCollapsed"
          class="d-flex align-center gap-2"
        >
          <h4 class="text-lg font-weight-medium text-truncate">
            {{ boardName }}
          </h4>
          <div class="status-count">
            {{ localIds.length }}
          </div>
        </div>

        <div
          v-else
          class="collapsed-header"
        >
          <h4 class="collapsed-title">
            {{ boardName }}
          </h4>
          <div class="status-count">
            {{ localIds.length }}
          </div>
        </div>

        <div class="d-flex align-center gap-2">
          <!-- Collapse/Expand Button -->
          <VBtn
            icon
            variant="text"
            size="x-small"
            @click="isCollapsed = !isCollapsed"
          >
            <VIcon
              :icon="isCollapsed ? 'tabler-chevrons-right' : 'tabler-chevrons-left'"
              size="18"
            />
          </VBtn>

          <!-- Hidden for MSAO Planning - status boards should not be moved/deleted -->
          <VIcon
            v-if="false"
            class="drag-handler"
            size="20"
            icon="tabler-arrows-move"
          />

          <MoreBtn
            v-if="false"
            size="28"
            icon-size="20"
            class="text-high-emphasis"
            :menu-list="boardActions"
            item-props
          />
        </div>
      </div>
    </div>

    <!-- 👉 draggable task start here -->
    <div
      ref="refKanbanBoard"
      class="kanban-board-drop-zone d-flex flex-column gap-4"
      :class="[{ 'pb-4': hasItems }, { 'empty-drop': !hasItems }]"
    >
      <!-- Ensure there's a small visible hit area for empty collapsed boards -->
      <div
        v-if="!hasItems"
        class="empty-placeholder"
        aria-hidden="true"
      />
      <template
        v-for="id in localIds"
        :key="id"
      >
        <div class="kanban-card">
          <KanbanCard
            :item="resolveItemUsingId(id)"
            :board-id="props.boardId"
            :board-name="props.boardName"
            @delete-kanban-item="deleteItem"
            @click="emit('editItem', { item: resolveItemUsingId(id), boardId: props.boardId, boardName: props.boardName })"
            @view-pdf="emit('view-pdf', $event)"
          />
        </div>
      </template>
    </div>

    <!-- 👉 Add new Form - Hidden for MSAO Planning -->
    <VCardText
      v-if="false && !isCollapsed"
      class="add-new-form pt-0"
    >
      <h6
        class="text-base font-weight-regular cursor-pointer"
        @click="isAddNewFormVisible = !isAddNewFormVisible"
      >
        <VIcon
          size="15"
          icon="tabler-plus"
        /> Add New Item
      </h6>

      <VForm
        v-if="isAddNewFormVisible"
        ref="refForm"
        class="mt-4"
        validate-on="submit"
        @submit.prevent="addNewItem"
      >
        <div class="mb-4">
          <VTextarea
            v-model="newTaskTitle"
            :rules="[requiredValidator]"
            placeholder="Add Content"
            autofocus
            rows="2"
            @keydown.enter="handleEnterKeydown"
            @keydown.esc="hideAddNewForm"
          />
        </div>
        <div class="d-flex gap-4 flex-wrap">
          <VBtn
            size="small"
            type="submit"
          >
            Add
          </VBtn>
          <VBtn
            size="small"
            variant="tonal"
            color="secondary"
            @click="hideAddNewForm"
          >
            Cancel
          </VBtn>
        </div>
      </VForm>
    </VCardText>
  </VCard>
</template>

<style lang="scss">
.kanban-board {
  inline-size: 16.875rem;
  min-inline-size: 16.875rem;
  transition: all 0.3s ease;
  background-color: rgb(var(--v-theme-surface)) !important;

  &.collapsed {
    inline-size: 3.5rem;
    min-inline-size: 3.5rem;
  }
}

.kanban-board-header {
  transition: all 0.3s ease;

  &.drag-over {
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
    outline: 2px solid rgba(var(--v-theme-primary), 0.12);
    background-color: rgba(var(--v-theme-primary), 0.03);
  }

  .drag-handler {
    cursor: grab;
    opacity: 0;

    &:active {
      cursor: grabbing;
    }
  }

  &:hover {
    .drag-handler {
      opacity: 1;
    }
  }
}

.collapsed-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  inline-size: 100%;
}

.collapsed-title {
  writing-mode: vertical-rl;
  font-size: 0.875rem;
  font-weight: 600;
  white-space: nowrap;
  margin: 0;
}

.status-count {
  display: flex;
  align-items: center;
  justify-content: center;
  min-inline-size: 1.5rem;
  block-size: 1.5rem;
  border-radius: 50%;
  background-color: rgb(var(--v-theme-primary));
  color: rgb(var(--v-theme-on-primary));
  font-size: 0.75rem;
  font-weight: 600;
}

.kanban-board-drop-zone {
  min-block-size: 200px;
}

.kanban-board.collapsed .kanban-board-drop-zone {
  /* Keep a small, positioned hit area so collapsed boards reliably accept drops.
     Using a small block-size (instead of 0) ensures the drag library can detect
     a target even when the board is collapsed and contains items. */
  block-size: 2.25rem;
  min-block-size: 2.25rem;
  padding-block-start: 0.25rem;
  padding-block-end: 0.25rem;
  overflow: hidden;
  pointer-events: auto;
  position: relative;
  z-index: 20;
}

/* When the collapsed board is empty, provide a small hit area so drops succeed */
.kanban-board.collapsed .kanban-board-drop-zone.empty-drop {
  block-size: 2.25rem;
  min-block-size: 2.25rem;
  padding-block-start: 0.25rem;
  padding-block-end: 0.25rem;
}

/* placeholder used to ensure there's an actual element to receive drops */
.kanban-board .kanban-board-drop-zone .empty-placeholder {
  inline-size: 100%;
  block-size: 100%;
}
</style>
