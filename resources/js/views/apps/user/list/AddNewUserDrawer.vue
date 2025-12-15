<script setup>
import { emailValidator, requiredValidator } from '@/@core/utils/validators'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'

const props = defineProps({
  isDrawerOpen: {
    type: Boolean,
    required: true,
  },
  user: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits([
  'update:isDrawerOpen',
  'userData',
])

const isFormValid = ref(false)
const refForm = ref()
const fullName = ref('')
const userName = ref('')
const email = ref('')
const password = ref('')
const unit = ref()
const role = ref()
const status = ref()

// Check if editing
const isEditing = computed(() => props.user !== null)

// Watch for user prop changes to populate form
watch(() => props.user, newUser => {
  if (newUser) {
    fullName.value = newUser.full_name || ''
    userName.value = newUser.username || ''
    email.value = newUser.email || ''
    
    // Handle unit - if it's a string (name), find the ID
    if (newUser.unit_id) {
      unit.value = newUser.unit_id
    } else if (newUser.unit && typeof newUser.unit === 'string') {
      const foundUnit = unitsData.value?.data.find(u => u.name === newUser.unit)

      unit.value = foundUnit ? foundUnit.id : ''
    } else {
      unit.value = ''
    }
    
    // Handle role - if it's a string (name), find the ID
    if (newUser.role_id) {
      role.value = newUser.role_id
    } else if (newUser.role && typeof newUser.role === 'string') {
      const foundRole = rolesData.value?.data.find(r => r.name === newUser.role)

      role.value = foundRole ? foundRole.id : ''
    } else {
      role.value = ''
    }
    
    status.value = newUser.status
  } else {
    // Reset form for new user
    fullName.value = ''
    userName.value = ''
    email.value = ''
    password.value = ''
    unit.value = ''
    role.value = ''
    status.value = 1
  }
}, { immediate: true })

// 👉 drawer close
const closeNavigationDrawer = () => {
  emit('update:isDrawerOpen', false)
  nextTick(() => {
    refForm.value?.reset()
    refForm.value?.resetValidation()
  })
}

const onSubmit = () => {
  refForm.value?.validate().then(({ valid }) => {
    if (valid) {
      const userData = {
        full_name: fullName.value,
        username: userName.value,
        email: email.value,
        unit_id: unit.value,
        role_id: role.value,
        status: status.value,
      }

      if (isEditing.value) {
        userData.id = props.user.id

        // Only include password if it's been changed
        if (password.value) {
          userData.password = password.value
        }
      } else {
        // For new users, include password (will default to username if empty)
        if (password.value) {
          userData.password = password.value
        }
      }

      console.log('Submitting user data:', userData)
      console.log('Unit value:', unit.value, 'Role value:', role.value)
      console.log('Is editing:', isEditing.value)

      emit('userData', userData)
      emit('update:isDrawerOpen', false)
      nextTick(() => {
        refForm.value?.reset()
        refForm.value?.resetValidation()
      })
    }
  })
}

const handleDrawerModelValueUpdate = val => {
  emit('update:isDrawerOpen', val)
}

// Fetch roles and units from API
const { data: rolesData } = await useApi('/apps/roles')
const { data: unitsData } = await useApi('/apps/units')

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

const statuses = [
  { title: 'Active', value: 1 },
  { title: 'Inactive', value: 0 },
]
</script>

<template>
  <VNavigationDrawer
    data-allow-mismatch
    temporary
    :width="400"
    location="end"
    class="scrollable-content"
    :model-value="props.isDrawerOpen"
    @update:model-value="handleDrawerModelValueUpdate"
  >
    <!-- 👉 Title -->
    <AppDrawerHeaderSection
      :title="isEditing ? 'Edit User' : 'Add New User'"
      @cancel="closeNavigationDrawer"
    />

    <VDivider />

    <PerfectScrollbar :options="{ wheelPropagation: false }">
      <VCard flat>
        <VCardText>
          <!-- 👉 Form -->
          <VForm
            ref="refForm"
            v-model="isFormValid"
            @submit.prevent="onSubmit"
          >
            <VRow>
              <!-- 👉 Full name -->
              <VCol cols="12">
                <AppTextField
                  v-model="fullName"
                  :rules="[requiredValidator]"
                  label="Full Name"
                  placeholder="Deni Sugianto"
                />
              </VCol>

              <!-- 👉 Username -->
              <VCol cols="12">
                <AppTextField
                  v-model="userName"
                  :rules="[requiredValidator, v => /^\d{6}$/.test(v) || 'Username must be exactly 6 digits']"
                  label="Username"
                  placeholder="531871"
                  :readonly="isEditing"
                />
              </VCol>

              <!-- 👉 Password -->
              <VCol cols="12">
                <AppTextField
                  v-model="password"
                  type="password"
                  label="Password"
                  :placeholder="isEditing ? 'Leave blank to keep current password' : 'Leave blank to use username as password'"
                />
              </VCol>

              <!-- 👉 Email -->
              <VCol cols="12">
                <AppTextField
                  v-model="email"
                  :rules="[requiredValidator, emailValidator]"
                  label="Email"
                  placeholder="deni@gmf-aeroasia.co.id"
                />
              </VCol>

              <!-- 👉 Unit -->
              <VCol cols="12">
                <AppAutocomplete
                  v-model="unit"
                  label="Select Unit"
                  placeholder="Select Unit"
                  :rules="[requiredValidator]"
                  :items="units"
                  item-title="title"
                  item-value="value"
                  auto-select-first
                />
              </VCol>

              <!-- 👉 Role -->
              <VCol cols="12">
                <AppAutocomplete
                  v-model="role"
                  label="Select Role"
                  placeholder="Select Role"
                  :rules="[requiredValidator]"
                  :items="roles"
                  item-title="title"
                  item-value="value"
                  auto-select-first
                />
              </VCol>

              <!-- 👉 Status -->
              <VCol cols="12">
                <AppSelect
                  v-model="status"
                  label="Select Status"
                  placeholder="Select Status"
                  :rules="[requiredValidator]"
                  :items="statuses"
                />
              </VCol>

              <!-- 👉 Submit and Cancel -->
              <VCol cols="12">
                <VBtn
                  type="submit"
                  class="me-3"
                  color="primary"
                >
                  {{ isEditing ? 'Update' : 'Submit' }}
                </VBtn>
                <VBtn
                  type="reset"
                  variant="tonal"
                  color="secondary"
                  @click="closeNavigationDrawer"
                >
                  Cancel
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </PerfectScrollbar>
  </VNavigationDrawer>
</template>
