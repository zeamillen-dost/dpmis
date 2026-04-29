<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { storeToRefs } from 'pinia'
import axios from 'axios'
import Swal from 'sweetalert2'
import AlertBox from '@/Components/AlertBox.vue'
import { useProposalFormStore } from '@/stores/proposalFormStore'

const proposalFormStore = useProposalFormStore()
const { libraries, endorsedConceptOptions } = storeToRefs(proposalFormStore)
const emit = defineEmits(['next'])

const cfpList = computed(() => libraries.value.cfp || [])
const formRef = ref(null)
const saving = ref(false)

// ✅ warning message for Regular Call restriction
const regularCallWarning = ref('')

// ✅ conversion-related
const componentRows = ref([])
const isCheckingConversion = ref(false)
const ENDORSED_STATUS = 53
const NOT_ENDORSED_STATUS = 54

const localData = computed({
  get: () => proposalFormStore.formData.step1,
  set: (val) => proposalFormStore.updateStep('step1', val)
})

function clearConceptDrivenFields() {
  localData.value.proposal_type = ''
  localData.value.call_proposal_id = ''
  localData.value.proposal_classification = ''
  localData.value.current_status = null
}

function syncSelectedConceptToStep1() {
  const wrapper = proposalFormStore.selectedConcept
  const concept = wrapper?.concept
  if (!concept) return

  proposalFormStore.updateStep('step1', {
    concept_proposal: concept.concept_id ?? '',
    call_proposal_id: concept.call_proposal_id ?? '',
    proposal_type: proposalFormStore.submissionId
      ? (localData.value.proposal_type ?? concept.proposal_type ?? '')
      : (concept.proposal_type ?? ''),
    proposal_classification: concept.proposal_classification ?? '',
    current_status: concept.current_status ?? null,
  })
}

watch(
  () => localData.value.concept_proposal,
  (id) => {
    if (!id) return

    // ✅ do not overwrite converted proposal_type on existing submission
    if (proposalFormStore.submissionId) return

    const concept = proposalFormStore.selectedConcept?.concept
    if (concept?.proposal_type) {
      localData.value.proposal_type = concept.proposal_type
    }
  }
)
// ✅ Regular calls that should behave like Solicited/Directed flow
// Add more codes here if needed in the future.
const DIRECT_FLOW_REGULAR_CALL_CODES = ['MECO-TECO']
const REGULAR_FLOW_SOLICITED_CALL_IDS = [467, 466]
const REGULAR_FLOW_SOLICITED_CALL_CODES = ['MES', 'AMPD']

function normalizeText(value) {
  return String(value ?? '').trim().toUpperCase()
}

function isDirectFlowRegularCall(cfp) {
  if (!cfp) return false

  const cls = Number(cfp.cfp_classification)
  const code = normalizeText(cfp.code)
  const title = normalizeText(cfp.title)

  return (
    cls === 1 &&
    DIRECT_FLOW_REGULAR_CALL_CODES.some(keyword => {
      const key = normalizeText(keyword)

      return (
        code === key ||
        title.includes(key)
      )
    })
  )
}

function isRegularFlowSolicitedCall(cfp) {
  if (!cfp) return false

  const id = Number(cfp.call_proposal_id)
  const cls = Number(cfp.cfp_classification)
  const code = normalizeText(cfp.code)
  const title = normalizeText(cfp.title)

  return (
    [2, 3].includes(cls) &&
    (
      REGULAR_FLOW_SOLICITED_CALL_IDS.includes(id) ||
      REGULAR_FLOW_SOLICITED_CALL_CODES.some(keyword => {
        const key = normalizeText(keyword)

        return (
          code === key ||
          title.includes(key)
        )
      })
    )
  )
}


function requiresConceptProposal(cfp) {
  if (!cfp) return false

  return (
    (
      Number(cfp.cfp_classification) === 1 &&
      !isDirectFlowRegularCall(cfp)
    ) ||
    isRegularFlowSolicitedCall(cfp)
  )
}

function isSolicitedDirectedFlow(cfp) {
  if (!cfp) return false

  const cls = Number(cfp.cfp_classification)

  return (
    ([2, 3].includes(cls) && !isRegularFlowSolicitedCall(cfp)) ||
    isDirectFlowRegularCall(cfp)
  )
}

// ✅ helpers for CFP rule
const hasConcept = computed(() => {
  const v = localData.value.concept_proposal
  return v !== null && v !== undefined && String(v).trim() !== ''
})

