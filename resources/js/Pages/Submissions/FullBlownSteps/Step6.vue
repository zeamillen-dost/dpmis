<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import { storeToRefs } from 'pinia'
import AddnewButton from '@/Components/AddnewButton.vue'
import { useProposalFormStore } from '@/stores/proposalFormStore'

const props = defineProps({ modelValue: Object })
const emit = defineEmits(['update:modelValue', 'next', 'prev'])

const proposalFormStore = useProposalFormStore()
const { selectedConcept } = storeToRefs(proposalFormStore)

const conceptId = computed(() => selectedConcept.value?.concept?.concept_id ?? null)
const submissionId = computed(() => proposalFormStore.submissionId ?? null)
const isLoadingStep6 = ref(true)

const supplementaryFiles = ref([])
const fileTypes = ref([])
const existingFiles = ref([])
const isUploading = ref(false)
const uploadProgress = ref(0)

const proposalType = computed(() =>
  Number(
    selectedConcept.value?.concept?.proposal_type ??
    proposalFormStore.formData?.step1?.proposal_type ??
    0
  )
)

const isProgram = computed(() => [1, 3, 5].includes(proposalType.value))

const componentProjects = ref([])
const existingFilesBySubmission = ref({})
const queuedFilesBySubmission = ref({})
const uploadingBySubmission = ref({})
const uploadProgressBySubmission = ref({})

const suppTypeTitleById = computed(() => {
  const map = new Map()
  for (const t of fileTypes.value || []) {
    map.set(String(t.id), t.title)
  }
  return map
})

async function fetchComponentProjects() {
  if (!submissionId.value || !isProgram.value) {
    componentProjects.value = []
    return
  }

  try {
    const { data } = await axios.get(`/submissions/${submissionId.value}/components`)
    componentProjects.value = Array.isArray(data?.rows) ? data.rows : []
  } catch (err) {
    console.error('[S6] Failed to load component projects:', err)
    componentProjects.value = []
  }
}

function mapSupplementaryFiles(raw = []) {
  return raw.map(f => {
    const key = String(f.upload_type ?? '').trim()

    return {
      ...f,
      file_id: f.file_id ?? f.id ?? f.fileId ?? f.concept_file_id ?? null,
      type: suppTypeTitleById.value.get(key) || f.type || 'Supplementary',
      title: f.title ?? f.title_orig ?? f.filename ?? f.name ?? '',
      title_orig: f.title_orig ?? f.title ?? f.filename ?? f.name ?? '',
      date_uploaded: f.date_uploaded ?? f.created_at ?? f.uploaded_at ?? '',
    }
  })
}

async function fetchFilesForSubmission(targetSubmissionId) {
  if (!targetSubmissionId) return []

  try {
    const { data } = await axios.get(`/submissions/${targetSubmissionId}/step6`)

    const raw = Array.isArray(data)
      ? data
      : Array.isArray(data?.files)
        ? data.files
        : []

    return mapSupplementaryFiles(raw)
  } catch (err) {
    console.warn(`[S6] Failed to load files for submission ${targetSubmissionId}:`, err)
    return []
  }
}

