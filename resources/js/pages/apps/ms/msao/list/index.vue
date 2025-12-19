<script setup>
import { useDropZone, useFileDialog } from '@vueuse/core'
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { useTheme } from 'vuetify'

const vuetifyTheme = useTheme()

const pdfDrawer = ref(false)

definePage({ meta: { action: 'read', subject: 'MSAO' } })

const pdfUrl = ref('')
const pdfTitle = ref('')

const isEditDrawerOpen = ref(false)
const editingMsao = ref(null)
const editFormData = ref({})
const isUpdating = ref(false)
const editErrors = ref({})
const editDfpFile = ref(null)
const editDfpDropZoneRef = ref()
const { open: openEditDfpDialog, onChange: onEditDfpChange } = useFileDialog({ accept: 'application/pdf,.pdf' })

function onEditDfpDrop(droppedFiles) {
  const file = droppedFiles?.[0]
  if (file) {
    if (file.type !== 'application/pdf') {
      snackbar.value = {
        show: true,
        message: 'Only PDF files are allowed',
        color: 'error',
        timeout: 4000,
      }
      
      return
    }
    editDfpFile.value = [file]
  }
}

onEditDfpChange(selectedFiles => {
  if (!selectedFiles) return
  const file = selectedFiles[0]
  if (file) {
    editDfpFile.value = [file]
  }
})

useDropZone(editDfpDropZoneRef, onEditDfpDrop)

const removeEditDfpFile = () => {
  editDfpFile.value = null
}

// Upload DFP Dialog
const isUploadDfpDialogOpen = ref(false)
const uploadingMsao = ref(null)
const uploadDfpFile = ref(null)
const uploadDfpDropZoneRef = ref()
const isUploading = ref(false)
const { open: openUploadDfpDialog, onChange: onUploadDfpChange } = useFileDialog({ accept: 'application/pdf,.pdf' })

function onUploadDfpDrop(droppedFiles) {
  const file = droppedFiles?.[0]
  if (file) {
    if (file.type !== 'application/pdf') {
      snackbar.value = {
        show: true,
        message: 'Only PDF files are allowed',
        color: 'error',
        timeout: 4000,
      }
      
      return
    }
    uploadDfpFile.value = [file]
  }
}

onUploadDfpChange(selectedFiles => {
  if (!selectedFiles) return
  const file = selectedFiles[0]
  if (file) {
    uploadDfpFile.value = [file]
  }
})

useDropZone(uploadDfpDropZoneRef, onUploadDfpDrop)

const removeUploadDfpFile = () => {
  uploadDfpFile.value = null
}

const openUploadDfpDialogBox = item => {
  uploadingMsao.value = item
  uploadDfpFile.value = null
  isUploadDfpDialogOpen.value = true
}

const closeUploadDfpDialog = () => {
  isUploadDfpDialogOpen.value = false
  uploadingMsao.value = null
  uploadDfpFile.value = null
  isUploading.value = false
}

const submitDfpUpload = async () => {
  if (!uploadDfpFile.value || uploadDfpFile.value.length === 0) {
    snackbar.value = {
      show: true,
      message: 'Please select a PDF file to upload',
      color: 'error',
      timeout: 4000,
    }
    
    return
  }

  isUploading.value = true

  try {
    const submitData = new FormData()

    submitData.append('dfp', uploadDfpFile.value[0])
    submitData.append('_method', 'PUT')

    const response = await $api(`apps/ms/msao/${uploadingMsao.value.id}`, {
      method: 'POST',
      body: submitData,
    })

    snackbar.value = {
      show: true,
      message: 'DFP uploaded successfully',
      color: 'success',
      timeout: 4000,
    }

    closeUploadDfpDialog()
    fetchMsaos()
  } catch (error) {
    console.error('Error uploading DFP:', error)
    snackbar.value = {
      show: true,
      message: error.data?.message || error.message || 'Failed to upload DFP. Please try again.',
      color: 'error',
      timeout: 8000,
    }
  } finally {
    isUploading.value = false
  }
}

// Status Update Dialog
const isStatusDialogOpen = ref(false)
const updatingStatusMsao = ref(null)
const newStatus = ref(null)
const statusCloseDate = ref(null)
const isUpdatingStatus = ref(false)

const openStatusDialog = item => {
  updatingStatusMsao.value = item
  newStatus.value = item.status?.id
  statusCloseDate.value = item.close_date || null
  isStatusDialogOpen.value = true
}

const closeStatusDialog = () => {
  isStatusDialogOpen.value = false
  updatingStatusMsao.value = null
  newStatus.value = null
  statusCloseDate.value = null
  isUpdatingStatus.value = false
}

const submitStatusUpdate = async () => {
  if (!newStatus.value) {
    snackbar.value = {
      show: true,
      message: 'Please select a status',
      color: 'error',
      timeout: 4000,
    }
    
    return
  }

  // Check if trying to close without DFP (status_id 4 is Closed)
  if (newStatus.value === 4 && !updatingStatusMsao.value.dfp_path) {
    snackbar.value = {
      show: true,
      message: 'Cannot close MSAO. DFP file has not been uploaded yet.',
      color: 'error',
      timeout: 6000,
    }
    
    return
  }

  // Check if trying to close without close date (status_id 4 is Closed)
  if (newStatus.value === 4 && !statusCloseDate.value) {
    snackbar.value = {
      show: true,
      message: 'Close date is required when closing MSAO.',
      color: 'error',
      timeout: 6000,
    }
    
    return
  }

  // Check if close date exceeds today
  if (newStatus.value === 4 && statusCloseDate.value) {
    const selectedDate = new Date(statusCloseDate.value)
    const today = new Date()

    today.setHours(23, 59, 59, 999) // Set to end of today
    
    if (selectedDate > today) {
      snackbar.value = {
        show: true,
        message: 'Close date cannot be in the future.',
        color: 'error',
        timeout: 6000,
      }
      
      return
    }
  }

  isUpdatingStatus.value = true

  try {
    const submitData = new FormData()

    submitData.append('status_id', newStatus.value)
    
    // Include close date if status is Closed
    if (newStatus.value === 4 && statusCloseDate.value) {
      submitData.append('close_date', statusCloseDate.value)
    }
    
    submitData.append('_method', 'PUT')

    const response = await $api(`apps/ms/msao/${updatingStatusMsao.value.id}`, {
      method: 'POST',
      body: submitData,
    })

    snackbar.value = {
      show: true,
      message: 'Status updated successfully',
      color: 'success',
      timeout: 4000,
    }

    closeStatusDialog()
    fetchMsaos()
  } catch (error) {
    console.error('Error updating status:', error)
    snackbar.value = {
      show: true,
      message: error.data?.message || error.message || 'Failed to update status. Please try again.',
      color: 'error',
      timeout: 8000,
    }
  } finally {
    isUpdatingStatus.value = false
  }
}