const filteredCfpList = computed(() => {
  const list = cfpList.value || []

  // ✅ With endorsed concept:
  // show true Regular Calls + special Solicited calls that should behave like Regular.
  // Exclude MECO-TECO because it behaves like Solicited/Directed.
  if (hasConcept.value) {
    return list.filter(c =>
      (
        Number(c.cfp_classification) === 1 &&
        !isDirectFlowRegularCall(c)
      ) ||
      isRegularFlowSolicitedCall(c)
    )
  }

  // ✅ Without concept:
  // show Solicited/Directed calls + MECO-TECO,
  // but exclude MES and AMPD because they require Concept Proposal.
  return list.filter(c => isSolicitedDirectedFlow(c))
})

const selectedCFP = computed(() => {
  const id = localData.value.call_proposal_id
  if (!id) return null
  return cfpList.value.find(c => String(c.call_proposal_id) === String(id)) || null
})

const isConceptRequiredRegularCallSelected = computed(() => {
  return selectedCFP.value && requiresConceptProposal(selectedCFP.value)
})

const conceptSelectModel = ref('')

// ✅ program/project helpers for conversion
const isProgramProposalType = computed(() => {
  return [1, 3, 5].includes(Number(localData.value.proposal_type || 0))
})

function extractRows(payload) {
  if (Array.isArray(payload)) return payload
  if (payload?.rows && Array.isArray(payload.rows)) return payload.rows
  if (payload?.components && Array.isArray(payload.components)) return payload.components
  if (payload?.data && Array.isArray(payload.data)) return payload.data
  return []
}

const totalComponentCount = computed(() => componentRows.value.length)

const programCurrentStatus = computed(() => {
  return Number(
    proposalFormStore.selectedConcept?.concept?.current_status ??
    localData.value.current_status ??
    0
  )
})

const hasNotEndorsedProgram = computed(() => {
  return programCurrentStatus.value === NOT_ENDORSED_STATUS
})

const hasNotEndorsedComponent = computed(() => {
  return componentRows.value.some(
    (row) => Number(row?.current_status) === NOT_ENDORSED_STATUS
  )
})

const endorsedComponentRows = computed(() =>
  componentRows.value.filter(
    (row) => Number(row?.current_status) === ENDORSED_STATUS
  )
)

const remainingEndorsedComponent = computed(() => {
  return endorsedComponentRows.value[0] ?? null
})

/*
  ✅ DISPLAY RULE:
  show the button if:
  - selected proposal is a Program
  - and either the Program is Not Endorsed
  - or at least one Component is Not Endorsed
*/
const shouldOfferConvertToProject = computed(() => {
  return (
    isProgramProposalType.value &&
    (hasNotEndorsedProgram.value || hasNotEndorsedComponent.value)
  )
})

/*
  ✅ ACTUAL CONVERSION RULE:
  keep strict guard so invalid request is not sent
*/
const canActuallyConvertToProject = computed(() => {
  return (
    isProgramProposalType.value &&
    (hasNotEndorsedProgram.value || hasNotEndorsedComponent.value)
  )
})

async function hydrateStep1FromSubmission() {
  const subId = proposalFormStore.submissionId
  if (!subId) return

  try {
    const { data } = await axios.get(`/submissions/${subId}/step3`)
    const submission = data?.submission || {}

    if (submission?.proposal_type != null) {
      localData.value.proposal_type = String(submission.proposal_type)
    }

    if (submission?.concept_id != null && !localData.value.concept_proposal) {
      localData.value.concept_proposal = String(submission.concept_id)
    }
  } catch (e) {
    console.error('❌ Failed to hydrate Step 1 from submission', e)
  }
}