async function fetchExistingSupplementaryFiles() {
  if (!fileTypes.value || fileTypes.value.length === 0) {
    try {
      const { data: supp } = await axios.get('/supplementaries')
      fileTypes.value = Array.isArray(supp) ? supp : []
    } catch (e) {
      console.warn('[S6] failed to preload /supplementaries:', e)
    }
  }

  if (isProgram.value) {
    const grouped = {}

    for (const project of componentProjects.value) {
      grouped[project.submission_id] = await fetchFilesForSubmission(project.submission_id)
    }

    existingFilesBySubmission.value = grouped
    existingFiles.value = []
    return
  }

  const cid = conceptId.value
  const sid = submissionId.value

  const normalize = (payload, originTag) => {
    const raw = Array.isArray(payload)
      ? payload
      : (Array.isArray(payload?.files) ? payload.files : [])

    return raw.map(f => {
      let readableType = f.type ?? ''
      if (originTag === 'submission') {
        const key = String(f.upload_type ?? '').trim()
        if (key && suppTypeTitleById.value.has(key)) {
          readableType = suppTypeTitleById.value.get(key)
        } else if (!readableType) {
          readableType = 'Supplementary'
        }
      }

      return {
        ...f,
        file_id: f.file_id ?? f.id ?? f.fileId ?? f.concept_file_id ?? null,
        type: readableType,
        title: f.title ?? f.title_orig ?? f.filename ?? f.name ?? '',
        title_orig: f.title_orig ?? f.title ?? f.filename ?? f.name ?? '',
        date_uploaded: f.date_uploaded ?? f.created_at ?? f.uploaded_at ?? '',
        __origin: originTag,
      }
    })
  }

  const safeGet = async (url, origin) => {
    try {
      const { data } = await axios.get(url)
      return normalize(data, origin)
    } catch (e) {
      console.warn(`[S6] fetch fail ${origin}:`, e?.response?.status, e?.message)
      return []
    }
  }

  const [conceptFiles, submissionFiles] = await Promise.all([
    cid ? safeGet(`/api/concept/${cid}/supplementary-files`, 'concept') : Promise.resolve([]),
    sid ? safeGet(`/submissions/${sid}/step6`, 'submission') : Promise.resolve([]),
  ])

  const seen = new Set()
  const keyOf = f =>
    f.file_id != null
      ? `id:${f.file_id}`
      : `fn:${(f.title_orig || f.title || '').toLowerCase()}|dt:${String(f.date_uploaded).slice(0, 10)}`

  const merged = []

  for (const f of [...conceptFiles, ...submissionFiles]) {
    const k = keyOf(f)
    if (!seen.has(k)) {
      seen.add(k)
      merged.push(f)
    }
  }

  merged.sort((a, b) => String(b.date_uploaded).localeCompare(String(a.date_uploaded)))
  existingFiles.value = merged
}

async function uploadSupplementaryFiles(targetSubmissionId = null) {
  const actualSubmissionId = isProgram.value
    ? targetSubmissionId
    : submissionId.value

  const queue = isProgram.value
    ? (queuedFilesBySubmission.value[actualSubmissionId] || [])
    : supplementaryFiles.value

  if (!queue.length) return

  const formData = new FormData()

  queue.forEach((item, index) => {
    if (item.file) {
      formData.append(`files[${index}]`, item.file)
      formData.append(`types[${index}]`, item.type || 'Supplementary')
    }
  })

  formData.append('submission_id', parseInt(actualSubmissionId) || 0)

  if (isProgram.value) {
    uploadingBySubmission.value[actualSubmissionId] = true
    uploadProgressBySubmission.value[actualSubmissionId] = 0
  } else {
    isUploading.value = true
  }

  try {
    const res = await axios.post('/submissions/step6/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
      onUploadProgress: (e) => {
        if (e.lengthComputable) {
          const pct = Math.round((e.loaded * 100) / e.total)

          if (isProgram.value) {
            uploadProgressBySubmission.value[actualSubmissionId] = pct
          } else {
            uploadProgress.value = pct
          }
        }
      }
    })

    if (res?.data?.success) {
      Swal.fire('Success', 'Files uploaded successfully!', 'success')

      if (isProgram.value) {
        existingFilesBySubmission.value[actualSubmissionId] =
          await fetchFilesForSubmission(actualSubmissionId)
        queuedFilesBySubmission.value[actualSubmissionId] = []
      } else {
        await fetchExistingSupplementaryFiles()
        clearQueuedFiles()
      }
    } else {
      Swal.fire('Error', 'Upload failed.', 'error')
    }
  } catch (err) {
    console.error(err)
    Swal.fire('Error', 'Upload error.', 'error')
  } finally {
    if (isProgram.value) {
      uploadingBySubmission.value[actualSubmissionId] = false
      uploadProgressBySubmission.value[actualSubmissionId] = 0
    } else {
      isUploading.value = false
      uploadProgress.value = 0
    }
  }
}

function formatBytes(bytes, decimals = 2) {
  if (!+bytes) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(decimals)) + ' ' + sizes[i]
}

function addSupplementaryFile(targetSubmissionId = null) {
  if (isProgram.value) {
    if (!queuedFilesBySubmission.value[targetSubmissionId]) {
      queuedFilesBySubmission.value[targetSubmissionId] = []
    }
    queuedFilesBySubmission.value[targetSubmissionId].push({ type: '', file: null })
    return
  }

  supplementaryFiles.value.push({ type: '', file: null })
}