const snackbar = ref({
  show: false,
  message: '',
  color: 'error',
  timeout: 4000,
})

const widgetData = ref([
  {
    title: 'Total MSAO',
    value: '0',
    icon: 'tabler-clipboard-list',
    desc: 'All records',
    change: 0,
    color: 'secondary',
  },
  {
    title: 'Open',
    value: '0',
    icon: 'tabler-circle-dot',
    desc: 'Open status',
    change: 0,
    color: 'info',
  },
  {
    title: 'In Progress',
    value: '0',
    icon: 'tabler-progress',
    desc: 'In progress',
    color: 'warning',
  },
  {
    title: 'Waiting DFP',
    value: '0',
    icon: 'tabler-clock',
    desc: 'Waiting for DFP',
    color: 'secondary',
  },
  {
    title: 'Closed',
    value: '0',
    icon: 'tabler-circle-check',
    desc: 'Completed',
    change: 0,
    color: 'success',
  },
  {
    title: 'Cancelled',
    value: '0',
    icon: 'tabler-circle-x',
    desc: 'Cancelled',
    change: 0,
    color: 'error',
  },
])

const headers = [
  {
    title: 'MSAO #',
    key: 'msao_number',
  },
  {
    title: 'AC TYPE',
    key: 'ac_type',
  },
  {
    title: 'AC REG',
    key: 'ac_reg',
  },
  {
    title: 'SUBJECT',
    key: 'subject',
    sortable: false,
  },
  {
    title: 'CUSTOMER',
    key: 'customer',
  },
  {
    title: 'CATEGORY',
    key: 'category',
  },
  {
    title: 'CREATED BY',
    key: 'creator',
  },
  {
    title: 'CREATE DATE',
    key: 'create_date',
  },
  {
    title: 'CLOSE DATE',
    key: 'close_date',
  },
  {
    title: 'STATUS',
    key: 'status',
  },
  {
    title: 'PDF',
    key: 'pdf',
    sortable: false,
  },
  {
    title: 'DFP',
    key: 'dfp_path',
  },
  {
    title: 'ACTIONS',
    key: 'actions',
    sortable: false,
  },
]

// Column visibility - load from localStorage or use defaults
const defaultColumns = [
  'ac_type',
  'subject',
  'customer',
  'category',
  'creator',
  'create_date',
  'close_date',
  'status',
  'pdf',
  'dfp_path',
]

const loadVisibleColumns = () => {
  const saved = localStorage.getItem('msao_visible_columns')
  if (saved) {
    try {
      return JSON.parse(saved)
    } catch (e) {
      console.error('Error parsing saved columns:', e)
      
      return defaultColumns
    }
  }
  
  return defaultColumns
}

const visibleColumns = ref(loadVisibleColumns())

// Watch and save column visibility changes
watch(visibleColumns, newColumns => {
  localStorage.setItem('msao_visible_columns', JSON.stringify(newColumns))
}, { deep: true })

// Available columns for selection
const availableColumns = [
  { title: 'AC TYPE', value: 'ac_type' },
  { title: 'SUBJECT', value: 'subject' },
  { title: 'CUSTOMER', value: 'customer' },
  { title: 'CATEGORY', value: 'category' },
  { title: 'CREATED BY', value: 'creator' },
  { title: 'CREATE DATE', value: 'create_date' },
  { title: 'CLOSE DATE', value: 'close_date' },
  { title: 'STATUS', value: 'status' },
  { title: 'PDF', value: 'pdf' },
  { title: 'DFP', value: 'dfp_path' },
]

// Computed headers based on visible columns
const visibleHeaders = computed(() => {
  return headers.filter(header => visibleColumns.value.includes(header.key) || header.key === 'actions' || header.key === 'msao_number' || header.key === 'ac_reg')
})

// Check if all columns are selected
const allColumnsSelected = computed(() => {
  return visibleColumns.value.length === availableColumns.length
})

// Toggle all columns
const toggleAllColumns = () => {
  if (allColumnsSelected.value) {
    visibleColumns.value = []
  } else {
    visibleColumns.value = availableColumns.map(col => col.value)
  }
}

const selectedStatus = ref()
const selectedCategory = ref()
const selectedAcType = ref()
const selectedAcReg = ref()
const selectedCustomer = ref()
const selectedSubject = ref()
const dateRange = ref()
const searchQuery = ref('')
const hideClosed = ref(false)
const selectedRows = ref([])

// Fetch filter data from API
const { data: statusesData } = await useApi('/apps/ms/statuses')
const { data: categoriesData } = await useApi('/apps/ms/categories')
const { data: aircraftsData } = await useApi('/apps/ms/aircrafts')
const { data: customersData } = await useApi('/apps/ms/customers')

const status = computed(() => {
  if (!statusesData.value?.data) return []

  return statusesData.value.data.map(s => ({
    title: s.description,
    value: s.description,
  }))
})

const categories = computed(() => {
  if (!categoriesData.value?.data) return []

  return categoriesData.value.data.map(c => ({
    title: `${c.code} - ${c.name}`,
    value: c.code,
  }))
})

const acTypes = computed(() => {
  if (!aircraftsData.value?.data) return []


  // Extract type from title format "PK-XXX - TYPE"
  const types = aircraftsData.value.data
    .map(a => {
      const parts = a.title.split(' - ')
      
      return parts.length > 1 ? parts[1] : null
    })
    .filter(Boolean)

  const uniqueTypes = [...new Set(types)].sort()

  return uniqueTypes.map(type => ({
    title: type,
    value: type,
  }))
})