async function fetchComponentRowsForConversion() {
  const subId = proposalFormStore.submissionId
  const conceptId =
    localData.value.concept_proposal ||
    proposalFormStore.selectedConcept?.concept?.concept_id

  if (!isProgramProposalType.value) {
    componentRows.value = []
    return
  }

  try {
    isCheckingConversion.value = true

    let data = null

    if (subId) {
      ({ data } = await axios.get(`/submissions/${subId}/components`))
    } else if (conceptId) {
      ({ data } = await axios.get(`/concepts/${conceptId}/components`))
    } else {
      componentRows.value = []
      return
    }

    componentRows.value = extractRows(data)

    // console.log('componentRows:', componentRows.value)
    // console.log('programCurrentStatus:', programCurrentStatus.value)
    // console.log('hasNotEndorsedProgram:', hasNotEndorsedProgram.value)
    // console.log('hasNotEndorsedComponent:', hasNotEndorsedComponent.value)
    // console.log('endorsedComponentRows:', endorsedComponentRows.value)
    // console.log('shouldOfferConvertToProject:', shouldOfferConvertToProject.value)
    // console.log('canActuallyConvertToProject:', canActuallyConvertToProject.value)
  } catch (e) {
    console.error('❌ Failed to fetch components for conversion check', e)
    componentRows.value = []
  } finally {
    isCheckingConversion.value = false
  }
}

function mapProgramToProjectType(type) {
  const n = Number(type)
  if (n === 1) return 2
  if (n === 3) return 4
  if (n === 5) return 6
  return n
}

async function convertProgramToProjectFromStep1() {
  const keptRow = remainingEndorsedComponent.value ?? componentRows.value[0] ?? null

  if (!canActuallyConvertToProject.value) {
    Swal.fire({
      icon: 'warning',
      title: 'Conversion not allowed yet',
      text: 'This Program is not eligible for conversion.'
    })
    return
  }

  const result = await Swal.fire({
    icon: 'warning',
    title: 'Convert Program to Project?',
    html: `
      <div style="text-align:left">
        <p>This Program or one of its Component Projects has a <strong>Not Endorsed</strong> status.</p>
        <p>The system will convert the main Program into a <strong>Project</strong> using the same parent submission.</p>
        <p>You will then continue to <strong>Step 2</strong>.</p>
      </div>
    `,
    showCancelButton: true,
    confirmButtonText: 'Convert and Continue',
    cancelButtonText: 'Cancel',
    reverseButtons: true
  })

  if (!result.isConfirmed) return

  try {
    let parentSubmissionId = proposalFormStore.submissionId

    // ✅ create parent submission first if it does not exist yet
    if (!parentSubmissionId) {
      parentSubmissionId = await proposalFormStore.createSubmission()
}

    // ✅ save Step 1 using the NEW submission_id
    await proposalFormStore.saveStep(1, 'step1')

    // optional debug
    console.log('Using parentSubmissionId for conversion:', parentSubmissionId)

  const { data } = await axios.post(
    `/submissions/${parentSubmissionId}/convert-to-project`,
    {
      kept_component_submission_id: keptRow?.submission_id ?? null,
      kept_component_concept_id: keptRow?.concept_id ?? null,
    }
  )

    const newProposalType =
      Number(data?.proposal_type) ||
      mapProgramToProjectType(localData.value.proposal_type)

    proposalFormStore.updateStep('step1', {
      ...proposalFormStore.formData.step1,
      proposal_type: String(newProposalType),
    })

    Swal.fire({
      icon: 'success',
      title: 'Converted to Project',
      text: 'The main submission was converted successfully. You will now proceed to Step 2.'
    })

    emit('next')
  } catch (error) {
    console.error('[convertProgramToProjectFromStep1] Error:', error)

    Swal.fire({
      icon: 'error',
      title: 'Conversion failed',
      text:
        error?.response?.data?.message ||
        error?.message ||
        'Unable to convert the Program into a Project.'
    })
  }
}

// 🔹 MAIN LOAD
onMounted(async () => {
  try {
    if (proposalFormStore.submissionId) {
      await hydrateStep1FromSubmission()
    }

    await proposalFormStore.fetchEndorsedConcepts(proposalFormStore.submissionId)
    await nextTick()

    const savedConceptId = localData.value.concept_proposal

    if (savedConceptId) {
      conceptSelectModel.value = String(savedConceptId)
      proposalFormStore.chooseConceptById(savedConceptId)
      syncSelectedConceptToStep1()
    } else {
      conceptSelectModel.value = ''
    }

    await fetchComponentRowsForConversion()
  } catch (e) {
    console.error('❌ Failed to load Step 1 data', e)
  }
})

const showEndorsedConceptHint = computed(() => {
  return (filteredConceptOptions.value?.length || 0) > 0 && !hasConcept.value
})

