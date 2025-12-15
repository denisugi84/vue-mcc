<script setup>
import KanbanBoardEditDrawer from '@/views/apps/kanban/KanbanBoardEditDrawer.vue'
import KanbanItems from '@/views/apps/kanban/KanbanItems.vue'
import {
  animations,
  remapNodes,
} from '@formkit/drag-and-drop'
import { dragAndDrop } from '@formkit/drag-and-drop/vue'
import { VForm } from 'vuetify/components/VForm'

const props = defineProps({
  kanbanData: {
    type: null,
    required: true,
  },
  groupName: {
    type: String,
    required: false,
    default: 'kanban',
  },
  globalCollapse: {
    type: [Boolean, null],
    required: false,
    default: null,
  },
})

const emit = defineEmits([
  'addNewBoard',
  'renameBoard',
  'deleteBoard',
  'addNewItem',
  'editItem',
  'deleteItem',
  'updateItemsState',
  'updateBoardState',
  'view-pdf',
])

const kanbanWrapper = ref()
const localKanbanData = ref(props.kanbanData.boards)
const isKanbanBoardEditVisible = ref(false)
const isAddNewFormVisible = ref(false)
const refAddNewBoard = ref()
const boardTitle = ref('')
const editKanbanItem = ref()

// 👉 Add new board function that emit the name and id of new board
const addNewBoard = () => {
  refAddNewBoard.value?.validate().then(valid => {
    if (valid.valid) {
      emit('addNewBoard', boardTitle.value)
      isAddNewFormVisible.value = false
      boardTitle.value = ''
    }
  })
}

const deleteBoard = boardId => {
  emit('deleteBoard', boardId)
}

const renameBoard = boardName => {
  emit('renameBoard', boardName)
}

const addNewItem = item => {
  emit('addNewItem', item)
}

const editKanbanItemFn = item => {
  if (item) {
    editKanbanItem.value = item
    isKanbanBoardEditVisible.value = true
  }
}

const updateStateFn = kanbanState => {
  emit('updateItemsState', kanbanState)
}

// 👉 initialize the drag and drop for boards (drag by header)
// initialize drag for boards: allow component-wrapped nodes that contain `.kanban-board`
dragAndDrop({
  parent: kanbanWrapper,
  values: localKanbanData,
  dragHandle: '.kanban-board-header',
  draggable: child => {
    if (!child) return false
    try {
      // direct element with class
      if (child.classList && child.classList.contains('kanban-board')) return true

      // component wrapper or other element that contains the board element
      if (child.querySelector && child.querySelector('.kanban-board')) return true
    } catch (e) {
      return false
    }
    
    return false
  },
  plugins: [animations()],
})

onMounted(() => {
  // debug: log direct children to ensure drag library sees the right elements
  nextTick(() => {
    try {
      const el = kanbanWrapper.value
      if (!el) return
      // eslint-disable-next-line no-console
      console.info('Kanban wrapper children count:', el.children.length)
      Array.from(el.children).forEach((c, i) => {
        // eslint-disable-next-line no-console
        console.info(`child[${i}]`, c.className || c.tagName, c.querySelector ? !!c.querySelector('.kanban-board') : false)
      })
    } catch (e) {
      // ignore
    }
  })
})

// assign the new kanban data to the local kanban data
watch(() => props, () => {
  // prefer this explicit board ordering; boards not in this list will be appended
  const preferredOrder = [
    'Pool',
    'PES-Boeing',
    'PES-Airbus',
    'TLG',
    'TLH',
    'TLN',
    'DPS',
    'UPG',
    'SUB',
    'KNO',
    'HLP',
    'SRG',
    'YIA',
  ]

  const boards = Array.isArray(props.kanbanData.boards) ? props.kanbanData.boards.slice() : []

  const orderMap = new Map()

  preferredOrder.forEach((title, idx) => orderMap.set(title, idx))

  // stable sort: determine sort key based on preferredOrder index or large number + original index
  const sorted = boards
    .map((b, i) => ({ b, i }))
    .sort((a, c) => {
      const ai = orderMap.has(a.b.title) ? orderMap.get(a.b.title) : preferredOrder.length + a.i
      const ci = orderMap.has(c.b.title) ? orderMap.get(c.b.title) : preferredOrder.length + c.i
      
      return ai - ci
    })
    .map(x => x.b)

  localKanbanData.value = sorted

  // 👉 remap the nodes when we rename the board: https://github.com/formkit/drag-and-drop/discussions/52#discussioncomment-8995203
  remapNodes(kanbanWrapper.value)
}, { deep: true })

