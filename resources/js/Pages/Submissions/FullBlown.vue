
<script setup>
import { ref } from 'vue'
import StepIntro from './FullBlownSteps/StepIntro.vue'
import Step1 from './FullBlownSteps/Step1.vue'
import Step2b from './FullBlownSteps/Step2b.vue'
import Step3 from './FullBlownSteps/Step3.vue'
import AlertBox from '@/Components/AlertBox.vue'
// Add other step components when ready...

const props = defineProps({
    cfp: Object
})

const formRef = ref(null)

const currentStep = ref(0)
const formData = ref({
    submission_id: '',
    voucher_code: '',
    submissionData: {},
    step1: {
        concept_proposal: '',
        call_for_proposal: '',
        submissionData: '',
        proposal_type: '',
        proposal_classification: ''
    },
    step2a:{},
    step2b:{},
    step3:{},
    step4:{},
    step5:{}
})

const steps = [
  { label: ['Step 1', 'Introduction'], component: Step1, props: { cfp: props.cfp } },
  { label: ['Step 2', 'Project Details'], component: Step2b },
  { label: ['Step 3', 'Line-Item Budget'], component: Step3 },
  { label: ['Step 4', 'Workplan'], component: 'div' },
  { label: ['Step 5', 'Team Members'], component: 'div' },
  { label: ['Step 6', 'Supplementary Files'], component: 'div' },
  { label: ['Step 7', 'Review & Submit'], component: 'div' }
]

function goToStep(index) {
  if (index >= 0 && index < steps.length) {
    currentStep.value = index
  }
}
</script>

<template>
    <div class="container mx-auto p-2">
        <div>
            <h3 class="text-xl font-bold mb-2">Proposal Submission</h3>
            <AlertBox type="error" margin="mb-2">
                <h2 class="text-lg font-semibold">Note: </h2>
                <p>Email inquiries and concerns will be answered during office hours from Monday to Friday at 8:00a.m. to 5:00p.m.
                    Proposals will only be accepted until 5PM on the last day of submission.</p>
            </AlertBox>
        </div>

        <div class="flex flex-wrap w-full gap-2 mb-1">
            <button v-for="(step, index) in steps" :key="index"
                class="flex-1 px-3 py-1 rounded border text-center whitespace-pre-line text-xs"
                :class="{'bg-blue-600 text-white': currentStep === index,'bg-gray-200': currentStep !== index}"
                @click="goToStep(index)"
            >
                <span v-for="(line, i) in step.label" :key="i">
                {{ line }}<br v-if="i < step.label.length - 1" />
                </span>
            </button>
        </div>

        <component 
            :is="steps[currentStep].component" 
            v-model="formData" 
            @next="goToStep(currentStep + 1)" 
            @prev="goToStep(currentStep - 1)"
            v-bind="steps[currentStep].props"
        />

        <!-- <div class="mt-6 flex justify-between">
            <a v-if="currentStep === 0" href="/dashboard" class="btn">
                Cancel
            </a>
            <button v-if="currentStep > 0" @click="goToStep(currentStep - 1)" class="btn">
                ← Back
            </button>
            <button v-if="currentStep < steps.length - 1" @click="goToStep(currentStep + 1)" class="btn btn-primary">
                Next →
            </button>
        </div> -->
    </div>
</template>
  
  