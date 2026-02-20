<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { storeToRefs } from 'pinia'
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

const localData = computed({
  get: () => proposalFormStore.formData.step1,
  set: (val) => proposalFormStore.updateStep('step1', val)
})

function clearConceptDrivenFields() {
  localData.value.proposal_type = ''
  localData.value.call_proposal_id = ''
  localData.value.proposal_classification = ''
}

function syncSelectedConceptToStep1() {
  const wrapper = proposalFormStore.selectedConcept
  const concept = wrapper?.concept
  if (!concept) return

  proposalFormStore.updateStep('step1', {
    concept_proposal: concept.concept_id ?? '',
    call_proposal_id: concept.call_proposal_id ?? '',
    proposal_type: concept.proposal_type ?? '',
    proposal_classification: concept.proposal_classification ?? ''
  })
}

watch(
  () => localData.value.concept_proposal,
  (id) => {
    if (!id) return
    const concept = proposalFormStore.selectedConcept?.concept
    if (concept?.proposal_type) {
      localData.value.proposal_type = concept.proposal_type
    }
  }
)

// ✅ helpers for CFP rule

const hasConcept = computed(() => {
  const v = localData.value.concept_proposal
  return v !== null && v !== undefined && String(v).trim() !== ''
})

const filteredCfpList = computed(() => {
  const list = cfpList.value || []

  // with concept -> ONLY Regular (1)
  if (hasConcept.value) {
    return list.filter(c => Number(c.cfp_classification) === 1)
  }

  // no concept -> ONLY Solicited/Directed (2/3)
  return list.filter(c => [2, 3].includes(Number(c.cfp_classification)))
})


const selectedCFP = computed(() => {
  const id = localData.value.call_proposal_id
  if (!id) return null
  return cfpList.value.find(c => String(c.call_proposal_id) === String(id)) || null
})

const isRegularCallSelected = computed(() => {
  return selectedCFP.value && Number(selectedCFP.value.cfp_classification) === 1
})

const conceptSelectModel = ref('')       // what the dropdown shows

// 🔹 MAIN LOAD
onMounted(async () => {
  try {
    await proposalFormStore.fetchEndorsedConcepts(proposalFormStore.submissionId)
    await nextTick()

    const savedConceptId = localData.value.concept_proposal

    if (savedConceptId) {
      // show the saved concept in the dropdown
      conceptSelectModel.value = String(savedConceptId)
      proposalFormStore.chooseConceptById(savedConceptId)
      syncSelectedConceptToStep1()
    } else {
      // default to N/A
      conceptSelectModel.value = ''
    }
  } catch (e) {
    console.error('❌ Failed to fetch endorsed concepts', e)
  }
})

const showEndorsedConceptHint = computed(() => {
  // show hint if there are endorsed concepts available but user is still N/A
  return (filteredConceptOptions.value?.length || 0) > 0 && !hasConcept.value
})


// 🔹 WATCH: Concept Proposal select
watch(
  () => localData.value.concept_proposal,
  () => {
    const selected = cfpList.value.find(
      c => String(c.call_proposal_id) === String(localData.value.call_proposal_id)
    )

    const cls = selected ? parseInt(String(selected.cfp_classification).trim(), 10) : null

    if (!hasConcept.value && cls === 1) {
      localData.value.call_proposal_id = ''
      regularCallWarning.value = 'Regular Call requires a Concept Proposal.'
    }
  }
)


watch(
  () => conceptSelectModel.value,
  (id) => {
    regularCallWarning.value = ''

    // user picked placeholder
    if (!id) {
      proposalFormStore.selectedConcept = null
      localData.value.concept_proposal = ''
      clearConceptDrivenFields()
      return
    }

    // user selected a concept
    localData.value.concept_proposal = id
    proposalFormStore.chooseConceptById(id)
    syncSelectedConceptToStep1()
  }
)


async function handleNext() {
  // ✅ Hard block before validity checks / saving
  if (!hasConcept.value && isRegularCallSelected.value) {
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
    } else {
      await proposalFormStore.saveStep(1, 'step1')
    }
    emit('next')
  } finally {
    saving.value = false
  }
}

const filteredConceptOptions = computed(() => endorsedConceptOptions.value)
watch(filteredConceptOptions, (opts) => {
  //console.log('[DEBUG] Concept options loaded:', opts)
})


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
const lockProposalType = computed(() => hasConcept.value) // lock when concept selected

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

    <!-- ✅ show warning -->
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

            <!-- ✅ disable Regular Calls when no concept -->
<option v-for="cfp in filteredCfpList"
        :key="cfp.call_proposal_id"
        :value="cfp.call_proposal_id">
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
          <span v-else>Next →</span>
        </button>
      </div>
    </form>
  </div>
</template>