const customers = computed(() => {
  if (!customersData.value?.data) return []

  return customersData.value.data.map(c => ({
    title: c.name,
    value: c.name,
  }))
})

const stockStatus = ref([
  {
    title: 'In Stock',
    value: true,
  },
  {
    title: 'Out of Stock',
    value: false,
  },
])

// Dropdown data for edit drawer
const aircraftsEdit = ref([])
const usersEdit = ref([])

const categoriesEdit = ref([
  { title: 'HIL - Hold Item List', value: 1 },
  { title: 'REP - Repetitive', value: 2 },
  { title: 'CNR - Customer Notification Report', value: 3 },
  { title: 'ENG - Engineering Request', value: 4 },
  { title: 'PIR - Pilot Report', value: 5 },
  { title: 'MAR - Maintenance Report', value: 6 },
])

const statusesEdit = ref([
  { title: 'Open', value: 1 },
  { title: 'Progress', value: 2 },
  { title: 'Waiting DFP', value: 3 },
  { title: 'Closed', value: 4 },
  { title: 'Cancel', value: 5 },
])

const fetchAircraftsEdit = async () => {
  try {
    const response = await $api('apps/ms/aircrafts')

    aircraftsEdit.value = response.data
  } catch (error) {
    console.error('Error fetching aircrafts:', error)
  }
}

const fetchUsersEdit = async () => {
  try {
    const response = await $api('apps/users?itemsPerPage=1000')

    usersEdit.value = response.users.map(user => ({
      title: `${user.full_name} / ${user.username}`,
      value: user.username,
    }))
  } catch (error) {
    console.error('Error fetching users:', error)
  }
}

// Data table options
const itemsPerPage = ref(10)
const page = ref(1)
const sortBy = ref([])
const orderBy = ref()

const updateOptions = options => {
  if (options.sortBy && options.sortBy.length > 0) {
    sortBy.value = [{ key: options.sortBy[0]?.key, order: options.sortBy[0]?.order }]
    orderBy.value = options.sortBy[0]?.order
  }
}

const resolveCategory = category => {
  if (category === 'HIL')
    return {
      color: 'error',
      icon: 'tabler-alert-circle',
    }
  if (category === 'REP')
    return {
      color: 'warning',
      icon: 'tabler-repeat',
    }
  if (category === 'CNR')
    return {
      color: 'info',
      icon: 'tabler-bell',
    }
  if (category === 'ENG')
    return {
      color: 'default',
      icon: 'tabler-tool',
    }
  if (category === 'PIR')
    return {
      color: 'secondary',
      icon: 'tabler-plane',
    }
  if (category === 'MAR')
    return {
      color: 'success',
      icon: 'tabler-report',
    }
}

const resolveStatus = statusMsg => {
  const status = statusMsg?.toLowerCase() || ''
  
  if (status === 'open')
    return {
      text: 'Open',
      color: 'info',
    }
  if (status === 'progress')
    return {
      text: 'Progress',
      color: 'warning',
    }
  if (status === 'closed')
    return {
      text: 'Closed',
      color: 'success',
    }
  if (status === 'cancel')
    return {
      text: 'Cancel',
      color: 'error',
    }
  
  return {
    text: statusMsg || 'Unknown',
    color: 'secondary',
  }
}

const resolveCustomerLogo = customerName => {
  const name = customerName?.toLowerCase() || ''
  
  if (name.includes('garuda'))
    return '/images/logos/garuda.png'
  if (name.includes('citilink'))
    return '/images/logos/citilink.png'
  
  return null
}

const getStatusColor = statusTitle => {
  const status = statusTitle?.toLowerCase() || ''
  
  if (status === 'open') return 'info'
  if (status === 'progress') return 'warning'
  if (status === 'closed') return 'success'
  if (status === 'cancel') return 'error'
  
  return 'secondary'
}

const formatDate = dateString => {
  if (!dateString) return ''
  const date = new Date(dateString)
  const day = date.getDate()
  const month = date.toLocaleString('en-US', { month: 'short' })
  const year = date.getFullYear()
  
  return `${day} ${month} ${year}`
}

const viewPdf = (pdfPath, title = 'PDF Document') => {
  pdfUrl.value = pdfPath
  pdfTitle.value = title
  pdfDrawer.value = true
}

const closePdfDrawer = () => {
  pdfDrawer.value = false
  pdfUrl.value = ''
  pdfTitle.value = ''
}

const openEditDrawer = async item => {
  editingMsao.value = item
  editErrors.value = {}
  
  // Fetch dropdown data first
  await Promise.all([
    fetchAircraftsEdit(),
    fetchUsersEdit(),
  ])
  
  // Then set form data after options are loaded
  editFormData.value = {
    msao_number: item.msao_number,
    aircraft_id: item.aircraft?.id,
    category_id: item.category?.id,
    status_id: item.status?.id,
    create_date: item.create_date,
    close_date: item.close_date,
    created_by: item.creator?.username,
    description: item.description || '',
    remarks: item.remarks || '',
  }
  
  isEditDrawerOpen.value = true
}

const closeEditDrawer = () => {
  isEditDrawerOpen.value = false
  editingMsao.value = null
  editFormData.value = {}
  editErrors.value = {}
  editDfpFile.value = null
}