function removeFile(index, targetSubmissionId = null) {
  if (isProgram.value) {
    queuedFilesBySubmission.value[targetSubmissionId]?.splice(index, 1)
    return
  }

  supplementaryFiles.value.splice(index, 1)
}

function clearQueuedFiles(targetSubmissionId = null) {
  if (isProgram.value) {
    queuedFilesBySubmission.value[targetSubmissionId] = []
    return
  }

  supplementaryFiles.value = []
}

function updateFile(index, event, targetSubmissionId = null) {
  const file = event.target.files?.[0] || null
  if (!file) return

  if (file.type !== 'application/pdf') {
    Swal.fire('Invalid file', 'Only PDF allowed', 'warning')
    event.target.value = ''
    return
  }

  const MAX_SIZE = 10 * 1024 * 1024
  if (file.size > MAX_SIZE) {
    Swal.fire('File too large', 'Maximum file size is 10 MB', 'warning')
    event.target.value = ''
    return
  }

  if (isProgram.value) {
    queuedFilesBySubmission.value[targetSubmissionId][index].file = file
    return
  }

  supplementaryFiles.value[index].file = file
}

function handleNext() {
  emit('next')
}

function handlePrev() {
  emit('prev')
}

onMounted(async () => {
  try {
    isLoadingStep6.value = true
    const { data: supp } = await axios.get('/supplementaries')
    fileTypes.value = Array.isArray(supp) ? supp : []

    await fetchComponentProjects()
    await fetchExistingSupplementaryFiles()
  } catch (err) {
    console.error('[S6] Failed to load supplementary types or files:', err)
  } finally {
    isLoadingStep6.value = false
  }
})

watch([conceptId, submissionId, isProgram], async () => {
  isLoadingStep6.value = true
  await fetchComponentProjects()
  await fetchExistingSupplementaryFiles()
  isLoadingStep6.value = false
})

async function deleteSupplementaryFile(fileId) {
  const confirmed = await Swal.fire({
    title: 'Are you sure?',
    text: 'This will permanently delete the file.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#e3342f',
  })

  if (confirmed.isConfirmed) {
    try {
      await axios.delete(`/submissions/file/${fileId}/delete`)
      await fetchExistingSupplementaryFiles()
      Swal.fire('Deleted!', 'File has been removed.', 'success')
    } catch (error) {
      console.error('[S6] Delete error:', error)
      Swal.fire('Error', 'Failed to delete file.', 'error')
    }
  }
}

const MANDATORY_TITLES = [
  'Workplan',
  'Endorsement of the Agency Head',
  'Gender and Development (GAD) Score',
  'Scientific Basis/Theoretical Framework',
  'Curriculum Vitae',
]

const norm = (s) => (s ?? '').toString().trim().toLowerCase()

function getMissingMandatoryFromFiles(files = []) {
  const have = new Set(
    files.map(f => norm(f.type || f.title_type || f.category || f.name))
  )

  return MANDATORY_TITLES.filter(t => !have.has(norm(t)))
}

const missingMandatoryBySubmission = computed(() => {
  const out = {}

  for (const project of componentProjects.value) {
    const files = existingFilesBySubmission.value[project.submission_id] || []
    out[project.submission_id] = getMissingMandatoryFromFiles(files)
  }

  return out
})

const existingTypeTitles = computed(() => {
  return new Set(
    existingFiles.value.map(f => norm(f.type || f.title_type || f.category || f.name))
  )
})

const missingMandatory = computed(() => {
  const have = existingTypeTitles.value
  return MANDATORY_TITLES.filter(t => !have.has(norm(t)))
})

const canProceed = computed(() => {
  if (isProgram.value) {
    if (!componentProjects.value.length) return false

    return componentProjects.value.every(project => {
      const missing = missingMandatoryBySubmission.value[project.submission_id] || []
      return missing.length === 0
    })
  }

  return missingMandatory.value.length === 0
})
</script>

