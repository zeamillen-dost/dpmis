<script setup>
import { ref, watch, onMounted, computed, nextTick } from 'vue'
import { storeToRefs } from 'pinia'
import { useProposalFormStore } from '@/stores/proposalFormStore'
import AddnewButton from '@/Components/AddnewButton.vue'
import Multiselect from 'vue-multiselect'
import axios from 'axios' 
import Swal from 'sweetalert2'
import { usePage } from '@inertiajs/vue3'


// ----- Store Setup -----
const proposalFormStore = useProposalFormStore()
const { selectedConcept, libraries } = storeToRefs(proposalFormStore)

const emit = defineEmits(['next', 'prev'])

const conceptId = computed(() => proposalFormStore.formData?.step1?.concept_proposal ?? null)
const agencies = computed(() => libraries.value.agencies || [])


const ready = ref(false)

const page = usePage()

const authUser = computed(() => page.props.auth?.user ?? null)
const authUserData = computed(() => page.props.auth?.user?.user_data ?? null)

// Proposal type fallback when no selectedConcept
const proposalType = computed(() => {
  return (
    selectedConcept.value?.concept?.proposal_type ??
    proposalFormStore.formData?.step1?.proposal_type ??
    null
  )
})
const isProgram = computed(() => {
  return [1, 3, 5].includes(proposalType.value)
})
const leaderLabel = computed(() => {
  const type = proposalType.value
  return [1, 3, 5].includes(type) ? 'Program Leader' : 'Project Leader'
})

function buildDefaultLeaderFromAuth(submissionId = null) {
  if (!authUser.value) return null

  const u = authUser.value
  const ud = authUserData.value

  return {
    name: u.name ?? `${u.last_name ?? ''}, ${u.first_name ?? ''} ${u.middle_name ?? ''}`.trim(),

    first_name: u.first_name ?? '',
    middle_name: u.middle_name ?? '',
    last_name: u.last_name ?? '',
    suffix_name: u.suffix_name ?? '',

    email: u.email ?? ud?.email ?? '—',
    mobile: ud?.contact_number ?? ud?.mobile ?? '',
    landline: ud?.landline ?? '',
    expertise: ud?.expertise ?? '—',

    role_title: leaderLabel.value,

    // ✅ IMPORTANT: set this so Proposal Title can resolve
    submission_id: submissionId ? Number(submissionId) : null,

    linked_submission_id: null,
    proponent_id: null,

    user_id: u.id ?? null,
    researcher_id: ud?.dost_researcher_id ?? ud?.researcher_id ?? '',
    dost_researcher_id: ud?.dost_researcher_id ?? ud?.researcher_id ?? '',
    institution_id: ud?.institution_id ?? null,
    other_institution: ud?.institution_other ?? '',
  }
}



const publicTitles = ref([])
// ----- State -----
const teamMembers = ref([])
const showAddTeamModal = ref(false)
const titles = ref([]) 
const proponentRoles = ref([])
const isEditing = ref(false)
const editProponentId = ref(null)
const submissionRows = ref([]) 
// ----- Computed Team Member (Program/Project Leader) -----
const teamMember = computed(() => {
  const concept = selectedConcept.value?.concept
  const info = selectedConcept.value?.userInfo
  const userData = concept?.user?.user_data

  if (!concept?.user) return null

  return {
    name: concept.user.name || '—',
    email: info?.email || userData?.email || '—',
    phone: info?.phone || '—',
    position: info?.position || userData?.designation || '—',
    institution: info?.institution || userData?.institution?.title || '—',
    expertise: userData?.expertise || '—',
    role: leaderLabel.value,
  }
})



// ----- Lifecycle -----
onMounted(async () => {
  //console.group('[S5] Initialization')
  const submissionId = proposalFormStore.submissionId
  const concept = conceptId.value

  try {
    const [titlesRes, rolesRes, submissionsRes] = await Promise.all([
      axios.get('/api/titles'),
      axios.get('/proponent_roles'),
      axios.get('/submissions/public-titles', {
        params: { submission_id: submissionId }, // ✅ pass the current submission id
        headers: { Accept: 'application/json' }
      }),
    ])


    titles.value = titlesRes.data
    proponentRoles.value = rolesRes.data

    // Guard against non-array response
  publicTitles.value = Array.isArray(submissionsRes.data) ? submissionsRes.data : []

  } catch (e) {
    console.error('Failed to fetch titles/roles/submissions:', e)
  }


  if (concept) {
    await proposalFormStore.fetchEndorsedConcepts()
    await proposalFormStore.chooseConceptById(concept)
    await nextTick()
  }

  if (submissionId) await fetchTeamMembers(submissionId)

  ready.value = true
  console.groupEnd()
})