const updateMsao = async () => {
  editErrors.value = {}
  isUpdating.value = true

  try {
    // Validate required fields
    const requiredFields = {
      msao_number: 'MSAO Number',
      aircraft_id: 'Aircraft',
      category_id: 'Category',
      status_id: 'Status',
      create_date: 'Create Date',
      created_by: 'Created By',
      description: 'Description',
    }

    let hasErrors = false
    for (const [field, label] of Object.entries(requiredFields)) {
      if (!editFormData.value[field] || editFormData.value[field] === '') {
        editErrors.value[field] = [`${label} is required.`]
        hasErrors = true
      }
    }

    // Validate MSAO number format
    if (editFormData.value.msao_number) {
      const msaoRegex = /^8\d{8}$/
      if (!msaoRegex.test(editFormData.value.msao_number)) {
        editErrors.value.msao_number = ['MSAO number must be 9 digits starting with 8 (format: 8XXXXXXXX).']
        hasErrors = true
      }
    }

    // Validate close date not in future
    if (editFormData.value.close_date) {
      const selectedDate = new Date(editFormData.value.close_date)
      const today = new Date()

      today.setHours(23, 59, 59, 999)
      
      if (selectedDate > today) {
        editErrors.value.close_date = ['Close date cannot be in the future.']
        hasErrors = true
      }
    }

    if (hasErrors) {
      isUpdating.value = false
      
      return
    }

    // Prepare form data for submission
    const submitData = new FormData()

    submitData.append('msao_number', editFormData.value.msao_number)
    submitData.append('aircraft_id', editFormData.value.aircraft_id)
    submitData.append('category_id', editFormData.value.category_id)
    submitData.append('status_id', editFormData.value.status_id)
    submitData.append('create_date', editFormData.value.create_date)
    submitData.append('created_by', editFormData.value.created_by)
    submitData.append('description', editFormData.value.description)
    
    if (editFormData.value.close_date) {
      submitData.append('close_date', editFormData.value.close_date)
    }
    
    if (editFormData.value.remarks) {
      submitData.append('remarks', editFormData.value.remarks)
    }
    
    if (editDfpFile.value && editDfpFile.value[0]) {
      submitData.append('dfp', editDfpFile.value[0])
    }
    
    submitData.append('_method', 'PUT')

    const response = await $api(`apps/ms/msao/${editingMsao.value.id}`, {
      method: 'POST',
      body: submitData,
    })

    snackbar.value = {
      show: true,
      message: 'MSAO updated successfully!',
      color: 'success',
      timeout: 4000,
    }

    closeEditDrawer()
    await fetchMsaosWithLoading()
    isUpdating.value = false
  } catch (error) {
    console.error('Error updating MSAO:', error)
    
    let errorMessage = 'Failed to update MSAO. '
    
    if (error.data?.errors) {
      errorMessage += Object.entries(error.data.errors)
        .map(([field, messages]) => {
          const fieldName = field.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
          
          return `${fieldName}: ${messages.join(', ')}`
        })
        .join('; ')
    } else if (error.data?.message) {
      errorMessage += error.data.message
    } else {
      errorMessage += error.message || 'Unknown error occurred'
    }
    
    snackbar.value = {
      show: true,
      message: errorMessage,
      color: 'error',
      timeout: 8000,
    }
    
    isUpdating.value = false
  }
}

// Normalize filter params so backend receives expected values
const statusParam = computed(() => {
  return selectedStatus.value || null
})

const categoryParam = computed(() => {
  if (!selectedCategory.value || selectedCategory.value.length === 0) return null
  
  return selectedCategory.value.join(',')
})

const acTypeParam = computed(() => {
  if (!selectedAcType.value || selectedAcType.value.length === 0) return null
  
  return selectedAcType.value.join(',')
})

const acRegParam = computed(() => {
  return selectedAcReg.value || null
})

const customerParam = computed(() => {
  return selectedCustomer.value || null
})

const subjectParam = computed(() => {
  return selectedSubject.value || null
})

const dateFromParam = computed(() => {
  if (!dateRange.value) return null
  const dates = dateRange.value.split(' to ')

  return dates[0] || null
})

const dateToParam = computed(() => {
  if (!dateRange.value) return null
  const dates = dateRange.value.split(' to ')

  return dates[1] || null
})

// Build a reactive query object using plain computed properties that are unwrapped
const queryParams = computed(() => ({
  q: searchQuery.value,
  category: categoryParam.value,
  status: statusParam.value,
  acType: acTypeParam.value,
  acReg: acRegParam.value,
  customer: customerParam.value,
  subject: subjectParam.value,
  dateFrom: dateFromParam.value,
  dateTo: dateToParam.value,
  hideClosed: hideClosed.value,
  page: page.value,
  itemsPerPage: itemsPerPage.value,
  sortBy: sortBy.value[0]?.key,
  orderBy: sortBy.value[0]?.order,
}))

const {
  data: msaosData,
  execute: fetchMsaos,
} = await useApi(createUrl('/apps/ms/msao', {
  query: queryParams,
}))

// Loading state and debounced search handling
const isLoading = ref(false)
let _searchTimer = null

const fetchMsaosWithLoading = async () => {
  isLoading.value = true
  try {
    await fetchMsaos()
  }
  finally {
    isLoading.value = false
  }
}

// Debounce search input to avoid spamming requests while typing
watch(searchQuery, () => {
  if (_searchTimer) clearTimeout(_searchTimer)
  _searchTimer = setTimeout(() => {
    fetchMsaosWithLoading()
  }, 350)
})

// Ensure UI triggers a refetch when filter/pagination/sort values change.
watch([
  statusParam,
  categoryParam,
  acTypeParam,
  acRegParam,
  customerParam,
  subjectParam,
  dateFromParam,
  dateToParam,
  hideClosed,
  page,
  itemsPerPage,
  sortBy,
  orderBy,
], () => {
  fetchMsaosWithLoading()
})

const msaos = computed(() => msaosData.value?.msaos || [])
const totalMsao = computed(() => msaosData.value?.total || 0)

// Update widget data when msaosData changes
watch(msaosData, newData => {
  if (newData?.stats) {
    widgetData.value[0].value = String(newData.stats.totalMsaos)
    widgetData.value[1].value = String(newData.stats.openCount)
    widgetData.value[2].value = String(newData.stats.progressCount)
    widgetData.value[3].value = String(newData.stats.waitingDfpCount)
    widgetData.value[4].value = String(newData.stats.closedCount)
    widgetData.value[5].value = String(newData.stats.cancelCount)
  }
}, { immediate: true })

const isDeleteDialogOpen = ref(false)
const msaoToDelete = ref(null)

const confirmDelete = msao => {
  msaoToDelete.value = msao
  isDeleteDialogOpen.value = true
}