<template>
  <div>
    <h2 class="text-lg font-bold mb-2">Step 6: Supplementary Files</h2>
    <hr class="mb-4" />

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 space-y-4">
      <div class="bg-red-50 border border-red-200 rounded-md p-4 text-sm text-gray-700">
        <h2 class="text-lg font-semibold text-blue-700 mb-2">📢 Read Me First!</h2>
        <p class="mb-2">
          You are required to submit and upload the following requirements in
          <span class="font-bold text-red-600 uppercase">PDF format only</span>
          before you can proceed. Other file types will not be accepted.
        </p>
        <span class="font-bold text-green-700"> * Mandatory files to be uploaded.<br /></span>
        <ol class="list-decimal list-inside space-y-1 text-black text-sm ml-4">
          <li><span class="text-green-700 font-semibold">Workplan *</span></li>
          <li><span class="text-green-700 font-semibold">Endorsement of the Agency Head *</span></li>
          <li><span class="text-green-700 font-semibold">Gender and Development (GAD) Score *</span></li>
          <li><span class="text-green-700 font-semibold">Scientific Basis / Theoretical Framework *</span></li>
          <li><span class="text-green-700 font-semibold">Curriculum Vitae *</span></li>
          <li>Technology Roadmap (if applicable)</li>
          <li>Letter of Intent / Letter of Cooperation (if applicable)</li>
          <li>Ethics Clearance (if applicable) **</li>
          <li>Biosafety Clearance (if applicable) **</li>
          <li>Informed Consent Form (if applicable) **</li>
          <li>Case Report Forms (if applicable) **</li>
          <li>Clearance from DOST or Funding Agency on completed projects by the Project Leader</li>

          <li>
            <span class="font-semibold text-red-700">For the private sector / non-government institutions, except HEIs accredited by CHED:</span>
            <ul class="list-disc ml-6 space-y-1 mt-1">
              <li>Up-to-date SEC / DTI / CDA registration or other authenticated legal docs</li>
              <li>Co-signers Statement (if applicable)</li>
              <li>Latest Income Tax Return</li>
              <li>Mayor’s permit where the business is located</li>
              <li>Audited Financial Statements (past 3 years)</li>
              <li>Proof of 20% equity from NGO/PO (e.g., land, labor, facilities)</li>
              <li>Disclosure of other related business, if any</li>
              <li>Photos or list of previously completed similar projects (with funding source)</li>
              <li>Sworn affidavit: none of the NGO/PO organizers is related to approving official (up to 4th degree)</li>
            </ul>
          </li>

          <span class="font-semibold text-red-700">For TECHNICOM proposals</span>
          <ul class="list-decimal list-inside space-y-1 mt-1">
            <li>Monthly Cash Program</li>
            <li>Endorsement Letter from DOST Regional Office or DOST Sectoral Council</li>
            <li>Initial Assessment and Endorsement of DOST Regional Offices</li>
            <li>Letter of Intent to Avail Financial Assistance</li>
            <li>DOST Form 2 - Detailed TECHNICOM Proposal</li>
            <li>DOST Form 4 - Line Item Budget</li>
            <li>Letters of Interest from Cooperating Agencies</li>
            <li>Curriculum Vitae of the Project Leader and Project Management Team</li>
            <li>DOST Form 5 - Workplan</li>
          </ul>

          <span class="font-semibold text-red-700 block mt-4">For TECHNICOM Start-ups only</span>
          <ul class="list-decimal list-inside space-y-1 mt-1">
            <li>Business Registration Certificate (DTI, CDA, or SEC), whichever is applicable</li>
            <li>Authenticated Articles of Incorporation (if applicable)</li>
            <li>Mayor's Business Permit</li>
            <li>Latest Audited Financial Statement</li>
            <li>Latest Income Tax Return</li>
            <li>
              Affidavit reflecting the following:
              (1) Authenticity (all submitted documents are valid and not falsified),
              (2) Disclosure of other business, and
              (3) Sworn affidavit that all start-up owners / incorporators / stockholders / organizers / partners,
              directors, and/or officers are not agents of or related by consanguinity or affinity up to the fourth civil degree
              to any DOST officer authorized to process and/or approve the grant and release of funds
            </li>
            <li>Secretary's Certificate indicating the authorized person to transact and sign documents for SEC-registered entities</li>
            <li>Endorsement Letter from a Technology Business Incubation Facility (if applicable)</li>
          </ul>
        </ol>

        <p class="mt-4 text-gray-700 text-xs italic">
          * For PCHRD proposals, these files may be submitted at a later stage.
        </p>
      </div>

      <div v-if="isLoadingStep6" class="flex flex-col items-center justify-center py-6">
        <img src="/loading.gif" alt="Loading..." class="h-20 w-20 mb-2" />
        <span class="text-gray-600 text-sm">Loading supplementary files...</span>
      </div>

      <template v-else>
        <!-- PROGRAM: upload per component project -->
        <div v-if="isProgram" class="space-y-6">
          <div v-if="componentProjects.length === 0" class="text-sm text-gray-500">
            No component projects found yet.
          </div>

          <div
            v-for="project in componentProjects"
            :key="project.submission_id"
            class="border rounded-md overflow-hidden bg-white"
          >
            <div class="bg-green-100 px-4 py-2 flex items-center justify-between">
              <div class="text-gray-800">
                <span class="font-semibold">Component Project Title:</span>
                <span class="ml-1">{{ project.title || `Component ${project.submission_id}` }}</span>
              </div>
              <AddnewButton @click="addSupplementaryFile(project.submission_id)">
                Upload a New File
              </AddnewButton>
            </div>

            <div class="p-4 space-y-4">
              <div
                v-for="(entry, index) in (queuedFilesBySubmission[project.submission_id] || [])"
                :key="index"
                class="space-y-2 border p-4 rounded-md bg-gray-50"
              >
                <div>
                  <label class="block text-md font-medium text-black-700 mb-1">Supplementary File Type</label>
                  <select
                    v-model="entry.type"
                    class="block w-full border border-gray-300 rounded-md text-md px-3 py-2"
                  >
                    <option disabled value="">Select Supplementary File Type</option>
                    <option v-for="t in fileTypes" :key="t.id" :value="t.id">{{ t.title }}</option>
                  </select>
                </div>

                <div>
                  <label class="block text-md font-medium text-black-700 mb-1">Supplementary File</label>
                  <input
                    type="file"
                    accept="application/pdf"
                    @change="(e) => updateFile(index, e, project.submission_id)"
                    class="block w-full text-sm border border-gray-300 rounded-md"
                  />
                  <p class="text-xs text-gray-600 mt-1">
                    Only <span class="font-semibold">PDF</span> files are allowed.
                    <span class="font-semibold text-red-600">Maximum size: 10 MB</span>.
                  </p>
                  <p v-if="entry.file" class="text-xs text-gray-600 mt-1">
                    Selected: {{ entry.file.name }} ({{ formatBytes(entry.file.size) }})
                  </p>
                </div>

                <button
                  @click="removeFile(index, project.submission_id)"
                  class="text-red-600 text-xs underline"
                >
                  Remove
                </button>
              </div>

              <div class="flex justify-end gap-4 pt-2">
                <button
                  @click="uploadSupplementaryFiles(project.submission_id)"
                  :disabled="uploadingBySubmission[project.submission_id] || !(queuedFilesBySubmission[project.submission_id] || []).length"
                  class="px-4 py-2 bg-blue-600 text-white rounded-md disabled:opacity-50"
                >
                  <span v-if="!uploadingBySubmission[project.submission_id]">Upload File</span>
                  <span v-else>Uploading… {{ uploadProgressBySubmission[project.submission_id] || 0 }}%</span>
                </button>

                <button
                  v-if="!uploadingBySubmission[project.submission_id] && (queuedFilesBySubmission[project.submission_id] || []).length"
                  @click="clearQueuedFiles(project.submission_id)"
                  class="px-3 py-2 bg-gray-200 rounded-md text-sm"
                >
                  Clear queued files
                </button>
              </div>

              <div class="mt-4">
                <h3 class="font-semibold text-gray-800 mb-2">Uploaded Supplementary Files</h3>

                <div
                  v-if="(existingFilesBySubmission[project.submission_id] || []).length === 0"
                  class="text-sm text-gray-500"
                >
                  No files uploaded yet.
                </div>

                <div v-else class="border rounded-md overflow-hidden">
                  <div class="grid grid-cols-12 items-center bg-blue-100 text-gray-700 uppercase text-xs font-semibold px-4 py-2">
                    <div class="col-span-4">Type</div>
                    <div class="col-span-5">File Name</div>
                    <div class="col-span-2">Date Submitted</div>
                    <div class="col-span-1 text-center">Action</div>
                  </div>

                  <ul class="divide-y">
                    <li
                      v-for="file in (existingFilesBySubmission[project.submission_id] || [])"
                      :key="file.file_id"
                      class="grid grid-cols-12 items-center px-4 py-3 bg-white"
                    >
                      <div class="col-span-4 text-sm">{{ file.type }}</div>
                      <div class="col-span-5 text-sm break-all">{{ file.title_orig || file.title }}</div>
                      <div class="col-span-2 text-sm">{{ String(file.date_uploaded).slice(0, 10) }}</div>
                      <div class="col-span-1">
                        <div class="flex items-center justify-center gap-2">
                          <a
                            :href="`/submissions/file/${file.file_id}/download`"
                            class="p-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white"
                            aria-label="Download"
                            title="Download"
                          >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                              <path d="M12 3a1 1 0 0 1 1 1v8.586l2.293-2.293a1 1 0 1 1 1.414 1.414l-4.007 4.007a1.25 1.25 0 0 1-1.768 0L6.925 11.707a1 1 0 0 1 1.414-1.414L10.5 12.454V4a1 1 0 0 1 1-1z"/>
                              <path d="M5 20a2 2 0 0 1-2-2v-2a1 1 0 1 1 2 0v2h14v-2a1 1 0 1 1 2 0v2a2 2 0 0 1-2 2H5z"/>
                            </svg>
                          </a>
                          <button
                            @click="deleteSupplementaryFile(file.file_id)"
                            class="p-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white"
                            aria-label="Delete"
                            title="Delete"
                          >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                              <path d="M6.225 4.811a1 1 0 0 1 1.414 0L12 9.172l4.361-4.361a1 1 0 1 1 1.414 1.414L13.414 10.586l4.361 4.361a1 1 0 1 1-1.414 1.414L12 12l-4.361 4.361a1 1 0 0 1-1.414-1.414l4.361-4.361-4.361-4.361a1 1 0 0 1 0-1.414z"/>
                            </svg>
                          </button>
                        </div>
                      </div>
                    </li>
                  </ul>
                </div>

                <div
                  v-if="(missingMandatoryBySubmission[project.submission_id] || []).length"
                  class="mt-3 text-sm text-red-700"
                >
                  <strong>Missing mandatory file(s):</strong>
                  <ul class="list-disc ml-5">
                    <li
                      v-for="m in missingMandatoryBySubmission[project.submission_id]"
                      :key="m"
                    >
                      {{ m }}
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- PROJECT: single upload -->
        <div v-else>
          <AddnewButton @click="addSupplementaryFile">Add Supplementary File</AddnewButton>

          <div v-if="supplementaryFiles.length > 0" class="mt-4 space-y-4">
            <div
              v-for="(entry, index) in supplementaryFiles"
              :key="index"
              class="space-y-2 border p-4 rounded-md bg-gray-50"
            >
              <div>
                <label class="block text-md font-medium text-black-700 mb-1">Supplementary File Type</label>
                <select v-model="entry.type" class="block w-full border border-gray-300 rounded-md text-md px-3 py-2">
                  <option disabled value="">Select Supplementary File Type</option>
                  <option v-for="t in fileTypes" :key="t.id" :value="t.id">{{ t.title }}</option>
                </select>
              </div>

              <div>
                <label class="block text-md font-medium text-black-700 mb-1">Supplementary File</label>
                <input
                  type="file"
                  accept="application/pdf"
                  @change="(e) => updateFile(index, e)"
                  class="block w-full text-sm border border-gray-300 rounded-md"
                />
                <p class="text-xs text-gray-600 mt-1">
                  Only <span class="font-semibold">PDF</span> files are allowed.
                  <span class="font-semibold text-red-600">Maximum size: 10 MB</span>.
                </p>
                <p v-if="entry.file" class="text-xs text-gray-600 mt-1">
                  Selected: {{ entry.file.name }} ({{ formatBytes(entry.file.size) }})
                </p>
              </div>

              <button @click="removeFile(index)" class="text-red-600 text-xs underline">Remove</button>
            </div>

            <div class="flex justify-end gap-4 pt-6">
              <button
                @click="uploadSupplementaryFiles()"
                :disabled="isUploading || supplementaryFiles.length === 0"
                class="px-4 py-2 bg-blue-600 text-white rounded-md disabled:opacity-50"
              >
                <span v-if="!isUploading">Upload File</span>
                <span v-else>Uploading… {{ uploadProgress }}%</span>
              </button>
              <button
                v-if="!isUploading"
                @click="clearQueuedFiles()"
                class="px-3 py-2 bg-gray-200 rounded-md text-sm"
              >
                Clear queued files
              </button>
            </div>
          </div>

          <div class="mt-8">
            <h3 class="font-semibold text-gray-800 mb-2">Uploaded Supplementary Files</h3>

            <div v-if="existingFiles.length === 0" class="text-sm text-gray-500">No files uploaded yet.</div>

            <div v-else class="border rounded-md overflow-hidden">
              <div class="grid grid-cols-12 items-center bg-blue-100 text-gray-700 uppercase text-xs font-semibold px-4 py-2">
                <div class="col-span-4">Type</div>
                <div class="col-span-5">File Name</div>
                <div class="col-span-2">Date Submitted</div>
                <div class="col-span-1 text-center">Action</div>
              </div>

              <ul class="divide-y">
                <li
                  v-for="file in existingFiles"
                  :key="file.file_id"
                  class="grid grid-cols-12 items-center px-4 py-3 bg-white"
                >
                  <div class="col-span-4 text-sm">{{ file.type }}</div>
                  <div class="col-span-5 text-sm break-all">{{ file.title_orig || file.title }}</div>
                  <div class="col-span-2 text-sm">{{ String(file.date_uploaded).slice(0, 10) }}</div>
                  <div class="col-span-1">
                    <div class="flex items-center justify-center gap-2">
                      <a
                        :href="`/submissions/file/${file.file_id}/download`"
                        class="p-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white"
                        aria-label="Download"
                        title="Download"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M12 3a1 1 0 0 1 1 1v8.586l2.293-2.293a1 1 0 1 1 1.414 1.414l-4.007 4.007a1.25 1.25 0 0 1-1.768 0L6.925 11.707a1 1 0 0 1 1.414-1.414L10.5 12.454V4a1 1 0 0 1 1-1z"/>
                          <path d="M5 20a2 2 0 0 1-2-2v-2a1 1 0 1 1 2 0v2h14v-2a1 1 0 1 1 2 0v2a2 2 0 0 1-2 2H5z"/>
                        </svg>
                      </a>
                      <button
                        @click="deleteSupplementaryFile(file.file_id)"
                        class="p-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white"
                        aria-label="Delete"
                        title="Delete"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M6.225 4.811a1 1 0 0 1 1.414 0L12 9.172l4.361-4.361a1 1 0 1 1 1.414 1.414L13.414 10.586l4.361 4.361a1 1 0 1 1-1.414 1.414L12 12l-4.361 4.361a1 1 0 0 1-1.414-1.414l4.361-4.361-4.361-4.361a1 1 0 0 1 0-1.414z"/>
                        </svg>
                      </button>
                    </div>
                  </div>
                </li>
              </ul>
            </div>
          </div>

          <div v-if="missingMandatory.length" class="mt-3 text-sm text-red-700">
            <strong>Missing mandatory file(s):</strong>
            <ul class="list-disc ml-5">
              <li v-for="m in missingMandatory" :key="m">{{ m }}</li>
            </ul>
          </div>
        </div>
      </template>
    </div>

    <div class="mt-6 flex justify-between">
      <button
        @click="handlePrev"
        type="button"
        class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700"
      >
        ← Back
      </button>

      <a href="/dashboard" class="px-4 py-2 border rounded">Cancel</a>

      <button
        v-if="canProceed"
        type="submit"
        @click="handleNext"
        class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700"
      >
        Save and Next →
      </button>

      <button
        v-else
        type="button"
        disabled
        class="px-4 py-2 border rounded bg-gray-300 text-gray-600 cursor-not-allowed"
        title="Please upload all mandatory files to proceed"
      >
        Save and Next →
      </button>
    </div>
  </div>
</template>