// ----- Watcher -----
watch(selectedConcept, (v) => {
}, { immediate: true })

function normalizeMemberRow(row, rootSubmissionId) {
  const normalized = { ...row }

  const resolvedSubmissionId =
    Number(row.submission_id || row.linked_submission_id || rootSubmissionId || 0) || null

  const resolvedResearcherId = cleanIdentityValue(
    row.researcher_id ??
    row.dost_researcher_id ??
    row.user_researcher_id ??
    row.user_data?.dost_researcher_id ??
    ''
  )

  normalized.submission_id = resolvedSubmissionId
  normalized.linked_submission_id = row.linked_submission_id ?? null
  normalized.researcher_id = resolvedResearcherId
  normalized.dost_researcher_id = resolvedResearcherId

  normalized.name =
    row.name ||
    row.user_name ||
    `${row.last_name || ''}, ${row.first_name || ''} ${row.middle_name || ''}`.trim() ||
    '—'

  let role = row.role_title || row.role || ''

  if (isProgram.value) {
    if (!role) {
      role = Number(resolvedSubmissionId) === Number(rootSubmissionId)
        ? 'Program Leader'
        : 'Project Leader'
    }
  } else {
    if (!role || role === 'Program Leader') {
      role = 'Project Leader'
    }
  }

  normalized.role_title = role

  return normalized
}

function mergeUniqueMembers(rows = [], rootSubmissionId = null) {
  const seen = new Set()

  return rows
    .map(row => normalizeMemberRow(row, rootSubmissionId))
    .filter((row) => {
      const researcherKey = cleanIdentityValue(row.researcher_id)
      const userKey = cleanIdentityValue(row.user_id)
      const emailKey = cleanIdentityValue(row.email).toLowerCase()
      const roleKey = String(row.role_title || '').trim()
      const submissionKey = String(row.submission_id || rootSubmissionId || '').trim()

      const identityKey =
        researcherKey
          ? `rid:${researcherKey}`
          : userKey
            ? `uid:${userKey}`
            : emailKey
              ? `email:${emailKey}`
              : `name:${String(row.name || `${row.last_name || ''}, ${row.first_name || ''} ${row.middle_name || ''}`)
                  .toLowerCase()
                  .trim()}`

      const key = `${submissionKey}|${roleKey}|${identityKey}`

      if (seen.has(key)) return false
      seen.add(key)
      return true
    })
}

// ----- Fetch Team Members -----
async function fetchTeamMembers(submissionIdOverride = null) {
  const submissionId = submissionIdOverride || proposalFormStore.submissionId
  const conceptId = proposalFormStore.formData?.step1?.concept_proposal

  try {
    const res = await axios.get(`/proponents/list/${submissionId}`, {
      params: { concept_id: conceptId },
    })

    const rows = Array.isArray(res.data)
      ? res.data
      : Array.isArray(res.data?.data)
        ? res.data.data
        : []

    // ✅ PROGRAM: merge proponents + publicTitles, then dedupe
    if (isProgram.value) {
      const fromPublicTitles = await buildTeamMembersFromPublicTitles(submissionId)
      teamMembers.value = mergeUniqueMembers([...rows, ...fromPublicTitles], submissionId)
      return
    }

    // ✅ PROJECT / NON-PROGRAM:
    // use fetched rows, but normalize role + dedupe
    if (rows.length > 0) {
      teamMembers.value = mergeUniqueMembers(rows, submissionId)
      return
    }

    // fallback to publicTitles
    const fallbackRows = await buildTeamMembersFromPublicTitles(submissionId)
    teamMembers.value = mergeUniqueMembers(fallbackRows, submissionId)

  } catch (error) {
    console.error('[S5] Failed to fetch team members:', error)

    const fallbackRows = await buildTeamMembersFromPublicTitles(submissionId)
    teamMembers.value = mergeUniqueMembers(fallbackRows, submissionId)
  }
}