const deleteMsao = async () => {
  if (!msaoToDelete.value) return

  try {
    await $api(`apps/ms/msao/${ msaoToDelete.value.id }`, { method: 'DELETE' })

    snackbar.value = {
      show: true,
      message: 'MSAO deleted successfully',
      color: 'success',
      timeout: 4000,
    }

    // Delete from selectedRows
    const index = selectedRows.value.findIndex(row => row === msaoToDelete.value.id)
    if (index !== -1)
      selectedRows.value.splice(index, 1)

    // Refetch msaos
    fetchMsaosWithLoading()
  } catch (error) {
    console.error('Error deleting MSAO:', error)
    snackbar.value = {
      show: true,
      message: error.data?.message || 'Failed to delete MSAO',
      color: 'error',
      timeout: 6000,
    }
  } finally {
    isDeleteDialogOpen.value = false
    msaoToDelete.value = null
  }
}

const exportToPDF = async () => {
  try {
    // Build query string from params - only non-empty values
    const params = new URLSearchParams()
    
    Object.keys(queryParams.value).forEach(key => {
      const value = queryParams.value[key]
      if (value !== null && value !== undefined && value !== '' && value !== false) {
        params.append(key, value)
      }
    })

    // Add current primary color to the export
    const primaryColor = vuetifyTheme.current.value.colors.primary

    params.append('primaryColor', primaryColor)

    // Fetch PDF as blob
    const response = await fetch(`/api/apps/ms/msao/export-pdf?${params.toString()}`, {
      method: 'GET',
      headers: {
        'Accept': 'application/pdf',
      },
    })

    if (!response.ok) {
      throw new Error('Export failed')
    }

    const blob = await response.blob()
    const url = window.URL.createObjectURL(blob)
    const link = document.createElement('a')

    link.href = url
    link.setAttribute('download', `MSAO_Report_${new Date().toISOString().split('T')[0]}.pdf`)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  } catch (error) {
    console.error('Error exporting PDF:', error)
    alert('Failed to export PDF. Please try again.')
  }
}
</script>

