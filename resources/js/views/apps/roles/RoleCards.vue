<script setup>
import avatar1 from '@images/avatars/avatar-1.png'
import avatar2 from '@images/avatars/avatar-2.png'
import avatar3 from '@images/avatars/avatar-3.png'
import avatar4 from '@images/avatars/avatar-4.png'
import girlUsingMobile from '@images/pages/girl-using-mobile.png'
import { onMounted, ref } from 'vue'

const roles = ref([])
const isRoleDialogVisible = ref(false)
const roleDetail = ref()
const isAddRoleDialogVisible = ref(false)

const snackbar = ref({
  show: false,
  message: '',
  color: 'success',
  timeout: 4000,
})

// Fetch roles from API
const fetchRoles = async () => {
  try {
    const response = await $api('apps/roles')

    roles.value = response.data.map(role => {
      const usersArr = Array.isArray(role.users) ? role.users : []
      const userCount = usersArr.length

      // Default avatars to use when a user has no avatar URL
      const defaultAvatars = [avatar1, avatar2, avatar3, avatar4]

      // Use avatars from database when available, otherwise fall back to local defaults
      const avatars = usersArr.slice(0, 4).map((u, idx) => {
        if (u && u.avatar) return u.avatar
        
        return defaultAvatars[idx % defaultAvatars.length]
      })

      // If role has no users, show a set of default avatars so the card still shows an avatar group
      const finalAvatars = avatars.length ? avatars : defaultAvatars.slice(0, 4)

      return {
        role: role.name,
        userCount: userCount,
        users: finalAvatars,
        details: {
          id: role.id,
          name: role.name,
          permissions: role.permissions || getPermissionsForRole(role.name),
        },
      }
    })
  } catch (error) {
    console.error('Error fetching roles:', error)
  }
}

// Function to get permissions based on role name (reflecting current routing)
const getPermissionsForRole = roleName => {
  const permissionMap = {
    'Admin': [
      { name: 'MSAO', read: true, write: true, create: true },
      { name: 'MSAO Planning', read: true, write: true, create: true },
      { name: 'User Management', read: true, write: true, create: true },
    ],
    'Maintenance Support': [
      { name: 'MSAO', read: true, write: true, create: true },
      { name: 'MSAO Planning', read: true, write: true, create: false },
      { name: 'User Management', read: true, write: false, create: false },
    ],
    'Production Engineer Support': [
      { name: 'MSAO', read: true, write: false, create: false },
      { name: 'MSAO Planning', read: true, write: false, create: false },
      { name: 'User Management', read: false, write: false, create: false },
    ],
  }

  
  return permissionMap[roleName] || []
}

// Fetch roles on mount
onMounted(() => {
  fetchRoles()
})

const editPermission = value => {
  isRoleDialogVisible.value = true
  roleDetail.value = value
}

// Handler called when the dialog emits updated role data (handles create and update)
const onRolePermissionsUpdate = async updated => {
  if (!updated) return

  const isUpdate = !!updated.id

  try {
    const payload = { name: updated.name }
    
    // include permissions when present, normalize booleans
    if (Array.isArray(updated.permissions)) {
      payload.permissions = updated.permissions.map(p => ({
        name: p.name,
        read: !!p.read,
        write: !!p.write,
        create: !!p.create,
      }))
    }

    console.log('onRolePermissionsUpdate sending payload:', payload)

    let res
    if (isUpdate) {
      res = await $api(`/apps/roles/${updated.id}`, {
        method: 'PUT',
        body: payload,
      })
    } else {
      res = await $api('/apps/roles', {
        method: 'POST',
        body: payload,
      })
    }

    console.log('onRolePermissionsUpdate received response:', res)


    // Refresh from server to ensure data parity
    await fetchRoles()

    // Show success snackbar
    snackbar.value = {
      show: true,
      message: isUpdate ? 'Role updated successfully.' : 'Role created successfully.',
      color: 'success',
      timeout: 4000,
    }
  } catch (err) {
    console.error('Failed to save role:', err)

    const message = (err && err.data && err.data.message) ? err.data.message : (err.message || 'Failed to save role. Please try again.')

    snackbar.value = {
      show: true,
      message,
      color: 'error',
      timeout: 6000,
    }
  }
}
</script>

<template>
  <VRow>
    <!-- 👉 Roles -->
    <VCol
      v-for="item in roles"
      :key="item.role"
      cols="12"
      sm="6"
      lg="4"
    >
      <VCard>
        <VCardText class="d-flex align-center pb-4">
          <div class="text-body-1">
            Total {{ item.userCount }} users
          </div>

          <VSpacer />

          <div class="v-avatar-group">
            <template
              v-for="(user, index) in item.users"
              :key="item.role + '-' + index"
            >
              <VAvatar
                v-if="index < (item.userCount > 4 ? 3 : item.users.length)"
                size="40"
                :image="user"
              />
            </template>

            <VAvatar
              v-if="item.userCount > 4"
              :color="$vuetify.theme.current.dark ? '#373B50' : '#EEEDF0'"
            >
              <span>+{{ item.userCount - 3 }}</span>
            </VAvatar>
          </div>
        </VCardText>

        <VCardText>
          <div class="d-flex justify-space-between align-center">
            <div>
              <h5 class="text-h5">
                {{ item.role }}
              </h5>
              <div class="d-flex align-center">
                <a
                  href="javascript:void(0)"
                  @click="editPermission(item.details)"
                >
                  Edit Role
                </a>
              </div>
            </div>
            <IconBtn>
              <VIcon
                icon="tabler-copy"
                class="text-high-emphasis"
              />
            </IconBtn>
          </div>
        </VCardText>
      </VCard>
    </VCol>

    <!-- 👉 Add New Role -->
    <VCol
      cols="12"
      sm="6"
      lg="4"
    >
      <VCard
        class="h-100"
        :ripple="false"
      >
        <VRow
          no-gutters
          class="h-100"
        >
          <VCol
            cols="5"
            class="d-flex flex-column justify-end align-center mt-5"
          >
            <img
              width="85"
              :src="girlUsingMobile"
            >
          </VCol>

          <VCol cols="7">
            <VCardText class="d-flex flex-column align-end justify-end gap-4">
              <VBtn
                size="small"
                @click="isAddRoleDialogVisible = true"
              >
                Add New Role
              </VBtn>
              <div class="text-end">
                Add new role,<br> if it doesn't exist.
              </div>
            </VCardText>
          </VCol>
        </VRow>
      </VCard>
      <AddEditRoleDialog 
        v-model:is-dialog-visible="isAddRoleDialogVisible" 
        @update:role-permissions="onRolePermissionsUpdate" 
      />
    </VCol>
  </VRow>

  <AddEditRoleDialog
    v-model:is-dialog-visible="isRoleDialogVisible"
    v-model:role-permissions="roleDetail"
    @update:role-permissions="onRolePermissionsUpdate"
  />

  <!-- Snackbar for notifications -->
  <VSnackbar
    v-model="snackbar.show"
    :color="snackbar.color"
    location="top end"
    :timeout="snackbar.timeout || 4000"
    rounded="sm"
    width="400"
    elevation="8"
    multi-line
  >
    {{ snackbar.message }}
    <template #actions>
      <VBtn
        icon
        variant="text"
        size="small"
        @click="snackbar.show = false"
      >
        <VIcon icon="tabler-x" />
      </VBtn>
    </template>
  </VSnackbar>
</template>
