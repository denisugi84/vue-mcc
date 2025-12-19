<script setup>
import { useDropZone, useFileDialog } from '@vueuse/core'
import * as pdfjsLib from 'pdfjs-dist'
import * as pdfjsWorker from 'pdfjs-dist/build/pdf.worker.min.mjs?url'
import { createWorker } from 'tesseract.js'
import { ref, watch } from 'vue'
import { useRouter } from 'vue-router'

// Set up PDF.js worker
pdfjsLib.GlobalWorkerOptions.workerSrc = pdfjsWorker

const router = useRouter()

definePage({ meta: { action: 'create', subject: 'MSAO' } })

// Form data
const formData = ref({
  msaoNumber: '',
  aircraftId: null,
  categoryId: null,
  statusId: 1, // Default to Open
  createDate: null,
  closeDate: null,
  createdBy: '',
  description: '',
  remarks: '',
})

const pdfFile = ref(null)
const dfpFile = ref(null)
const uploadMsaoFile = ref(null)
const isSubmitting = ref(false)
const isProcessing = ref(false)
const errors = ref({})
const showUploadDialog = ref(false)

const snackbar = ref({
  show: false,
  message: '',
  color: 'error',
  timeout: 4000,
})

// Upload MSAO Dropzone
const uploadMsaoDropZoneRef = ref()
const { open: openUploadMsaoFileDialog, onChange: onUploadMsaoFileChange } = useFileDialog({ accept: 'application/pdf,.pdf' })

function onUploadMsaoDrop(droppedFiles) {
  const file = droppedFiles?.[0]
  if (file) {
    if (file.type !== 'application/pdf') {
      snackbar.value = {
        show: true,
        message: 'Only PDF files are allowed',
        color: 'error',
      }
      
      return
    }
    uploadMsaoFile.value = file
  }
}

onUploadMsaoFileChange(selectedFiles => {
  if (!selectedFiles) return
  const file = selectedFiles[0]
  if (file) {
    uploadMsaoFile.value = file
  }
})

useDropZone(uploadMsaoDropZoneRef, onUploadMsaoDrop)

const removeUploadMsaoFile = () => {
  uploadMsaoFile.value = null
}

const openUploadDialog = () => {
  showUploadDialog.value = true
}

const closeUploadDialog = () => {
  showUploadDialog.value = false
  uploadMsaoFile.value = null
}