// 🔹 WATCH: Concept Proposal select
watch(
  () => localData.value.concept_proposal,
  async () => {
    const selected = selectedCFP.value

    if (!hasConcept.value && selected && requiresConceptProposal(selected)) {
      localData.value.call_proposal_id = ''
      regularCallWarning.value = 'Regular Call requires a Concept Proposal.'
      await fetchComponentRowsForConversion()
      return
    }

    await fetchComponentRowsForConversion()
  }
)

watch(
  () => conceptSelectModel.value,
  (id) => {
    regularCallWarning.value = ''

    if (!id) {
      proposalFormStore.selectedConcept = null
      localData.value.concept_proposal = ''
      clearConceptDrivenFields()
      componentRows.value = []
      return
    }

    localData.value.concept_proposal = id
    proposalFormStore.chooseConceptById(id)
    syncSelectedConceptToStep1()
  }
)

watch(
  () => proposalFormStore.submissionId,
  async (id) => {
    if (!id) return
    await hydrateStep1FromSubmission()
    await fetchComponentRowsForConversion()
  }
)

watch(
  () => localData.value.proposal_type,
  async () => {
    await fetchComponentRowsForConversion()
  }
)

async function handleNext() {
  regularCallWarning.value = ''

  const selected = selectedCFP.value

  if (!hasConcept.value && selected && requiresConceptProposal(selected)) {
    regularCallWarning.value = 'You cannot proceed: Regular Call requires a Concept Proposal.'
    return
  }

  if (!formRef.value.checkValidity()) {
    return formRef.value.reportValidity()
  }

  saving.value = true

  try {
    if (!proposalFormStore.submissionId) {
      await proposalFormStore.createSubmission()
      await fetchComponentRowsForConversion()
    } else {
      await proposalFormStore.saveStep(1, 'step1')
      await fetchComponentRowsForConversion()
    }

    emit('next')
  } finally {
    saving.value = false
  }
}

const filteredConceptOptions = computed(() => endorsedConceptOptions.value)
watch(filteredConceptOptions, () => {})

watch([hasConcept, () => localData.value.call_proposal_id], () => {
  const currentId = localData.value.call_proposal_id
  if (!currentId) return

  const stillValid = filteredCfpList.value.some(
    c => String(c.call_proposal_id) === String(currentId)
  )

  if (!stillValid) {
    localData.value.call_proposal_id = ''
  }
})

const lockProposalType = computed(() => hasConcept.value)
</script>