const emitUpdatedTaskFn = item => {
  emit('editItem', item)
}

const deleteKanbanItemFn = item => {
  emit('deleteItem', item)
}

// 👉 update boards data when it sort
watch(localKanbanData, () => {
  const getIds = localKanbanData.value.map(board => board.id)

  emit('updateBoardState', getIds)
}, { deep: true })

// 👉 validators for add new board
const validateBoardTitle = () => {
  return props.kanbanData.boards.some(board => boardTitle.value && board.title.toLowerCase() === boardTitle.value.toLowerCase()) ? 'Board title already exists' : true
}

const hideAddNewForm = () => {
  isAddNewFormVisible.value = false
  refAddNewBoard.value?.reset()
}

// close add new item form when you loose focus from the form
onClickOutside(refAddNewBoard, hideAddNewForm)
</script>

<template>
  <div class="kanban-main-wrapper d-flex gap-4 h-100">
    <!-- 👉 kanban render  -->
    <div
      ref="kanbanWrapper"
      class="d-flex ga-6"
    >
      <template
        v-for="kb in localKanbanData"
        :key="kb.id"
      >
        <!-- 👉 kanban task render -->
        <KanbanItems
          :group-name="groupName"
          :kanban-ids="kb.items ? kb.items.map(item => item.id) : (kb.itemsIds || [])"
          :board-name="kb.title"
          :board-id="kb.id"
          :kanban-items="kanbanData.items"
          :kanban-data="kanbanData"
          :initial-collapsed="kb.title !== 'Pool'"
          :global-collapse="props.globalCollapse"
          @delete-board="deleteBoard"
          @rename-board="renameBoard"
          @add-new-item="addNewItem"
          @edit-item="editKanbanItemFn"
          @update-items-state="updateStateFn"
          @delete-item="deleteKanbanItemFn"
          @view-pdf="emit('view-pdf', $event)"
        />
      </template>
    </div>

    <!-- 👉 add new form - Hidden for MSAO Planning -->
    <div
      v-if="false"
      class="add-new-form text-no-wrap"
      style="inline-size: 10rem;"
    >
      <h6
        class="text-lg font-weight-medium cursor-pointer"
        @click="isAddNewFormVisible = !isAddNewFormVisible"
      >
        <VIcon
          size="18"
          icon="tabler-plus"
        /> Add New
      </h6>

      <!-- 👉 Form -->
      <VForm
        v-if="isAddNewFormVisible"
        ref="refAddNewBoard"
        class="mt-4"
        validate-on="submit"
        @submit.prevent="addNewBoard"
      >
        <div class="mb-4">
          <VTextField
            v-model="boardTitle"
            :rules="[requiredValidator, validateBoardTitle]"
            autofocus
            placeholder="Add Board Title"
            @keydown.esc="hideAddNewForm"
          />
        </div>
        <div class="d-flex gap-3">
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
            type="reset"
            @click="hideAddNewForm"
          >
            Cancel
          </VBtn>
        </div>
      </VForm>
    </div>
  </div>

  <!-- kanban edit drawer -->
  <KanbanBoardEditDrawer
    v-model:is-drawer-open="isKanbanBoardEditVisible"
    :kanban-item="editKanbanItem"
    @update:kanban-item="emitUpdatedTaskFn"
    @delete-kanban-item="deleteKanbanItemFn"
  />
</template>

<style lang="scss">
@use "@styles/variables/_vuetify.scss" as vuetify;

.kanban-main-wrapper {
  overflow: auto hidden;
  margin-inline-start: -0.6rem;
  min-block-size: calc(100vh - 10.5rem);
  padding-inline-start: 0.6rem;

  .add-new-form {
    .v-field__field {
      border-radius: vuetify.$border-radius-root;
      background-color: rgb(var(--v-theme-surface));
    }
  }
}
</style>
