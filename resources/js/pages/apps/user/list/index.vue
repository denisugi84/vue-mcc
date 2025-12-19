<script setup>
import AddNewUserDrawer from '@/views/apps/user/list/AddNewUserDrawer.vue'

const searchQuery = ref('')
const selectedRole = ref([])
const selectedPlan = ref()
const selectedStatus = ref()
const selectedUnit = ref([])
const viewMode = ref('table') // 'table' or 'card'

// Data table options
const itemsPerPage = ref(10)
const page = ref(1)
const sortBy = ref()
const orderBy = ref()
const selectedRows = ref([])

const updateOptions = options => {
  sortBy.value = options.sortBy[0]?.key
  orderBy.value = options.sortBy[0]?.order
}

// Headers
const headers = [
  {
    title: 'User',
    key: 'user',
  },
  {
    title: 'Username',
    key: 'username',
  },
  {
    title: 'Email',
    key: 'email',
  },
  {
    title: 'Unit',
    key: 'unit',
  },
  {
    title: 'Role',
    key: 'role',
  },
  {
    title: 'Status',
    key: 'status',
  },
  {
    title: 'Actions',
    key: 'actions',
    sortable: false,
  },
]

const {
  data: usersData,
  execute: fetchUsers,
} = await useApi(createUrl('/apps/users', {
  query: {
    q: searchQuery,
    status: selectedStatus,
    plan: selectedPlan,
    role: selectedRole,
    unit: selectedUnit,
    itemsPerPage,
    page,
    sortBy,
    orderBy,
  },
}))

const users = computed(() => usersData.value.users)
const totalUsers = computed(() => usersData.value.total)

// 👉 Fetch roles and units from API
const { data: rolesData, execute: fetchRoles } = await useApi('/apps/roles')

definePage({ meta: { action: 'read', subject: 'User Management' } })

const { data: unitsData, execute: fetchUnits } = await useApi('/apps/units')

const roles = computed(() => {
  if (!rolesData.value?.data) return []
  
  return rolesData.value.data.map(role => ({
    title: role.name,
    value: role.id,
  }))
})

const units = computed(() => {
  if (!unitsData.value?.data) return []
  
  return unitsData.value.data.map(unit => ({
    title: unit.name,
    value: unit.id,
  }))
})

const status = [
  {
    title: 'Active',
    value: 1,
  },
  {
    title: 'Inactive',
    value: 0,
  },
]

const resolveUserRoleVariant = role => {
  // Handle null/undefined role values
  if (!role || typeof role !== 'string') {
    return {
      color: 'secondary',
      icon: 'tabler-user',
    }
  }
  
  const roleLowerCase = role.toLowerCase()
  if (roleLowerCase === 'subscriber')
    return {
      color: 'success',
      icon: 'tabler-user',
    }
  if (roleLowerCase === 'author')
    return {
      color: 'error',
      icon: 'tabler-device-desktop',
    }
  if (roleLowerCase === 'maintainer' || roleLowerCase === 'maintenance support')
    return {
      color: 'info',
      icon: 'tabler-chart-pie',
    }
  if (roleLowerCase === 'editor')
    return {
      color: 'warning',
      icon: 'tabler-edit',
    }
  if (roleLowerCase === 'admin')
    return {
      color: 'primary',
      icon: 'tabler-crown',
    }
  if (roleLowerCase === 'production engineer support')
    return {
      color: 'success',
      icon: 'tabler-tool',
    }
  
  return {
    color: 'primary',
    icon: 'tabler-user',
  }
}

const resolveUserStatusVariant = stat => {
  // Handle integer status (1 = active, 0 = inactive)
  if (typeof stat === 'number') {
    return stat === 1 ? 'success' : 'secondary'
  }
  
  // Handle string status for backward compatibility
  const statLowerCase = String(stat).toLowerCase()
  if (statLowerCase === 'pending')
    return 'warning'
  if (statLowerCase === 'active' || statLowerCase === '1')
    return 'success'
  if (statLowerCase === 'inactive' || statLowerCase === '0')
    return 'secondary'
  
  return 'primary'
}

const isAddNewUserDrawerVisible = ref(false)
const editingUser = ref(null)

const snackbar = ref({
  show: false,
  message: '',
  color: 'success',
  timeout: 4000,
})

const openAddDrawer = () => {
  editingUser.value = null
  isAddNewUserDrawerVisible.value = true
}

const openEditDrawer = user => {
  editingUser.value = user
  isAddNewUserDrawerVisible.value = true
}

const addNewUser = async userData => {
  try {
    await $api('/apps/users', {
      method: 'POST',
      body: userData,
    })

    snackbar.value = {
      show: true,
      message: 'User added successfully',
      color: 'success',
      timeout: 4000,
    }

    // Refetch Users
    fetchUsers()
    fetchAllUsers()
  } catch (error) {
    console.error('Error adding user:', error)
    snackbar.value = {
      show: true,
      message: error.data?.message || 'Failed to add user. Please try again.',
      color: 'error',
      timeout: 6000,
    }
  }
}