async function autoSaveDefaultLeader() {
  const submission_id = proposalFormStore.submissionId
  if (!submission_id || !authUser.value) return

  const ud = authUserData.value
  const u = authUser.value

  const payload = {
    submission_id,
    first_name: u.first_name ?? '',
    middle_name: u.middle_name ?? '',
    last_name: u.last_name ?? '',
    suffix_name: u.suffix_name ?? '',
    gender: ud?.sex ?? null,
    expertise: ud?.expertise ?? '',
    email: u.email ?? '',
    landline: ud?.landline ?? '',
    mobile: ud?.contact_number ?? '',
    institution_id: ud?.institution_id ?? null,
    other_institution: ud?.institution_other ?? '',
    role_id: null, // <-- if you have a role_id for leader, set it here
    title_id: ud?.title_id ?? null,
    researcher_id: ud?.dost_researcher_id ?? null,
  }

  await axios.post('/proponents/save', payload)
  await fetchTeamMembers(submission_id)
}



// ----- Form -----
const teamForm = ref({
  dost_researcher_id: '',
  title: '',
  first_name: '',
  middle_name: '',
  last_name: '',
  suffix_name: '',
  sex: '',
  expertise: '',
  email: '',
  landline: '',
  mobile: '',
  institution_id: '',
  institution_other: '',
  role: '',
   
})

// ----- CRUD -----
function closeModal() {
  showAddTeamModal.value = false
}

async function addTeamMember() {
  if (
    !String(teamForm.value.dost_researcher_id || '').trim() ||
    !String(teamForm.value.first_name || '').trim() ||
    !String(teamForm.value.last_name || '').trim() ||
    !String(teamForm.value.email || '').trim() ||
    !teamForm.value.role ||
    !teamForm.value.title ||
    teamForm.value.sex === '' ||
    teamForm.value.sex === null ||
    teamForm.value.sex === undefined
  ) {
    Swal.fire({
      icon: 'warning',
      title: 'Missing required field(s)',
      text: 'Please fill in all required fields, including DOST Researcher ID.',
    })
    return
  }

  const submission_id = proposalFormStore.submissionId
  if (!submission_id) {
    alert('Submission ID is missing. Please go back to Step 1.')
    return
  }

  const payload = {
    submission_id,
    first_name: teamForm.value.first_name,
    middle_name: teamForm.value.middle_name,
    last_name: teamForm.value.last_name,
    suffix_name: teamForm.value.suffix_name,
    gender: teamForm.value.sex,
    expertise: teamForm.value.expertise,
    email: teamForm.value.email,
    landline: teamForm.value.landline,
    mobile: teamForm.value.mobile,
    institution_id: teamForm.value.institution_id?.agency_id ?? null,
    other_institution: teamForm.value.institution_other,
    role_id: teamForm.value.role?.role_id ?? null,
    title_id: teamForm.value.title?.value ?? null,
    researcher_id: teamForm.value.dost_researcher_id,
    proponent_id: teamForm.value.proponent_id ?? null,
      }

  const url = isEditing.value
    ? `/proponents/update/${editProponentId.value}`
    : '/proponents/save'

  try {
    await axios.post(url, payload)
    Swal.fire({
      icon: 'success',
      title: 'Team member saved successfully!',
      confirmButtonColor: '#3085d6',
    }).then(() => {
      closeModal()
      isEditing.value = false
      editProponentId.value = null
      fetchTeamMembers()
    })
  } catch (error) {
    console.error('[S5] Failed to save proponent:', error)
    Swal.fire('Error', 'Failed to save team member.', 'error')
  }
}

function openAddTeamModal() {
  // reset edit state
  isEditing.value = false
  editProponentId.value = null

  // clear all form fields
  teamForm.value = {
    dost_researcher_id: '',
    title: '',
    first_name: '',
    middle_name: '',
    last_name: '',
    suffix_name: '',
    sex: '',
    expertise: '',
    email: '',
    landline: '',
    mobile: '',
    institution_id: '',
    institution_other: '',
    role: '',
    
    proponent_id: null,
  }

  // open modal
  showAddTeamModal.value = true
}


function editTeamMember(member) {
  isEditing.value = true
  editProponentId.value = member.proponent_id

  // Match title by its name (string) if provided
  const matchedTitle =
    titles.value.find(t =>
      t.title?.toLowerCase() === (member.title?.toLowerCase() || '')
    ) || ''

  // Map gender text to dropdown numeric value
  let genderValue = ''
  if (member.gender === 'Male') genderValue = '1'
  else if (member.gender === 'Female') genderValue = '0'
  else genderValue = ''

  teamForm.value = {
    dost_researcher_id: member.dost_researcher_id || member.researcher_id || '',
    title: matchedTitle,
    first_name: member.first_name,
    middle_name: member.middle_name,
    last_name: member.last_name,
    suffix_name: member.suffix_name,
    sex: genderValue,
    expertise: member.expertise,
    email: member.email,
    landline: member.landline,
    mobile: member.mobile,
    institution_id: agencies.value.find(a => a.agency_id === member.institution_id) || '',
    institution_other: member.other_institution,
    role: proponentRoles.value.find(r => r.role_id === member.role_id) || '',
    proponent_id: member.proponent_id,
  }

  showAddTeamModal.value = true
}