const processUploadedMsao = async () => {
  if (!uploadMsaoFile.value) {
    snackbar.value = {
      show: true,
      message: 'Please select a file to upload',
      color: 'warning',
    }
    
    return
  }

  isProcessing.value = true
  
  try {
    // Read the PDF file as ArrayBuffer
    const arrayBuffer = await uploadMsaoFile.value.arrayBuffer()
    
    // Load the PDF document
    const loadingTask = pdfjsLib.getDocument({
      data: arrayBuffer,
      verbosity: 0,
    })
    
    const pdf = await loadingTask.promise
    
    console.log(`PDF loaded: ${pdf.numPages} pages`)
    
    // Initialize OCR worker
    const worker = await createWorker('eng')
    
    let allText = ''
    let totalPagesToRead = pdf.numPages
    
    // First, read the first page to find "1 of X" pattern
    console.log('Processing first page to determine total pages...')

    const firstPage = await pdf.getPage(1)
    const firstViewport = firstPage.getViewport({ scale: 2.0 })
    const firstCanvas = document.createElement('canvas')
    const firstContext = firstCanvas.getContext('2d')

    firstCanvas.height = firstViewport.height
    firstCanvas.width = firstViewport.width
    
    await firstPage.render({
      canvasContext: firstContext,
      viewport: firstViewport,
    }).promise
    
    const firstImageData = firstCanvas.toDataURL('image/png')
    const { data: firstPageData } = await worker.recognize(firstImageData)
    const firstPageText = firstPageData.text
    
    // Look for "1 of X" pattern
    const pageCountMatch = firstPageText.match(/1\s+of\s+(\d+)/i)
    if (pageCountMatch) {
      totalPagesToRead = parseInt(pageCountMatch[1], 10)
      console.log(`Found "1 of ${totalPagesToRead}" - will read ${totalPagesToRead} pages`)
    } else {
      console.log('Page count pattern not found, reading all pages')
    }
    
    // Add first page text
    allText += `\n\n--- Page 1 ---\n\n${firstPageText.trim()}\n`
    
    // Process remaining pages up to totalPagesToRead
    for (let pageNum = 2; pageNum <= totalPagesToRead; pageNum++) {
      console.log(`Processing page ${pageNum} of ${totalPagesToRead}...`)
      
      // Get the page
      const page = await pdf.getPage(pageNum)
      
      // Render page to canvas for OCR
      const viewport = page.getViewport({ scale: 2.0 })
      const canvas = document.createElement('canvas')
      const context = canvas.getContext('2d')

      canvas.height = viewport.height
      canvas.width = viewport.width
      
      await page.render({
        canvasContext: context,
        viewport,
      }).promise
      
      // Convert canvas to image for OCR
      const imageData = canvas.toDataURL('image/png')
      
      // Perform OCR on this page
      const { data } = await worker.recognize(imageData)
      
      // Append text with page separator
      allText += `\n\n--- Page ${pageNum} ---\n\n${data.text.trim()}\n`
    }
    
    await worker.terminate()
    
    console.log('OCR extracted text from all pages:', allText)
    
    // Extract PDF filename for subject (remove .pdf extension)
    const fileName = uploadMsaoFile.value.name.replace(/\.pdf$/i, '')

    formData.value.description = fileName
    console.log('Extracted subject from filename:', fileName)
    
    // Extract MSAO number - find 9 digits after "order :"
    const orderMatch = allText.match(/order\s*:\s*(\d{9})/i)
    if (orderMatch) {
      formData.value.msaoNumber = orderMatch[1]
      console.log('Extracted MSAO number:', orderMatch[1])
    } else {
      // MSAO number not found - invalid PDF
      await worker.terminate()
      uploadMsaoFile.value = null
      isProcessing.value = false
      snackbar.value = {
        show: true,
        message: 'The uploaded PDF file is not a valid MSAO document. MSAO number could not be found.',
        color: 'error',
      }
      
      return
    }
    
    // Extract aircraft registration - find any PK-*** pattern
    const aircraftMatch = allText.match(/PK-[A-Z]{3}/i)
    if (aircraftMatch) {
      const registration = aircraftMatch[0].toUpperCase()

      console.log('Extracted aircraft registration:', registration)
      
      // Find matching aircraft in the list (title format: "PK-GLL - 737-800")
      const matchingAircraft = aircrafts.value.find(ac => 
        ac.title?.toUpperCase().startsWith(registration),
      )
      
      if (matchingAircraft) {
        formData.value.aircraftId = matchingAircraft.value
        console.log('Matched aircraft ID:', matchingAircraft.value, 'Title:', matchingAircraft.title)
      } else {
        console.log('No matching aircraft found for registration:', registration)
      }
    }
    
    // Extract category - search for HIL, REP (Repetitive), or CNR
    if (/\bHIL\b/i.test(allText)) {
      formData.value.categoryId = 1 // HIL - Hold Item List
      console.log('Matched category: HIL')
    } else if (/\bRepetitive\b/i.test(allText) || /\bREP\b/i.test(allText)) {
      formData.value.categoryId = 2 // REP - Repetitive
      console.log('Matched category: Repetitive/REP')
    } else if (/\bCNR\b/i.test(allText)) {
      formData.value.categoryId = 3 // CNR - Customer Notification Report
      console.log('Matched category: CNR')
    } else if (/\bENG\b/i.test(allText)) {
      formData.value.categoryId = 4 // ENG - Engineering Request
      console.log('Matched category: ENG')
    } else if (/\bPIR\b/i.test(allText)) {
      formData.value.categoryId = 5 // PIR - Pilot Report
      console.log('Matched category: PIR')
    } else if (/\bMAR\b/i.test(allText)) {
      formData.value.categoryId = 6 // MAR - Maintenance Report
      console.log('Matched category: MAR')
    }
    
    // Extract created by - find text between "raised by:" and "defect raise"
    const createdByMatch = allText.match(/raised\s+by\s*:\s*([A-Z]+(?:\s+[A-Z]+)*?)(?=\s*defect\s+raise)/i)
    if (createdByMatch) {
      let createdBy = createdByMatch[1].trim()

      // Remove "Mr" or "Mr." prefix
      createdBy = createdBy.replace(/^Mr\.?\s*/i, '')
      console.log('Extracted created by name:', createdBy)
      
      // Try to match with users dropdown
      const matchedUser = users.value.find(user => {
        if (!user.fullName || !user.username) return false
        const extractedNameLower = createdBy.toLowerCase()
        const fullNameLower = user.fullName.toLowerCase()
        const usernameLower = user.username.toLowerCase()
        
        // Match if extracted name contains full name or vice versa
        return fullNameLower.includes(extractedNameLower) || 
               extractedNameLower.includes(fullNameLower) ||
               usernameLower === extractedNameLower
      })
      
      if (matchedUser) {
        formData.value.createdBy = matchedUser.value
        console.log('Matched user:', matchedUser.title)
      } else {
        formData.value.createdBy = createdBy
        console.log('No match found, using extracted text:', createdBy)
      }
    }
    
    // Extract create date - find date after "defect raise date:"
    const dateMatch = allText.match(/defect\s+raise\s+date\D*(\d{1,2}[-/.\s]\d{1,2}[-/.\s]\d{2,4})/i)
    if (dateMatch) {
      const dateStr = dateMatch[1]

      console.log('Extracted date string:', dateStr)
      
      // Parse the date (support formats: DD-MM-YYYY, DD/MM/YYYY, DD.MM.YYYY, DD MM YYYY, etc.)
      const dateParts = dateStr.split(/[-/.\s]+/)
      if (dateParts.length === 3) {
        let day = dateParts[0].trim()
        let month = dateParts[1].trim()
        let year = dateParts[2].trim()
        
        // Handle 2-digit year
        if (year.length === 2) {
          year = '20' + year
        }
        
        // Format as YYYY-MM-DD
        const formattedDate = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`

        formData.value.createDate = formattedDate
        console.log('Extracted create date:', formattedDate)
      }
    } else {
      console.log('Defect raise date not found in text')
    }
    
    // Extract description - find all text between "DESCRIPTION" and "FORM GMF"
    const descriptionRegex = /DESCRIPTION([\s\S]*?)FORM\s+GMF/gi
    const descriptionMatches = []
    let match
    
    while ((match = descriptionRegex.exec(allText)) !== null) {
      descriptionMatches.push(match[1].trim())
    }
    
    if (descriptionMatches.length > 0) {
      // Join all matched descriptions with separators
      const description = descriptionMatches.join('\n\n---\n\n')

      formData.value.remarks = description
      console.log(`Extracted ${descriptionMatches.length} description block(s)`)
    } else {
      // Store all extracted text in description field if pattern not found
      formData.value.remarks = allText.trim()
      console.log('Description pattern not found, using all text')
    }
    
    // Populate uploaded PDF file to PDF Document field
    pdfFile.value = uploadMsaoFile.value
    console.log('PDF file assigned to PDF Document field:', uploadMsaoFile.value.name)
    
    isProcessing.value = false
    closeUploadDialog()
  } catch (error) {
    console.error('Error processing PDF:', error)
    snackbar.value = {
      show: true,
      message: `Error parsing PDF file: ${error.message}. Please make sure it's a valid PDF.`,
      color: 'error',
    }
    isProcessing.value = false
  }
}

// PDF Dropzone
const pdfDropZoneRef = ref()
const { open: openPdfDialog, onChange: onPdfChange } = useFileDialog({ accept: 'application/pdf,.pdf' })

function onPdfDrop(droppedFiles) {
  const file = droppedFiles?.[0]
  if (file) {
    if (file.type !== 'application/pdf') {
      alert('Only PDF files are allowed')
      
      return
    }
    pdfFile.value = file
  }
}

onPdfChange(selectedFiles => {
  if (!selectedFiles) return
  const file = selectedFiles[0]
  if (file) {
    pdfFile.value = file
  }
})

useDropZone(pdfDropZoneRef, onPdfDrop)

// DFP Dropzone
const dfpDropZoneRef = ref()
const { open: openDfpDialog, onChange: onDfpChange } = useFileDialog({ accept: 'application/pdf,.pdf' })

function onDfpDrop(droppedFiles) {
  const file = droppedFiles?.[0]
  if (file) {
    if (file.type !== 'application/pdf') {
      alert('Only PDF files are allowed')
      
      return
    }
    dfpFile.value = file
  }
}

onDfpChange(selectedFiles => {
  if (!selectedFiles) return
  const file = selectedFiles[0]
  if (file) {
    dfpFile.value = file
  }
})

useDropZone(dfpDropZoneRef, onDfpDrop)

const removePdfFile = () => {
  pdfFile.value = null
}

const removeDfpFile = () => {
  dfpFile.value = null
}

// Dropdown options
const aircrafts = ref([])
const users = ref([])

const customers = ref([
  { title: 'Garuda Indonesia', value: 1 },
  { title: 'Citilink', value: 2 },
])

const categories = ref([
  { title: 'HIL - Hold Item List', value: 1 },
  { title: 'REP - Repetitive', value: 2 },
  { title: 'CNR - Customer Notification Report', value: 3 },
  { title: 'ENG - Engineering Request', value: 4 },
  { title: 'PIR - Pilot Report', value: 5 },
  { title: 'MAR - Maintenance Report', value: 6 },
])

const statuses = ref([
  { title: 'Open', value: 1 },
  { title: 'Progress', value: 2 },
  { title: 'Waiting DFP', value: 3 },
  { title: 'Closed', value: 4 },
  { title: 'Cancel', value: 5 },
])

// Fetch aircrafts
const fetchAircrafts = async () => {
  try {
    const response = await $api('apps/ms/aircrafts')

    aircrafts.value = response.data
  } catch (error) {
    console.error('Error fetching aircrafts:', error)
  }
}

// Fetch users
const fetchUsers = async () => {
  try {
    const response = await $api('apps/users?itemsPerPage=1000')

    users.value = response.users.map(user => ({
      title: `${user.full_name || ''} / ${user.username}`,
      value: user.username,
      fullName: user.full_name || '',
      username: user.username,
    }))
  } catch (error) {
    console.error('Error fetching users:', error)
  }
}

// Submit form
const submitForm = async (addNew = false) => {
  errors.value = {}
  isSubmitting.value = true

  try {
    // Validate required fields
    const requiredFields = {
      msaoNumber: 'MSAO Number',
      aircraftId: 'Aircraft',
      categoryId: 'Category',
      statusId: 'Status',
      createDate: 'Create Date',
      createdBy: 'Created By',
      description: 'Description',
    }

    let hasErrors = false
    const errorMessages = []

    for (const [field, label] of Object.entries(requiredFields)) {
      if (!formData.value[field] || formData.value[field] === '') {
        errors.value[field] = [`${label} is required.`]
        errorMessages.push(label)
        hasErrors = true
      }
    }

    // Validate MSAO number format (8 followed by 8 digits = 9 digits total starting with 8)
    if (formData.value.msaoNumber) {
      const msaoRegex = /^8\d{8}$/
      if (!msaoRegex.test(formData.value.msaoNumber)) {
        errors.value.msaoNumber = ['MSAO number must be 9 digits starting with 8 (format: 8XXXXXXXX).']
        errorMessages.push('MSAO number format invalid')
        hasErrors = true
      }
    }

    // Check PDF file is required
    if (!pdfFile.value) {
      errors.value.pdf = ['PDF file is required.']
      errorMessages.push('PDF Document')
      hasErrors = true
    }

    if (hasErrors) {
      formData.value._hasBeenValidated = true
      snackbar.value = {
        show: true,
        message: `Please fill in all required fields: ${errorMessages.join(', ')}`,
        color: 'error',
        timeout: 8000,
      }
      isSubmitting.value = false
      
      return
    }
    
    formData.value._hasBeenValidated = true

    // Check if MSAO number already exists
    if (formData.value.msaoNumber) {
      console.log('Checking MSAO number existence:', formData.value.msaoNumber)
      
      try {
        const checkResponse = await $api(`apps/ms/msao?q=${formData.value.msaoNumber}&itemsPerPage=1`)
        
        if (checkResponse.msaos && checkResponse.msaos.length > 0) {
          // Check if the found MSAO has the exact same number
          const existingMsao = checkResponse.msaos.find(m => m.msao_number === formData.value.msaoNumber)
          
          if (existingMsao) {
            errors.value.msaoNumber = ['The MSAO number has already been taken.']
            snackbar.value = {
              show: true,
              message: 'MSAO number already exists. Please use a different number.',
              color: 'error',
              timeout: 6000,
            }
            isSubmitting.value = false
            
            return
          }
        }
      } catch (checkError) {
        console.error('Error checking MSAO existence:', checkError)

        // Continue with submission if check fails
      }
    }
    
    const formDataToSend = new FormData()
    
    // Convert camelCase to snake_case for API
    const convertedData = {}

    Object.keys(formData.value).forEach(key => {
      const snakeKey = key.replace(/([A-Z])/g, '_$1').toLowerCase()

      convertedData[snakeKey] = formData.value[key]
    })
    
    // Append all form fields
    Object.keys(convertedData).forEach(key => {
      if (convertedData[key] !== null && convertedData[key] !== '') {
        formDataToSend.append(key, convertedData[key])
        console.log(`Form field ${key}:`, convertedData[key])
      }
    })

    // Append files if present
    if (pdfFile.value) {
      formDataToSend.append('pdf', pdfFile.value)
      console.log('PDF file:', pdfFile.value.name)
    }
    if (dfpFile.value) {
      formDataToSend.append('dfp', dfpFile.value)
      console.log('DFP file:', dfpFile.value.name)
    }

    console.log('Submitting MSAO form...')

    const response = await $api('apps/ms/msao', {
      method: 'POST',
      body: formDataToSend,
    })

    console.log('MSAO created successfully:', response)

    if (addNew) {
      // Reset form for new entry
      formData.value = {
        msaoNumber: '',
        aircraftId: null,
        categoryId: null,
        statusId: 1,
        createDate: null,
        closeDate: null,
        createdBy: '',
        description: '',
        remarks: '',
      }
      pdfFile.value = null
      dfpFile.value = null
      errors.value = {}
      
      // Show success message for add new
      snackbar.value = {
        show: true,
        message: 'MSAO created successfully. You can add another one.',
        color: 'success',
        timeout: 4000,
      }
    } else {
      // Show success message before redirect
      snackbar.value = {
        show: true,
        message: 'MSAO created successfully. Redirecting...',
        color: 'success',
        timeout: 4000,
      }
      
      // Redirect to list page on success after a short delay
      setTimeout(() => {
        router.push('/apps/ms/msao/list')
      }, 1500)
    }
  } catch (error) {
    console.error('Error creating MSAO:', error)
    console.error('Error response:', error.response)
    console.error('Error data:', error.data)
    
    let errorMessage = 'Failed to create MSAO. '
    
    if (error.data?.errors) {
      errors.value = error.data.errors
      console.error('Validation errors:', errors.value)
      
      // Format validation errors nicely
      const errorMessages = Object.entries(error.data.errors)
        .map(([field, messages]) => {
          const fieldName = field.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
          
          return `${fieldName}: ${Array.isArray(messages) ? messages.join(', ') : messages}`
        })
      
      errorMessage += errorMessages.join(' | ')
    } else if (error.data?.message) {
      errorMessage += error.data.message
    } else if (error.message) {
      errorMessage += error.message
    } else {
      errorMessage += 'Unknown error occurred'
    }
    
    snackbar.value = {
      show: true,
      message: errorMessage,
      color: 'error',
      timeout: 8000, // Longer timeout for error messages
    }
  } finally {
    isSubmitting.value = false
  }
}

const discardForm = () => {
  router.push('/apps/ms/msao/list')
}

// Validate individual field
const validateField = fieldName => {
  // Clear error for this field first
  if (errors.value[fieldName]) {
    delete errors.value[fieldName]
  }

  // Only validate if there were previous errors (don't show errors until first submit)
  if (Object.keys(errors.value).length === 0 && !formData.value._hasBeenValidated) {
    return
  }

  // Validate based on field
  switch (fieldName) {
  case 'msaoNumber':
    if (!formData.value.msaoNumber || formData.value.msaoNumber === '') {
      errors.value.msaoNumber = ['MSAO Number is required.']
    } else {
      const msaoRegex = /^8\d{8}$/
      if (!msaoRegex.test(formData.value.msaoNumber)) {
        errors.value.msaoNumber = ['MSAO number must be 9 digits starting with 8 (format: 8XXXXXXXX).']
      }
    }
    break
  case 'aircraftId':
    if (!formData.value.aircraftId) {
      errors.value.aircraftId = ['Aircraft is required.']
    }
    break
  case 'categoryId':
    if (!formData.value.categoryId) {
      errors.value.categoryId = ['Category is required.']
    }
    break
  case 'statusId':
    if (!formData.value.statusId) {
      errors.value.statusId = ['Status is required.']
    }
    break
  case 'createDate':
    if (!formData.value.createDate) {
      errors.value.createDate = ['Create Date is required.']
    }
    break
  case 'createdBy':
    if (!formData.value.createdBy || formData.value.createdBy === '') {
      errors.value.createdBy = ['Created By is required.']
    }
    break
  case 'description':
    if (!formData.value.description || formData.value.description === '') {
      errors.value.description = ['Description is required.']
    }
    break
  case 'pdf':
    if (!pdfFile.value) {
      errors.value.pdf = ['PDF file is required.']
    }
    break
  }
}

// Watch form fields for changes and revalidate
watch(() => formData.value.msaoNumber, () => validateField('msaoNumber'))
watch(() => formData.value.aircraftId, () => validateField('aircraftId'))
watch(() => formData.value.categoryId, () => validateField('categoryId'))
watch(() => formData.value.statusId, () => validateField('statusId'))
watch(() => formData.value.createDate, () => validateField('createDate'))
watch(() => formData.value.createdBy, () => validateField('createdBy'))
watch(() => formData.value.description, () => validateField('description'))
watch(() => pdfFile.value, () => validateField('pdf'))

// Fetch data on mount
onMounted(() => {
  fetchAircrafts()
  fetchUsers()
})
</script>

<template>
  <div>
    <div class="d-flex flex-wrap justify-start justify-sm-space-between gap-y-4 gap-x-6 mb-6">
      <div class="d-flex flex-column justify-center">
        <h4 class="text-h4 font-weight-medium">
          Add New MSAO
        </h4>
        <div class="text-body-1">
          Create a new Maintenance Support Action Order
        </div>
      </div>

      <div class="d-flex gap-4 align-center flex-wrap">
        <VTooltip location="bottom">
          <template #activator="{ props }">
            <VBtn
              v-bind="props"
              variant="outlined"
              color="info"
              prepend-icon="tabler-upload"
              @click="openUploadDialog"
            >
              Upload MSAO
            </VBtn>
          </template>
          <span>Upload an existing MSAO from PDF using OCR</span>
        </VTooltip>

        <VTooltip location="bottom">
          <template #activator="{ props }">
            <VBtn
              v-bind="props"
              variant="tonal"
              color="secondary"
              @click="discardForm"
            >
              Cancel
            </VBtn>
          </template>
          <span>Discard changes and return to MSAO list</span>
        </VTooltip>

        <VTooltip location="bottom">
          <template #activator="{ props }">
            <VBtn
              v-bind="props"
              color="primary"
              :loading="isSubmitting"
              @click="submitForm(false)"
            >
              Save MSAO
            </VBtn>
          </template>
          <span>Save this MSAO and return to the list</span>
        </VTooltip>

        <VTooltip location="bottom">
          <template #activator="{ props }">
            <VBtn
              v-bind="props"
              variant="tonal"
              color="primary"
              :loading="isSubmitting"
              @click="submitForm(true)"
            >
              <VIcon
                start
                icon="tabler-plus"
              />
              Save MSAO & Add New
            </VBtn>
          </template>
          <span>Save this MSAO and stay on this page to add another</span>
        </VTooltip>
      </div>
    </div>

    <VRow>
      <!-- Left Column - MSAO Information -->
      <VCol
        cols="12"
        md="6"
      >
        <VCard class="h-100">
          <VCardItem>
            <VCardTitle>MSAO Information</VCardTitle>
          </VCardItem>

          <VCardText>
            <VRow>
              <!-- MSAO Number -->
              <VCol cols="12">
                <AppTextField
                  v-model="formData.msaoNumber"
                  label="MSAO Number"
                  placeholder="8xxxxxxxx"
                  :error-messages="errors.msaoNumber"
                  required
                  density="compact"
                >
                  <template #append-inner>
                    <VTooltip location="top">
                      <template #activator="{ props }">
                        <VIcon
                          v-bind="props"
                          icon="tabler-info-circle"
                          size="20"
                          class="text-medium-emphasis"
                        />
                      </template>
                      <span>Must be 9 digits starting with 8 (e.g., 812345678)</span>
                    </VTooltip>
                  </template>
                </AppTextField>
              </VCol>

              <!-- Aircraft -->
              <VCol cols="12">
                <AppAutocomplete
                  v-model="formData.aircraftId"
                  label="Aircraft"
                  placeholder="Type to search aircraft"
                  :items="aircrafts"
                  :error-messages="errors.aircraftId"
                  required
                  density="compact"
                >
                  <template #append-inner>
                    <VTooltip location="top">
                      <template #activator="{ props }">
                        <VIcon
                          v-bind="props"
                          icon="tabler-info-circle"
                          size="20"
                          class="text-medium-emphasis"
                        />
                      </template>
                      <span>Select the aircraft registration for this MSAO</span>
                    </VTooltip>
                  </template>
                </AppAutocomplete>
              </VCol>

              <!-- Category -->
              <VCol cols="12">
                <AppSelect
                  v-model="formData.categoryId"
                  label="Category"
                  placeholder="Select Category"
                  :items="categories"
                  :error-messages="errors.categoryId"
                  required
                  density="compact"
                >
                  <template #append-inner>
                    <VTooltip location="top">
                      <template #activator="{ props }">
                        <VIcon
                          v-bind="props"
                          icon="tabler-info-circle"
                          size="20"
                          class="text-medium-emphasis"
                        />
                      </template>
                      <span>Choose the MSAO category (HIL, REP, CNR, ENG, PIR, MAR)</span>
                    </VTooltip>
                  </template>
                </AppSelect>
              </VCol>

              <!-- Create Date -->
              <VCol cols="12">
                <AppDateTimePicker
                  v-model="formData.createDate"
                  label="Create Date"
                  placeholder="Select Create Date"
                  :error-messages="errors.createDate"
                  density="compact"
                >
                  <template #append-inner>
                    <VTooltip location="top">
                      <template #activator="{ props }">
                        <VIcon
                          v-bind="props"
                          icon="tabler-info-circle"
                          size="20"
                          class="text-medium-emphasis"
                        />
                      </template>
                      <span>The date when this MSAO was created</span>
                    </VTooltip>
                  </template>
                </AppDateTimePicker>
              </VCol>

              <!-- Created By -->
              <VCol cols="12">
                <AppAutocomplete
                  v-model="formData.createdBy"
                  label="Created By"
                  placeholder="Select user"
                  :items="users"
                  item-title="title"
                  item-value="value"
                  :error-messages="errors.createdBy"
                  density="compact"
                >
                  <template #append-inner>
                    <VTooltip location="top">
                      <template #activator="{ props }">
                        <VIcon
                          v-bind="props"
                          icon="tabler-info-circle"
                          size="20"
                          class="text-medium-emphasis"
                        />
                      </template>
                      <span>Select the user who created this MSAO</span>
                    </VTooltip>
                  </template>
                </AppAutocomplete>
              </VCol>

              <!-- Subject -->
              <VCol cols="12">
                <AppTextarea
                  v-model="formData.description"
                  label="Subject"
                  placeholder="Enter MSAO subject"
                  rows="2"
                  :error-messages="errors.description"
                  density="compact"
                >
                  <template #append-inner>
                    <VTooltip location="top">
                      <template #activator="{ props }">
                        <VIcon
                          v-bind="props"
                          icon="tabler-info-circle"
                          size="20"
                          class="text-medium-emphasis"
                        />
                      </template>
                      <span>Brief summary of the MSAO issue or request</span>
                    </VTooltip>
                  </template>
                </AppTextarea>
              </VCol>

              <!-- Description -->
              <VCol cols="12">
                <AppTextarea
                  v-model="formData.remarks"
                  label="Description"
                  placeholder="Enter description"
                  rows="5"
                  :error-messages="errors.remarks"
                  density="compact"
                >
                  <template #append-inner>
                    <VTooltip location="top">
                      <template #activator="{ props }">
                        <VIcon
                          v-bind="props"
                          icon="tabler-info-circle"
                          size="20"
                          class="text-medium-emphasis"
                        />
                      </template>
                      <span>Detailed description of the MSAO</span>
                    </VTooltip>
                  </template>
                </AppTextarea>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Right Column - File Uploads -->
      <VCol
        cols="12"
        md="6"
      >
        <VCard class="h-100">
          <VCardItem>
            <VCardTitle>Documents</VCardTitle>
          </VCardItem>

          <VCardText>
            <VRow>
              <!-- PDF Upload -->
              <VCol cols="12">
                <div class="mb-2 d-flex align-center gap-2">
                  <label class="text-sm font-weight-medium">PDF Document <span class="text-error">*</span></label>
                  <VTooltip location="top">
                    <template #activator="{ props }">
                      <VIcon
                        v-bind="props"
                        icon="tabler-info-circle"
                        size="18"
                        class="text-medium-emphasis"
                      />
                    </template>
                    <span>Upload the main MSAO document (PDF format, max 10MB)</span>
                  </VTooltip>
                </div>
                
                <div
                  ref="pdfDropZoneRef"
                  class="cursor-pointer"
                  @click="() => openPdfDialog()"
                >
                  <div
                    v-if="!pdfFile"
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
                      Drag and drop PDF file here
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
                        size="40"
                        rounded
                      >
                        <VIcon
                          icon="tabler-file-type-pdf"
                          size="24"
                        />
                      </VAvatar>
                      <div>
                        <div class="font-weight-medium">
                          {{ pdfFile.name }}
                        </div>
                        <div class="text-sm text-disabled">
                          {{ (pdfFile.size / 1024).toFixed(2) }} KB
                        </div>
                      </div>
                    </div>
                    <VBtn
                      icon
                      variant="text"
                      size="small"
                      color="error"
                      @click.stop="removePdfFile"
                    >
                      <VIcon icon="tabler-x" />
                    </VBtn>
                  </div>
                </div>
                <div
                  v-if="errors.pdf"
                  class="text-error text-sm mt-1"
                >
                  {{ errors.pdf[0] }}
                </div>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Upload MSAO Dialog -->
    <VDialog
      v-model="showUploadDialog"
      max-width="600"
    >
      <VCard>
        <VCardTitle class="d-flex align-center justify-space-between">
          <span>Upload MSAO Document</span>
          <VBtn
            icon
            variant="text"
            size="small"
            @click="closeUploadDialog"
          >
            <VIcon icon="tabler-x" />
          </VBtn>
        </VCardTitle>

        <VCardText>
          <div
            ref="uploadMsaoDropZoneRef"
            class="drop-zone"
            :class="{ 'drop-zone-active': uploadMsaoFile }"
          >
            <div v-if="!uploadMsaoFile">
              <VAvatar
                size="48"
                color="info"
                variant="tonal"
                class="mb-4"
              >
                <VIcon
                  icon="tabler-file-upload"
                  size="28"
                />
              </VAvatar>
              <h6 class="text-h6 mb-2">
                Drop MSAO PDF here or click to browse
              </h6>
              <p class="text-sm text-disabled mb-4">
                Upload existing MSAO document (PDF only, max 10MB)
              </p>
              <VBtn
                variant="tonal"
                color="info"
                @click="openUploadMsaoFileDialog"
              >
                Browse File
              </VBtn>
            </div>
            <div
              v-else
              class="d-flex align-center justify-space-between pa-4"
            >
              <div class="d-flex align-center gap-3">
                <VAvatar
                  color="error"
                  variant="tonal"
                  size="40"
                >
                  <VIcon
                    icon="tabler-file-text"
                    size="24"
                  />
                </VAvatar>
                <div>
                  <div class="text-body-1 font-weight-medium">
                    {{ uploadMsaoFile.name }}
                  </div>
                  <div class="text-sm text-disabled">
                    {{ (uploadMsaoFile.size / 1024).toFixed(2) }} KB
                  </div>
                </div>
              </div>
              <VBtn
                icon
                variant="text"
                size="small"
                color="error"
                @click.stop="removeUploadMsaoFile"
              >
                <VIcon icon="tabler-x" />
              </VBtn>
            </div>
          </div>
        </VCardText>

        <VCardActions class="d-flex justify-end gap-2 pa-4">
          <VBtn
            variant="tonal"
            color="secondary"
            @click="closeUploadDialog"
          >
            Cancel
          </VBtn>
          <VBtn
            color="primary"
            :disabled="!uploadMsaoFile || isProcessing"
            :loading="isProcessing"
            @click="processUploadedMsao"
          >
            Process MSAO
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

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

<style lang="scss" scoped>
.drop-zone {
  border: 1px dashed rgba(var(--v-theme-on-surface), var(--v-border-opacity));
}
</style>