const updateUser = async userData => {
  try {
    console.log('Updating user with data:', userData)

    const response = await $api(`/apps/users/${userData.id}`, {
      method: 'PUT',
      body: userData,
    })

    console.log('Update response:', response)

    snackbar.value = {
      show: true,
      message: 'User updated successfully',
      color: 'success',
      timeout: 4000,
    }

    // Refetch Users
    await fetchUsers()
    await fetchAllUsers()
  } catch (error) {
    console.error('Error updating user:', error)
    console.error('Error details:', error.data)
    snackbar.value = {
      show: true,
      message: error.data?.message || error.message || 'Failed to update user. Please try again.',
      color: 'error',
      timeout: 6000,
    }
  }
}

const handleUserData = async userData => {
  console.log('handleUserData called with:', userData)
  console.log('editingUser:', editingUser.value)
  
  if (editingUser.value) {
    await updateUser(userData)
  } else {
    await addNewUser(userData)
  }
}

const isDeleteDialogOpen = ref(false)
const userToDelete = ref(null)

const confirmDelete = user => {
  userToDelete.value = user
  isDeleteDialogOpen.value = true
}

const deleteUser = async () => {
  if (!userToDelete.value) return

  try {
    await $api(`/apps/users/${userToDelete.value.id}`, { method: 'DELETE' })

    snackbar.value = {
      show: true,
      message: 'User deleted successfully',
      color: 'success',
      timeout: 4000,
    }

    // Delete from selectedRows
    const index = selectedRows.value.findIndex(row => row === userToDelete.value.id)
    if (index !== -1)
      selectedRows.value.splice(index, 1)

    // Refetch Users
    fetchUsers()
    fetchAllUsers()
  } catch (error) {
    console.error('Error deleting user:', error)
    snackbar.value = {
      show: true,
      message: error.data?.message || 'Failed to delete user. Please try again.',
      color: 'error',
      timeout: 6000,
    }
  } finally {
    isDeleteDialogOpen.value = false
    userToDelete.value = null
  }
}

// Fetch all users for widget counts
const {
  data: allUsersData,
  execute: fetchAllUsers,
} = await useApi('/apps/users?itemsPerPage=1000')

const widgetData = computed(() => {
  const allUsers = allUsersData.value?.users || []
  const totalCount = allUsers.length
  const tlc1Count = allUsers.filter(u => u.unit === 'JKTTLC-1').length
  const tlc2Count = allUsers.filter(u => u.unit === 'JKTTLC-2').length
  const tlc3Count = allUsers.filter(u => u.unit === 'JKTTLC-3').length

  return [
    {
      title: 'Total Users',
      value: totalCount.toString(),
      desc: 'All registered users',
      icon: 'tabler-users',
      iconColor: 'primary',
    },
    {
      title: 'Unit JKTTLC-1',
      value: tlc1Count.toString(),
      desc: 'Users in TLC-1',
      icon: 'tabler-user-check',
      iconColor: 'success',
    },
    {
      title: 'Unit JKTTLC-2',
      value: tlc2Count.toString(),
      desc: 'Users in TLC-2',
      icon: 'tabler-user-check',
      iconColor: 'info',
    },
    {
      title: 'Unit JKTTLC-3',
      value: tlc3Count.toString(),
      desc: 'Users in TLC-3',
      icon: 'tabler-user-check',
      iconColor: 'warning',
    },
  ]
})
</script>