async function deleteTeamMember(proponentId) {
  const confirm = await Swal.fire({
    title: 'Are you sure?',
    text: 'This will permanently delete the team member.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!',
  })
  if (!confirm.isConfirmed) return

  try {
    await axios.delete(`/proponents/delete/${proponentId}`)
    await fetchTeamMembers()
    Swal.fire('Deleted!', 'Team member has been removed.', 'success')
  } catch (error) {
    console.error('[S5] Failed to delete proponent:', error)
    Swal.fire('Error', 'Failed to delete team member.', 'error')
  }
}

// ----- Navigation -----
function handleNext() {
  emit('next')
}
function handlePrev() {
  emit('prev')
}

const submissionLookup = computed(() => {
  const map = {}

  ;(publicTitles.value || []).forEach((row) => {
    const id = Number(row.submission_id)
    map[id] = {
      title: row.public_title || '—',
      user_name: row.user_name || '—',
      user_email: row.user_email || '—',
    }
  })

  return map
})

function getLinkedSubmissionId(member) {
  // ✅ use whichever is present in your team row
  return Number(member.submission_id || member.linked_submission_id || 0)
}

function getLinkedTitle(member) {
  const id = Number(member.submission_id || member.linked_submission_id || 0)
  if (!id) return '—'
  return submissionLookup.value[id]?.title || '—'
}

function getLinkedLeader(member) {
  // --- 1) Concept phase (existing behavior) ---
  const linkedId = Number(member.submission_id || member.linked_submission_id || 0)
  if (linkedId && submissionLookup.value[linkedId]) {
    return submissionLookup.value[linkedId].user_name || '—'
  }

  // --- 2) Fullblown fallback ---
  const rootSubmissionId = Number(proposalFormStore.submissionId || 0)
  const memberUserId = Number(member.user_id || 0)

  if (member.role_title === 'Program Leader') {
    return submissionLookup.value[rootSubmissionId]?.user_name || '—'
  }

  if (memberUserId) {
    const match = (publicTitles.value || []).find(r =>
      Number(r.user_id) === memberUserId &&
      Number(r.reference_id) === rootSubmissionId
    )
    if (match?.user_name) return match.user_name
  }

  // email fallback
  const email = (member.email || '').toLowerCase().trim()
  if (email) {
    const match = (publicTitles.value || []).find(r =>
      (r.user_email || '').toLowerCase().trim() === email &&
      Number(r.reference_id) === rootSubmissionId
    )
    if (match?.user_name) return match.user_name
  }

  return '—'
}



const displayedMembers = computed(() => {
  const rows = Array.isArray(teamMembers.value) ? teamMembers.value : []

  return [...rows].sort((a, b) => {
    if (a.role_title === 'Program Leader' && b.role_title !== 'Program Leader') return -1
    if (a.role_title !== 'Program Leader' && b.role_title === 'Program Leader') return 1
    return 0
  })
})

// ✅ Rehydrate team members whenever submissionId becomes available or changes
watch(
  () => proposalFormStore.submissionId,
  async (newId) => {
    if (newId) {
      //console.log('[S5] Rehydrating team members for submission:', newId)
      await fetchTeamMembers(newId)
    }
  },
  { immediate: true }
)

function normalizeRoleFromPublicTitleRow(row, rootSubmissionId) {
  // Root row = Program/Project Leader depending on proposal type
  if (Number(row.submission_id) === Number(rootSubmissionId) || Number(row.reference_id) === 0) {
    return leaderLabel.value
  }
  // Child rows = Project Leader (component / project submissions)
  return 'Project Leader'
}

