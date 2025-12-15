<script setup>
import { computed } from 'vue'

const props = defineProps({
  page: {
    type: Number,
    required: true,
  },
  itemsPerPage: {
    type: Number,
    required: true,
  },
  totalItems: {
    type: Number,
    required: true,
  },
})

const emit = defineEmits(['update:page'])

const updatePage = value => {
  emit('update:page', value)
}

const startIndex = computed(() => {
  if (!props.totalItems || props.totalItems === 0) return 0
  
  return (props.page - 1) * props.itemsPerPage + 1
})

const endIndex = computed(() => {
  if (!props.totalItems || props.totalItems === 0) return 0
  
  return Math.min(props.page * props.itemsPerPage, props.totalItems)
})
</script>

<template>
  <div>
    <VDivider />

    <div class="d-flex align-center justify-sm-space-between justify-center flex-wrap gap-3 px-6 py-3">
      <p
        v-if="props.totalItems > 0"
        class="text-disabled mb-0"
      >
        Showing {{ startIndex }} to {{ endIndex }} of {{ props.totalItems }} entries
      </p>
      <p
        v-else
        class="text-disabled mb-0"
      >
        Showing 0 entries
      </p>

      <VPagination
        :model-value="page"
        active-color="primary"
        :length="Math.max(1, Math.ceil(props.totalItems / props.itemsPerPage))"
        :total-visible="$vuetify.display.xs ? 1 : Math.min(Math.ceil(props.totalItems / props.itemsPerPage), 5)"
        @update:model-value="updatePage"
      />
    </div>
  </div>
</template>