<template>
  <div>
    <h2 class="text-lg font-bold mb-2">Step 1: Introduction</h2>
    <hr />
    <h2 class="text-lg text-blue-700 font-bold mb-2">DOST- Grants-In-Aid</h2>

    <div class="mb-4 ml-6 text-sm text-justify">
      <p>
        The Department of Science and Technology (DOST) through its Grants-In-Aid (GIA) Program aims to harness the
        country’s scientific and technological capabilities to spur and attain sustainable economic growth and
        development. Through the funding of relevant science and technology (S&T) undertakings, the GIA program aims to
        contribute to productivity improvement and quality of life of Filipinos by generating and promoting appropriate
        technologies. Likewise, it seeks to strengthen the participation of various S&T sectors particularly in research
        and development (R&D), promotion, technology transfer and utilization, human resources development, information
        dissemination, advocacy, and linkages.
      </p>
      <p>
        The GIA program provides grants for the implementation of programs/projects identified in the current DOST
        priorities and thrusts and supports S&T activities classified in the General Appropriations Act (GAA).
      </p>
      <p class="text-center text-lg">
        <span class="text-red-500 font-bold"><strong>LINK TO STEP BY STEP PROPOSAL SUBMISSION GUIDE : </strong></span>
        <a href="https://bit.ly/DPMISGuide"> https://bit.ly/DPMISGuide </a>
      </p>
    </div>

    <div class="mb-2">
      <h2 class="text-lg text-blue-700 font-bold">Call for Proposal</h2>
      <hr />
    </div>

    <AlertBox type="info" margin="mx-12 mb-2">
      <h2 class="text-lg font-semibold">Note:</h2>
      <p>
        Please select the correct "Call for Proposal" in this field. Any proposal submitted in the wrong call will be
        automatically <strong>DISAPPROVED</strong>. Note that a specific time period for submission is allocated per
        call.
      </p>
    </AlertBox>

    <AlertBox v-if="regularCallWarning" type="warning" margin="mx-12 mb-2">
      <p class="font-semibold">{{ regularCallWarning }}</p>
    </AlertBox>

    <form ref="formRef" @submit.prevent="handleNext">
      <div class="mx-12 border border-black p-4">
        <!-- Concept Proposal -->
        <div class="grid grid-cols-12 gap-4 mb-1 items-center">
          <label class="col-span-3 block font-bold text-right">Concept Proposal: </label>

          <select
            v-model="conceptSelectModel"
            id="concept"
            name="concept"
            class="col-span-9 w-full border px-3 py-2"
            :disabled="!!proposalFormStore.submissionId"
          >
            <option value="">N/A</option>
            <option v-for="opt in filteredConceptOptions" :key="opt.value" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
        </div>

        <p v-if="showEndorsedConceptHint" class="ml-[25%] text-xs text-red-600 mb-2">
          If you have an <b>Endorsed Concept Proposal</b>, please select it from this dropdown. Otherwise, leave this field as “N/A”.
        </p>

        <!-- Call for Proposal -->
        <div class="grid grid-cols-12 gap-4 mb-2 items-center">
          <label class="col-span-3 block font-bold text-right">
            Call for Proposal: <span class="text-red-500">*</span>
          </label>

          <select
            v-model="localData.call_proposal_id"
            id="call_proposal_id"
            name="call_proposal_id"
            class="col-span-9 w-full border px-3 py-2"
            required
          >
            <option value="">Select</option>
            <option
              v-for="cfp in filteredCfpList"
              :key="cfp.call_proposal_id"
              :value="cfp.call_proposal_id"
            >
              {{ cfp.title }}
            </option>
          </select>
        </div>

        <!-- Type of Proposal -->
        <div class="grid grid-cols-12 gap-4 mb-2 items-center">
          <label class="col-span-3 block font-bold text-right">
            Type of Proposal: <span class="text-red-500">*</span>
          </label>

          <select
            v-model="localData.proposal_type"
            id="proposal_type"
            name="proposal_type"
            class="col-span-9 w-full border px-3 py-2"
            required
            :disabled="lockProposalType"
            :class="lockProposalType ? 'bg-gray-100 cursor-not-allowed' : ''"
          >
            <optgroup label="R&D">
              <option value="1">R&D Program (Minimum of 2 component projects required)</option>
              <option value="2">R&D Project</option>
            </optgroup>
            <optgroup label="Non-R&D">
              <option value="3">Non-R&D Program (Minimum of 2 component projects required)</option>
              <option value="4">Non-R&D Project</option>
            </optgroup>
            <optgroup label="Startup R&D">
              <option value="5">Startup R&D Program (Minimum of 2 component projects required)</option>
              <option value="6">Startup R&D Project</option>
            </optgroup>
            <optgroup label="TECHNICOM">
              <option value="7">TECHNICOM R&D Project</option>
            </optgroup>
          </select>
        </div>

        <!-- ✅ conversion warning must be OUTSIDE the Type row -->
        <div
          v-if="shouldOfferConvertToProject"
          class="ml-[25%] mb-4 rounded border border-orange-300 bg-orange-50 p-4"
        >
          <div class="font-semibold text-orange-700 mb-2">
            ⚠ This Program or one of its Component Projects has a Not Endorsed status.
          </div>

          <p class="text-sm text-gray-700 mb-3">
            You may convert this submission into a <strong>Project</strong> using the same main submission record.
          </p>

          <button
            type="button"
            @click="convertProgramToProjectFromStep1"
            class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-700"
          >
            Convert to Project and Continue to Step 2
          </button>
        </div>

        <!-- Proposal Classification -->
        <div class="grid grid-cols-12 gap-4 mb-2 items-center">
          <label class="col-span-3 block font-bold text-right">
            Proposal Classification: <span class="text-red-500">*</span>
          </label>

          <select
            v-model="localData.proposal_classification"
            id="proposal_classification"
            name="proposal_classification"
            class="col-span-9 w-full border px-3 py-2"
            required
          >
            <option value="">Select</option>
            <option value="1">New proposal</option>
            <option value="2">Resubmitted proposal</option>
            <option value="3">Directed proposal</option>
          </select>
        </div>
      </div>

      <div class="mt-6 flex justify-between">
        <a href="/dashboard" class="px-4 py-2 border rounded">
          Cancel
        </a>
        <button
          type="submit"
          :disabled="saving"
          class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700"
        >
          <span v-if="saving">Saving...</span>
          <span v-else>Save and Next →</span>
        </button>
      </div>
    </form>
  </div>
</template>