async function buildTeamMembersFromPublicTitles(submissionId) {
  // Ensure publicTitles is available (in case watcher triggers early)
  if (!Array.isArray(publicTitles.value) || publicTitles.value.length === 0) {
    const res = await axios.get('/submissions/public-titles', {
      params: { submission_id: submissionId },
      headers: { Accept: 'application/json' },
    })
    publicTitles.value = Array.isArray(res.data) ? res.data : []
  }

  const rootId = Number(submissionId)

  // Convert each public title row into a "member row"
  const members = (publicTitles.value || []).map((row) => {
    const roleTitle = normalizeRoleFromPublicTitleRow(row, rootId)

    const resolvedResearcherId = cleanIdentityValue(
      row.researcher_id ??
      row.dost_researcher_id ??
      row.user_researcher_id ??
      row.user_data?.dost_researcher_id ??
      ''
    )

    return {
      proponent_id: null,
      user_id: row.user_id ?? null,

      // ✅ do not force null
      researcher_id: resolvedResearcherId,
      dost_researcher_id: resolvedResearcherId,

      // display
      name: row.user_name || '—',
      email: row.user_email || '—',
      expertise: row.expertise || '—',

      role_title: roleTitle,

      submission_id: Number(row.submission_id) || null,
      linked_submission_id: null,

      first_name: row.first_name || '',
      middle_name: row.middle_name || '',
      last_name: row.last_name || '',
      suffix_name: row.suffix_name || '',
    }
  })

  // If API returned nothing, fallback to auth leader (your existing behavior)
  if (members.length === 0) {
    const leader = buildDefaultLeaderFromAuth(submissionId)
    return leader ? [leader] : []
  }

  return members
}
function cleanIdentityValue(value) {
  const raw = String(value ?? '').trim()
  const normalized = raw.toLowerCase()

  if (
    !raw ||
    ['n/a', 'na', 'null', 'undefined', '-'].includes(normalized)
  ) {
    return ''
  }

  return raw
}

</script>