<template>
  <div>
    <!-- 👉 widgets -->
    <VCard class="mb-6">
      <VCardText class="px-2 py-4">
        <VRow no-gutters>
          <template
            v-for="i in 6"
            :key="i"
          >
            <VCol
              class="px-2"
              style="flex: 0 0 16.6667%; max-inline-size: 16.6667%;"
            >
              <template v-if="widgetData[i - 1]">
                <VCard
                  :color="widgetData[i - 1].color"
                  variant="tonal"
                  class="pa-3"
                >
                  <div class="d-flex justify-space-between align-center">
                    <div class="d-flex flex-column gap-y-1">
                      <div class="text-body-1 text-capitalize font-weight-medium">
                        {{ widgetData[i - 1].title }}
                      </div>

                      <h4 class="text-h4 font-weight-bold">
                        {{ widgetData[i - 1].value }}
                      </h4>

                      <div class="d-flex align-center gap-x-2">
                        <div class="text-no-wrap text-body-2">
                          {{ widgetData[i - 1].desc }}
                        </div>

                        <VChip
                          v-if="widgetData[i - 1].change"
                          label
                          :color="widgetData[i - 1].change > 0 ? 'success' : 'error'"
                          size="small"
                        >
                          {{ prefixWithPlus(widgetData[i - 1].change) }}%
                        </VChip>
                      </div>
                    </div>

                    <VAvatar
                      :color="widgetData[i - 1].color"
                      variant="flat"
                      rounded
                      size="56"
                    >
                      <VIcon
                        :icon="widgetData[i - 1].icon"
                        size="32"
                        color="white"
                      />
                    </VAvatar>
                  </div>
                </VCard>
              </template>

              <template v-else>
                <VCard
                  variant="outlined"
                  class="pa-3 d-flex align-center justify-center"
                  style="min-height:96px;"
                >
                  <div class="text-center text-sm text-medium-emphasis">
                    No data
                  </div>
                </VCard>
              </template>
            </VCol>
          </template>
        </VRow>
      </VCardText>
    </VCard>

    <!-- 👉 products -->
    <VCard
      title="Filters"
      class="mb-6"
    >
      <VCardText>
        <VRow>
          <!-- 👉 Select Status -->
          <VCol>
            <AppSelect
              v-model="selectedStatus"
              placeholder="Status"
              :items="status"
              clearable
              clear-icon="tabler-x"
            />
          </VCol>

          <!-- 👉 Select Category -->
          <VCol>
            <AppSelect
              v-model="selectedCategory"
              placeholder="Category"
              :items="categories"
              clearable
              clear-icon="tabler-x"
              multiple
              chips
              closable-chips
            />
          </VCol>

          <!-- 👉 Select AC Type -->
          <VCol>
            <AppSelect
              v-model="selectedAcType"
              placeholder="Aircraft Type"
              :items="acTypes"
              clearable
              clear-icon="tabler-x"
              multiple
              chips
              closable-chips
            />
          </VCol>

          <!-- 👉 AC Registration -->
          <VCol>
            <AppTextField
              v-model="selectedAcReg"
              placeholder="AC Registration (e.g., PK-GRA)"
              clearable
              clear-icon="tabler-x"
            />
          </VCol>

          <!-- 👉 Select Customer -->
          <VCol>
            <AppSelect
              v-model="selectedCustomer"
              placeholder="Customer"
              :items="customers"
              clearable
              clear-icon="tabler-x"
            />
          </VCol>

          <!-- 👉 Subject -->
          <VCol>
            <AppTextField
              v-model="selectedSubject"
              placeholder="Subject / Description"
              clearable
              clear-icon="tabler-x"
            />
          </VCol>

          <!-- 👉 Date Range -->
          <VCol>
            <AppDateTimePicker
              v-model="dateRange"
              placeholder="Select Create Date Range"
              clearable
              clear-icon="tabler-x"
              :config="{ mode: 'range', dateFormat: 'Y-m-d' }"
            />
          </VCol>
        </VRow>
      </VCardText>

      <VDivider />

      <div class="d-flex flex-wrap gap-4 ma-6">
        <div class="d-flex align-center gap-4">
          <!-- 👉 Search  -->
          <AppTextField
            v-model="searchQuery"
            placeholder="Search MSAO Number"
            style="inline-size: 200px;"
          />
          
          <!-- 👉 Hide Closed Switch -->
          <div class="d-flex align-center gap-2">
            <VSwitch
              v-model="hideClosed"
              density="compact"
              hide-details
              color="primary"
            />
            <span class="text-sm">Hide Closed & Cancel</span>
          </div>
        </div>

        <VSpacer />
        <div class="d-flex gap-4 flex-wrap align-center">
          <AppSelect
            v-model="itemsPerPage"
            :items="[5, 10, 20, 25, 50]"
          />
          
          <!-- 👉 Column Selector -->
          <VBtn
            variant="tonal"
            color="default"
            prepend-icon="tabler-columns"
          >
            Columns
            <VMenu activator="parent">
              <VList>
                <!-- Select All Option -->
                <VListItem @click="toggleAllColumns">
                  <template #prepend>
                    <VCheckbox
                      :model-value="allColumnsSelected"
                      hide-details
                      density="compact"
                      @click.stop="toggleAllColumns"
                    />
                  </template>
                  <VListItemTitle class="font-weight-medium">
                    {{ allColumnsSelected ? 'Deselect All' : 'Select All' }}
                  </VListItemTitle>
                </VListItem>
                
                <VDivider class="my-2" />
                
                <!-- Individual Column Options -->
                <VListItem
                  v-for="column in availableColumns"
                  :key="column.value"
                  @click.stop
                >
                  <template #prepend>
                    <VCheckbox
                      v-model="visibleColumns"
                      :value="column.value"
                      hide-details
                      density="compact"
                      @click.stop
                    />
                  </template>
                  <VListItemTitle>{{ column.title }}</VListItemTitle>
                </VListItem>
              </VList>
            </VMenu>
          </VBtn>
          
          <!-- 👉 Export button -->
          <VBtn
            variant="tonal"
            color="secondary"
            prepend-icon="tabler-upload"
            @click="exportToPDF"
          >
            Export
          </VBtn>

          <VBtn
            color="primary"
            prepend-icon="tabler-plus"
            @click="$router.push('/apps/ms/msao/add')"
          >
            Add MSAO
          </VBtn>
        </div>
      </div>

      <VDivider class="mt-4" />
      <!-- loading indicator -->
      <VProgressLinear
        v-if="isLoading"
        indeterminate
        color="primary"
        height="3"
        class="mb-4"
      />

      <!-- 👉 Datatable  -->
      <VDataTableServer
        v-model:items-per-page="itemsPerPage"
        v-model:model-value="selectedRows"
        v-model:page="page"
        v-model:sort-by="sortBy"
        :headers="visibleHeaders"
        show-select
        :items="msaos"
        :items-length="totalMsao"
        class="text-no-wrap"
        @update:options="updateOptions"
      >
        <!-- msao number  -->
        <template #item.msao_number="{ item }">
          <div class="d-flex align-center gap-x-4">
            <div class="d-flex flex-column">
              <span class="text-body-1 font-weight-medium text-high-emphasis">{{ item.msao_number }}</span>
            </div>
          </div>
        </template>

        <!-- ac type -->
        <template #item.ac_type="{ item }">
          <span class="text-body-1 text-high-emphasis">{{ item.aircraft?.type }}</span>
        </template>

        <!-- ac reg -->
        <template #item.ac_reg="{ item }">
          <span class="text-body-1 text-high-emphasis">{{ item.aircraft?.registration }}</span>
        </template>

        <!-- subject -->
        <template #item.subject="{ item }">
          <span class="text-body-2 text-high-emphasis">{{ item.description }}</span>
        </template>

        <!-- customer -->
        <template #item.customer="{ item }">
          <div
            class="d-flex align-center"
            style="gap: 8px;"
          >
            <div 
              v-if="resolveCustomerLogo(item.aircraft?.customer?.name)"
              style="width: 30px; height: 24px; display: flex; align-items: center;"
            >
              <img 
                :src="resolveCustomerLogo(item.aircraft?.customer?.name)" 
                alt="Logo"
                style="max-width: 100%; max-height: 100%; object-fit: contain;"
              >
            </div>
            <VAvatar
              v-else
              size="32"
              variant="tonal"
              color="primary"
            >
              <span class="text-sm">{{ item.aircraft?.customer?.name?.charAt(0) || '-' }}</span>
            </VAvatar>
            <span class="text-body-1 text-high-emphasis">{{ item.aircraft?.customer?.name || '-' }}</span>
          </div>
        </template>

        <!-- category -->
        <template #item.category="{ item }">
          <VAvatar
            size="30"
            variant="tonal"
            :color="resolveCategory(item.category?.code)?.color"
            class="me-4"
          >
            <VIcon
              :icon="resolveCategory(item.category?.code)?.icon"
              size="18"
            />
          </VAvatar>
          <span class="text-body-1 text-high-emphasis">{{ item.category?.code }}</span>
        </template>

        <!-- creator -->
        <template #item.creator="{ item }">
          <span
            v-if="item.creator"
            class="text-body-2"
          >
            {{ item.creator.full_name }} / {{ item.creator.username }}
          </span>
          <span
            v-else
            class="text-disabled"
          >-</span>
        </template>

        <!-- create date -->
        <template #item.create_date="{ item }">
          <span class="text-body-1 text-high-emphasis">{{ formatDate(item.create_date) }}</span>
        </template>

        <!-- close date -->
        <template #item.close_date="{ item }">
          <span
            v-if="item.close_date"
            class="text-body-1 text-high-emphasis"
          >{{ formatDate(item.close_date) }}</span>
          <span
            v-else
            class="text-disabled"
          >-</span>
        </template>

        <!-- status -->
        <template #item.status="{ item }">
          <VChip
            v-bind="resolveStatus(item.status?.description)"
            density="default"
            label
            size="small"
            style="cursor: pointer;"
            @click="openStatusDialog(item)"
          />
        </template>

        <!-- PDF -->
        <template #item.pdf="{ item }">
          <VAvatar
            size="30"
            variant="tonal"
            :color="item.pdf_path ? 'error' : 'default'"
            :style="item.pdf_path ? 'cursor: pointer;' : ''"
            @click="item.pdf_path ? viewPdf(item.pdf_path) : null"
          >
            <VIcon
              :icon="item.pdf_path ? 'tabler-file-type-pdf' : 'tabler-file-off'"
              size="18"
            />
          </VAvatar>
        </template>

        <!-- DFP -->
        <template #item.dfp_path="{ item }">
          <VAvatar
            size="30"
            variant="tonal"
            :color="item.dfp_path ? 'success' : 'default'"
            style="cursor: pointer;"
            @click="item.dfp_path ? viewPdf(item.dfp_path) : openUploadDfpDialogBox(item)"
          >
            <VIcon
              :icon="item.dfp_path ? 'tabler-file-type-pdf' : 'tabler-file-off'"
              size="18"
            />
          </VAvatar>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <IconBtn @click="openEditDrawer(item)">
            <VIcon icon="tabler-edit" />
          </IconBtn>

          <IconBtn @click="confirmDelete(item)">
            <VIcon
              icon="tabler-trash"
              color="error"
            />
          </IconBtn>
        </template>

        <!-- pagination -->
        <template #bottom>
          <TablePagination
            v-model:page="page"
            :items-per-page="itemsPerPage"
            :total-items="totalMsao"
          />
        </template>
      </VDataTableServer>
    </VCard>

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

    <!-- Edit MSAO Drawer -->
    <VNavigationDrawer
      v-model="isEditDrawerOpen"
      temporary
      location="end"
      width="600"
      class="scrollable-content"
    >
      <AppDrawerHeaderSection
        title="Edit MSAO"
        @cancel="closeEditDrawer"
      />

      <VDivider />

      <PerfectScrollbar
        :options="{ wheelPropagation: false }"
        class="h-100"
      >
        <VCard flat>
          <VCardText>
            <VForm @submit.prevent="updateMsao">
              <VRow>
                <!-- MSAO Number -->
                <VCol cols="12">
                  <AppTextField
                    v-model="editFormData.msao_number"
                    label="MSAO Number"
                    placeholder="8XXXXXXXX"
                    :error-messages="editErrors.msao_number"
                    readonly
                  />
                </VCol>

                <!-- Aircraft -->
                <VCol cols="12">
                  <AppAutocomplete
                    v-model="editFormData.aircraft_id"
                    :items="aircraftsEdit"
                    label="Aircraft"
                    placeholder="Select Aircraft"
                    :error-messages="editErrors.aircraft_id"
                  />
                </VCol>

                <!-- Category -->
                <VCol cols="12">
                  <AppSelect
                    v-model="editFormData.category_id"
                    :items="categoriesEdit"
                    label="Category"
                    placeholder="Select Category"
                    :error-messages="editErrors.category_id"
                  />
                </VCol>

                <!-- Status -->
                <VCol cols="12">
                  <AppSelect
                    v-model="editFormData.status_id"
                    :items="statusesEdit"
                    label="Status"
                    placeholder="Select Status"
                    :error-messages="editErrors.status_id"
                  />
                </VCol>

                <!-- Create Date -->
                <VCol cols="12">
                  <AppDateTimePicker
                    v-model="editFormData.create_date"
                    label="Create Date"
                    placeholder="Select Date"
                    :error-messages="editErrors.create_date"
                  />
                </VCol>

                <!-- Close Date -->
                <VCol cols="12">
                  <AppDateTimePicker
                    v-model="editFormData.close_date"
                    label="Close Date"
                    placeholder="Select Date"
                    :error-messages="editErrors.close_date"
                    :config="{ maxDate: 'today' }"
                  />
                </VCol>

                <!-- Created By -->
                <VCol cols="12">
                  <AppAutocomplete
                    v-model="editFormData.created_by"
                    :items="usersEdit"
                    label="Created By"
                    placeholder="Select User"
                    :error-messages="editErrors.created_by"
                  />
                </VCol>

                <!-- Subject -->
                <VCol cols="12">
                  <AppTextarea
                    v-model="editFormData.description"
                    label="Subject"
                    placeholder="Enter subject"
                    rows="3"
                    :error-messages="editErrors.description"
                  />
                </VCol>

                <!-- Description -->
                <VCol cols="12">
                  <AppTextarea
                    v-model="editFormData.remarks"
                    label="Description"
                    placeholder="Enter description"
                    rows="4"
                    :error-messages="editErrors.remarks"
                  />
                </VCol>

                <!-- DFP Upload -->
                <VCol cols="12">
                  <div class="mb-2">
                    <label class="text-sm font-weight-medium">Upload DFP (Optional)</label>
                  </div>
                  
                  <div
                    ref="editDfpDropZoneRef"
                    class="cursor-pointer"
                    @click="() => openEditDfpDialog()"
                  >
                    <div
                      v-if="!editDfpFile"
                      class="d-flex flex-column justify-center align-center gap-y-2 pa-6 drop-zone rounded"
                    >
                      <VAvatar
                        variant="tonal"
                        color="success"
                        size="40"
                        rounded
                      >
                        <VIcon
                          icon="tabler-file-type-pdf"
                          size="22"
                        />
                      </VAvatar>
                      <div class="text-body-2 text-center">
                        Drag and drop DFP file here
                      </div>
                      <span class="text-disabled text-sm">or</span>
                      <VBtn
                        variant="tonal"
                        size="small"
                        color="success"
                      >
                        Browse PDF
                      </VBtn>
                    </div>

                    <div
                      v-else
                      class="d-flex justify-space-between align-center pa-4 drop-zone rounded"
                      @click.stop
                    >
                      <div class="d-flex align-center gap-3">
                        <VAvatar
                          variant="tonal"
                          color="success"
                          size="36"
                          rounded
                        >
                          <VIcon
                            icon="tabler-file-type-pdf"
                            size="20"
                          />
                        </VAvatar>
                        <div>
                          <div class="text-body-2 font-weight-medium">
                            {{ editDfpFile[0].name }}
                          </div>
                          <div class="text-caption text-disabled">
                            {{ (editDfpFile[0].size / 1024).toFixed(2) }} KB
                          </div>
                        </div>
                      </div>
                      <VBtn
                        icon
                        variant="text"
                        size="small"
                        color="error"
                        @click.stop="removeEditDfpFile"
                      >
                        <VIcon icon="tabler-x" />
                      </VBtn>
                    </div>
                  </div>
                  
                  <div
                    v-if="editingMsao?.dfp_path"
                    class="text-caption mt-2"
                  >
                    Current DFP: 
                    <VBtn
                      size="x-small"
                      variant="text"
                      color="primary"
                      @click="viewPdf(editingMsao.dfp_path, 'Current DFP')"
                    >
                      View
                    </VBtn>
                  </div>
                  
                  <div
                    v-if="editErrors.dfp"
                    class="text-error text-caption mt-1"
                  >
                    {{ editErrors.dfp[0] }}
                  </div>
                </VCol>

                <!-- Actions -->
                <VCol cols="12">
                  <VBtn
                    type="submit"
                    color="primary"
                    class="me-3"
                    :loading="isUpdating"
                  >
                    Update
                  </VBtn>
                  <VBtn
                    color="secondary"
                    variant="tonal"
                    @click="closeEditDrawer"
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

    <!-- Status Update Dialog -->
    <VDialog
      v-model="isStatusDialogOpen"
      max-width="550px"
    >
      <VCard>
        <VCardTitle class="text-h5 pa-4">
          Update Status
        </VCardTitle>
        <VCardText class="pa-6">
          <div class="mb-4">
            <div class="text-body-2 text-medium-emphasis mb-2">
              MSAO Number
            </div>
            <div class="text-h6">
              {{ updatingStatusMsao?.msao_number }}
            </div>
          </div>

          <div class="mb-2">
            <div class="text-body-2 text-medium-emphasis mb-3">
              Select New Status
            </div>
            <div class="d-flex flex-wrap gap-3">
              <VChip
                v-for="statusItem in statusesEdit"
                :key="statusItem.value"
                :color="newStatus === statusItem.value ? getStatusColor(statusItem.title) : 'default'"
                :variant="newStatus === statusItem.value ? 'flat' : 'tonal'"
                size="large"
                label
                class="px-6 py-4"
                style="cursor: pointer; min-width: 120px;"
                @click="newStatus = statusItem.value"
              >
                <VIcon
                  v-if="newStatus === statusItem.value"
                  icon="tabler-check"
                  start
                />
                {{ statusItem.title }}
              </VChip>
            </div>
          </div>

          <!-- Close Date Field (shown when status is Closed and DFP is available) -->
          <div
            v-if="newStatus === 4 && updatingStatusMsao?.dfp_path"
            class="mt-4"
          >
            <AppDateTimePicker
              v-model="statusCloseDate"
              label="Close Date *"
              placeholder="Select Close Date"
              :config="{ maxDate: 'today' }"
            />
          </div>

          <VAlert
            v-if="newStatus === 4 && !updatingStatusMsao?.dfp_path"
            type="error"
            variant="tonal"
            class="mt-4"
          >
            Cannot close MSAO. DFP file has not been uploaded yet.
          </VAlert>
        </VCardText>
        <VDivider />
        <VCardActions class="pa-4">
          <VSpacer />
          <VBtn
            color="secondary"
            variant="tonal"
            @click="closeStatusDialog"
          >
            Cancel
          </VBtn>
          <VBtn
            color="primary"
            :loading="isUpdatingStatus"
            :disabled="!newStatus || (newStatus === 4 && !updatingStatusMsao?.dfp_path) || (newStatus === 4 && !statusCloseDate)"
            @click="submitStatusUpdate"
          >
            Update Status
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Upload DFP Dialog -->
    <VDialog
      v-model="isUploadDfpDialogOpen"
      max-width="600px"
    >
      <VCard>
        <VCardTitle class="text-h5 pa-4">
          Upload DFP for MSAO {{ uploadingMsao?.msao_number }}
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <div
            ref="uploadDfpDropZoneRef"
            class="cursor-pointer"
            @click="() => openUploadDfpDialog()"
          >
            <div
              v-if="!uploadDfpFile"
              class="d-flex flex-column justify-center align-center gap-y-2 pa-8 drop-zone rounded"
            >
              <VAvatar
                variant="tonal"
                color="error"
                size="48"
                rounded
              >
                <VIcon
                  icon="tabler-file-type-pdf"
                  size="28"
                />
              </VAvatar>
              <h5 class="text-h5">
                Drag and drop DFP file here
              </h5>
              <span class="text-disabled">or</span>

              <VBtn
                variant="tonal"
                size="small"
                color="error"
              >
                Browse PDF
              </VBtn>
            </div>

            <div
              v-else
              class="d-flex justify-space-between align-center pa-6 drop-zone rounded"
              @click.stop
            >
              <div class="d-flex align-center gap-3">
                <VAvatar
                  variant="tonal"
                  color="error"
                  rounded
                >
                  <VIcon icon="tabler-file-type-pdf" />
                </VAvatar>

                <div class="d-flex flex-column">
                  <span class="font-weight-medium">{{ uploadDfpFile[0]?.name }}</span>
                  <span class="text-body-2 text-disabled">{{ (uploadDfpFile[0]?.size / 1024).toFixed(2) }} KB</span>
                </div>
              </div>

              <VBtn
                icon="tabler-x"
                variant="text"
                color="error"
                size="small"
                @click="removeUploadDfpFile"
              />
            </div>
          </div>
        </VCardText>
        <VDivider />
        <VCardActions class="pa-4">
          <VSpacer />
          <VBtn
            color="secondary"
            variant="tonal"
            @click="closeUploadDfpDialog"
          >
            Cancel
          </VBtn>
          <VBtn
            color="primary"
            :loading="isUploading"
            @click="submitDfpUpload"
          >
            Upload
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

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
            Are you sure you want to delete MSAO <strong>{{ msaoToDelete?.msao_number }}</strong>?
          </div>
          <div class="text-body-2 text-medium-emphasis mt-2">
            Subject: {{ msaoToDelete?.description }}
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
            @click="deleteMsao"
          >
            Delete MSAO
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
  </div>
</template>

<style scoped>
.drop-zone {
  border: 2px dashed rgb(var(--v-theme-on-surface), 0.12);
  border-radius: 8px;
  padding: 32px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
}

.drop-zone:hover {
  border-color: rgb(var(--v-theme-primary));
  background-color: rgb(var(--v-theme-primary), 0.04);
}

.drop-zone-active {
  border-color: rgb(var(--v-theme-primary));
  background-color: rgb(var(--v-theme-surface));
}
</style>