<template>
  <section>
    <!-- 👉 Widgets -->
    <div class="d-flex mb-6">
      <VRow>
        <template
          v-for="(data, id) in widgetData"
          :key="id"
        >
          <VCol
            cols="12"
            md="3"
            sm="6"
          >
            <VCard>
              <VCardText>
                <div class="d-flex justify-space-between">
                  <div class="d-flex flex-column gap-y-1">
                    <div class="text-body-1 text-high-emphasis">
                      {{ data.title }}
                    </div>
                    <div class="d-flex gap-x-2 align-center">
                      <h4 class="text-h4">
                        {{ data.value }}
                      </h4>
                    </div>
                    <div class="text-sm">
                      {{ data.desc }}
                    </div>
                  </div>
                  <VAvatar
                    :color="data.iconColor"
                    variant="tonal"
                    rounded
                    size="42"
                  >
                    <VIcon
                      :icon="data.icon"
                      size="26"
                    />
                  </VAvatar>
                </div>
              </VCardText>
            </VCard>
          </VCol>
        </template>
      </VRow>
    </div>

    <VCard class="mb-6">
      <VCardItem class="pb-4">
        <VCardTitle>Filters</VCardTitle>
      </VCardItem>

      <VCardText>
        <VRow>
          <!-- 👉 Select Role -->
          <VCol
            cols="12"
            sm="4"
          >
            <AppSelect
              v-model="selectedRole"
              placeholder="Select Role"
              :items="roles"
              clearable
              clear-icon="tabler-x"
              multiple
              chips
            />
          </VCol>
          <!-- 👉 Select Unit -->
          <VCol
            cols="12"
            sm="4"
          >
            <AppSelect
              v-model="selectedUnit"
              placeholder="Select Unit"
              :items="units"
              clearable
              clear-icon="tabler-x"
              multiple
              chips
            />
          </VCol>
          <!-- 👉 Select Status -->
          <VCol
            cols="12"
            sm="4"
          >
            <AppSelect
              v-model="selectedStatus"
              placeholder="Select Status"
              :items="status"
              clearable
              clear-icon="tabler-x"
            />
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <VCardText class="d-flex flex-wrap gap-4">
        <div class="me-3 d-flex gap-3">
          <AppSelect
            :model-value="itemsPerPage"
            :items="[
              { value: 10, title: '10' },
              { value: 25, title: '25' },
              { value: 50, title: '50' },
              { value: 100, title: '100' },
              { value: -1, title: 'All' },
            ]"
            style="inline-size: 6.25rem;"
            @update:model-value="itemsPerPage = parseInt($event, 10)"
          />
        </div>
        <VSpacer />

        <div class="app-user-search-filter d-flex align-center flex-wrap gap-4">
          <!-- 👉 Search  -->
          <div style="inline-size: 15.625rem;">
            <AppTextField
              v-model="searchQuery"
              placeholder="Search User"
            />
          </div>

          <!-- 👉 View Toggle -->
          <VBtn
            icon
            variant="tonal"
            color="primary"
            @click="viewMode = viewMode === 'table' ? 'card' : 'table'"
          >
            <VIcon :icon="viewMode === 'table' ? 'tabler-layout-grid' : 'tabler-list'" />
            <VTooltip
              activator="parent"
              location="top"
            >
              Switch to {{ viewMode === 'table' ? 'Card' : 'Table' }} View
            </VTooltip>
          </VBtn>
              
          <!-- 👉 Add user button -->
          <VBtn
            prepend-icon="tabler-plus"
            variant="elevated"
            color="primary"
            @click="openAddDrawer"
          >
            Add New User
          </VBtn>
        </div>
      </VCardText>

      <VDivider />

      <!-- SECTION datatable -->
      <VDataTableServer
        v-show="viewMode === 'table'"
        v-model:items-per-page="itemsPerPage"
        v-model:model-value="selectedRows"
        v-model:page="page"
        :items="users"
        item-value="id"
        :items-length="totalUsers"
        :headers="headers"
        class="text-no-wrap"
        show-select
        @update:options="updateOptions"
      >
        <!-- User -->
        <template #item.user="{ item }">
          <div class="d-flex align-center gap-x-4">
            <VAvatar
              size="34"
              :variant="!item.avatar ? 'tonal' : undefined"
              :color="!item.avatar ? resolveUserRoleVariant(item.role).color : undefined"
            >
              <VImg
                v-if="item.avatar"
                :src="item.avatar"
              />
              <span v-else>{{ avatarText(item.fullName || item.full_name) }}</span>
            </VAvatar>
            <div class="text-body-1 text-high-emphasis">
              {{ item.fullName || item.full_name || '-' }}
            </div>
          </div>
        </template>

        <!-- Username -->
        <template #item.username="{ item }">
          <div class="text-body-1 text-high-emphasis">
            {{ item.username || '-' }}
          </div>
        </template>

        <!-- Email -->
        <template #item.email="{ item }">
          <div class="text-body-1">
            {{ item.email || '-' }}
          </div>
        </template>

        <!-- Unit -->
        <template #item.unit="{ item }">
          <div class="text-body-1">
            {{ item.unit || '-' }}
          </div>
        </template>

        <!-- 👉 Role -->
        <template #item.role="{ item }">
          <div class="d-flex align-center gap-x-2">
            <VIcon
              :size="22"
              :icon="resolveUserRoleVariant(item.role).icon"
              :color="resolveUserRoleVariant(item.role).color"
            />

            <div class="text-capitalize text-high-emphasis text-body-1">
              {{ item.role }}
            </div>
          </div>
        </template>

        <!-- Status -->
        <template #item.status="{ item }">
          <VChip
            :color="resolveUserStatusVariant(item.status)"
            size="small"
            label
            class="text-capitalize"
          >
            {{ typeof item.status === 'number' ? (item.status === 1 ? 'Active' : 'Inactive') : item.status }}
          </VChip>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <VBtn
            icon
            size="small"
            variant="text"
            color="default"
            @click="openEditDrawer(item)"
          >
            <VIcon
              icon="tabler-pencil"
              size="20"
            />
          </VBtn>

          <VBtn
            icon
            size="small"
            variant="text"
            color="error"
            @click="confirmDelete(item)"
          >
            <VIcon
              icon="tabler-trash"
              size="20"
            />
          </VBtn>
        </template>

        <!-- pagination -->
        <template #bottom>
          <TablePagination
            v-model:page="page"
            :items-per-page="itemsPerPage"
            :total-items="totalUsers"
          />
        </template>
      </VDataTableServer>
      <!-- SECTION -->

      <!-- SECTION Card View -->
      <div v-show="viewMode === 'card'">
        <VCardText>
          <VRow>
            <VCol
              v-for="user in users"
              :key="user.id"
              cols="12"
              sm="6"
              md="4"
              lg="3"
            >
              <VCard>
                <VCardText>
                  <div class="d-flex justify-space-between align-start mb-2">
                    <VAvatar
                      :image="user.avatar"
                      size="80"
                    />
                    <div class="d-flex gap-1">
                      <VBtn
                        icon
                        size="small"
                        variant="tonal"
                        color="primary"
                        @click="openEditDrawer(user)"
                      >
                        <VIcon
                          icon="tabler-pencil"
                          size="18"
                        />
                      </VBtn>
                      <VBtn
                        icon
                        size="small"
                        variant="tonal"
                        color="error"
                        @click="confirmDelete(user)"
                      >
                        <VIcon
                          icon="tabler-trash"
                          size="18"
                        />
                      </VBtn>
                    </div>
                  </div>

                  <div class="text-center mt-4">
                    <h6 class="text-h6 mb-1">
                      {{ user.full_name }}
                    </h6>
                    <div class="text-body-2 text-medium-emphasis mb-3">
                      @{{ user.username }}
                    </div>

                    <VChip
                      size="small"
                      :color="resolveUserRoleVariant(user.role).color"
                      class="mb-3"
                    >
                      <VIcon
                        :icon="resolveUserRoleVariant(user.role).icon"
                        start
                      />
                      {{ user.role }}
                    </VChip>

                    <VDivider class="my-3" />

                    <div class="d-flex justify-space-between text-body-2 mb-2">
                      <span class="text-medium-emphasis">Email:</span>
                      <span class="text-high-emphasis">{{ user.email }}</span>
                    </div>

                    <div class="d-flex justify-space-between text-body-2 mb-2">
                      <span class="text-medium-emphasis">Unit:</span>
                      <span class="text-high-emphasis">{{ user.unit }}</span>
                    </div>

                    <div class="d-flex justify-space-between text-body-2">
                      <span class="text-medium-emphasis">Status:</span>
                      <VChip
                        :color="resolveUserStatusVariant(user.status)"
                        size="small"
                        label
                      >
                        {{ typeof user.status === 'number' ? (user.status === 1 ? 'Active' : 'Inactive') : user.status }}
                      </VChip>
                    </div>
                  </div>
                </VCardText>
              </VCard>
            </VCol>
          </VRow>
        </VCardText>

        <!-- Pagination for Card View -->
        <VCardText>
          <TablePagination
            v-model:page="page"
            :items-per-page="itemsPerPage"
            :total-items="totalUsers"
          />
        </VCardText>
      </div>
    </VCard>
    <!-- 👉 Add New User -->
    <AddNewUserDrawer
      v-model:is-drawer-open="isAddNewUserDrawerVisible"
      :user="editingUser"
      @user-data="handleUserData"
    />

    <!-- Delete Confirmation Dialog -->
    <VDialog
      v-model="isDeleteDialogOpen"
      max-width="500"
    >
      <VCard>
        <VCardTitle class="text-h5 pa-4">
          Confirm Delete
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <div class="mb-4">
            <VIcon
              icon="tabler-alert-circle"
              size="48"
              color="warning"
              class="mb-4"
            />
          </div>
          <div class="text-body-1">
            Are you sure you want to delete user <strong>{{ userToDelete?.full_name }}</strong>?
          </div>
          <div class="text-body-2 text-medium-emphasis mt-2">
            Username: {{ userToDelete?.username }}
          </div>
          <VAlert
            type="warning"
            variant="tonal"
            class="mt-4"
          >
            This action cannot be undone.
          </VAlert>
        </VCardText>
        <VDivider />
        <VCardActions class="pa-4">
          <VSpacer />
          <VBtn
            color="secondary"
            variant="tonal"
            @click="isDeleteDialogOpen = false"
          >
            Cancel
          </VBtn>
          <VBtn
            color="error"
            @click="deleteUser"
          >
            Delete User
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Snackbar -->
    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      :timeout="snackbar.timeout"
      location="top end"
    >
      {{ snackbar.message }}
    </VSnackbar>
  </section>
</template>