<template>
  <div>
    <h2 class="text-lg font-bold mb-2">Step 5: Team Members</h2>
    <hr class="mb-4" />

    <!-- Team Members Table -->
    <div>
      <div class="flex justify-between items-center mb-2">
        <span class="font-semibold text-blue-00">Added Team Members</span>
        <AddnewButton type="button" @click="openAddTeamModal">Add a New Project Team</AddnewButton>

      </div>

      <!-- Instruction -->
      <div class="bg-yellow-100 text-yellow-800 text-sm p-3 rounded mb-3 border border-yellow-300">
        <strong>Instruction:</strong> Please review the listed team members before proceeding to the next step. If Project Leader is not found in the drop-down list, He/She needs to register in the system.
      </div>

      <table class="w-full border shadow-md">
        <thead>
          <tr class="bg-blue-300 text-black-800 text-sm text-left">
            <th class="py-2 px-4">NAME</th>
            <th class="py-2 px-4">CONTACT DETAILS</th>
            <th class="py-2 px-4">EXPERTISE</th>
            <th class="py-2 px-4">ROLE</th>
            <th class="py-2 px-4">PROPOSAL TITLE</th>
            <th class="py-2 px-4">ACTION</th>
          </tr>
        </thead>

        <tbody v-if="ready">
          <tr
            v-for="(member, idx) in displayedMembers"
            :key="member.proponent_id || `member-${idx}`"
            class="text-sm border-t"
          >
            <td class="py-2 px-4">
              {{ member.name || `${member.last_name}, ${member.first_name} ${member.middle_name}` }}
            </td>
            <td class="py-2 px-4">{{ member.email }}</td>
            <td class="py-2 px-4">{{ member.expertise }}</td>
            <td class="py-2 px-4">{{ member.role_title }}</td>
            <td class="py-2 px-4 max-w-[400px] break-words">
              <div class="leading-snug">
                <div class="font-medium text-gray-900">
                  {{ getLinkedTitle(member) }}
                </div>
              </div>
            </td>


            <td class="py-2 px-4 flex gap-2">
              <template v-if="member.role_title !== 'Program Leader'">
                <button @click="editTeamMember(member)" class="text-blue-600 hover:underline">Edit</button>
                <button @click="deleteTeamMember(member.proponent_id)" class="text-red-600 hover:underline">Delete</button>
              </template>
              <template v-else>
                <span class="italic text-gray-400">—</span>
              </template>
            </td>
          </tr>
        </tbody>

        <tbody v-else>
          <tr>
            <td colspan="6" class="text-center text-gray-400 py-4">
              Loading team members...
            </td>
          </tr>
        </tbody>
      </table>
    </div>


    <!-- Modal -->
    <div v-if="showAddTeamModal" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50">
      <div class="bg-white p-6 rounded shadow-lg max-w-4xl w-full overflow-y-auto max-h-[90vh]">
        <h3 class="text-lg font-bold mb-4">Add Project Team</h3>

        <!-- Note -->
        <div class="bg-blue-100 p-3 text-sm rounded mb-4">
          <p class="font-bold">Note</p>
          <ul class="list-disc ml-5 text-xs">
            <li>Each field marked with an Asterisk (*) is required.</li>
            <li>Hover your mouse over field names to see definitions.</li>
            <li>DO NOT directly copy and paste images.</li>
          </ul>
        </div>

        <!-- Form Grid -->
        <div class="grid grid-cols-12 gap-4 text-sm">

         <label class="col-span-3 text-right pt-2">DOST Researcher ID<span class="text-red-500">*</span>:</label>
          <input
            v-model="teamForm.dost_researcher_id"
            class="col-span-9 form-input border rounded p-2"
            type="text"
            required
          />

          <label class="col-span-3 text-right pt-2">Title<span class="text-red-500">*</span>:</label>
          <div class="col-span-9">
            <Multiselect
              v-model="teamForm.title"
              :options="titles"
              label="title"
              track-by="value"
              placeholder="Select Title"
              class="w-full"
            />
          </div>

          <label class="col-span-3 text-right pt-2">First Name<span class="text-red-500">*</span>:</label>
          <input v-model="teamForm.first_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Middle Name:</label>
          <input v-model="teamForm.middle_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Last Name<span class="text-red-500">*</span>:</label>
          <input v-model="teamForm.last_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Suffix Name:</label>
          <input v-model="teamForm.suffix_name" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Sex<span class="text-red-500">*</span>:</label>
          <select v-model="teamForm.sex" class="col-span-9 form-select border rounded p-2">
            <option value="">Select Sex</option>
            <option value="1">Male</option>
            <option value="0">Female</option>
          </select>

          <label class="col-span-3 text-right pt-2">Expertise<span class="text-red-500">*</span>:</label>
          <textarea v-model="teamForm.expertise" class="col-span-9 form-textarea border rounded p-2"></textarea>

          <label class="col-span-3 text-right pt-2">Email Address<span class="text-red-500">*</span>:</label>
          <input v-model="teamForm.email" class="col-span-9 form-input border rounded p-2" type="email" />

          <label class="col-span-3 text-right pt-2">Landline:</label>
          <input v-model="teamForm.landline" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Mobile (+63):</label>
          <input
            v-model="teamForm.mobile"
            class="col-span-9 form-input border rounded p-2"
            type="tel"
            pattern="[0-9]{10}"
            maxlength="10"
            placeholder="9123456789"
          />

          <!-- Note Block -->
          <div class="col-span-12 bg-blue-100 text-xs p-3 rounded my-2">
            <strong>Note:</strong> If you are unable to find your Primary Institutional Affiliation, select "Other Agency" and type it manually.
          </div>

          <label class="col-span-3 text-right pt-2">Primary Institutional Affiliation<span class="text-red-500">*</span>:</label>
          <div class="col-span-9">
            <Multiselect
              v-model="teamForm.institution_id"
              :options="agencies"
              placeholder="Select Primary Institutional Affiliation"
              label="title"
              track-by="agency_id"
              class="w-full"
            />
          </div>

          <label class="col-span-3 text-right pt-2">Other Institutional Affiliation:</label>
          <input v-model="teamForm.institution_other" class="col-span-9 form-input border rounded p-2" type="text" />

          <label class="col-span-3 text-right pt-2">Role<span class="text-red-500">*</span>:</label>
          <div class="col-span-9">
            <Multiselect
              v-model="teamForm.role"
              :options="proponentRoles"
              label="title"
              track-by="role_id"
              placeholder="Select Role"
              class="w-full"
            />
          </div>
        </div>

        <!-- Footer buttons -->
        <div class="flex justify-end space-x-2 mt-6">
          <button type="button" @click="closeModal" class="px-4 py-2 bg-gray-300 rounded">Cancel</button>
          <button type="button" @click="addTeamMember" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Add Project Team</button>
        </div>
      </div>
    </div>


    <!-- Navigation Buttons -->
    <div class="mt-6 flex justify-between items-center">
      <button
        @click="handlePrev"
        type="button"
        class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700"
      >
        ← Back
      </button>

      <a href="/dashboard" class="px-4 py-2 border rounded">Cancel</a>

      <button
        type="submit"
        @click="handleNext"
        class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700"
      >
        Next →
      </button>

    </div>

  </div>
</template>
