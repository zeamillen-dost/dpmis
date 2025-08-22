
<script setup>
    import { ref, onMounted , watch} from 'vue'
    import StepIntro from './FullBlownSteps/StepIntro.vue'
    import Step1 from './FullBlownSteps/Step1.vue'
    import Step2b from './FullBlownSteps/Step2b.vue'
    import Step3 from './FullBlownSteps/Step3.vue'
    // import Step4 from './FullBlownSteps/Step4.vue'
    import Step5 from './FullBlownSteps/Step5.vue'
    import Step6 from './FullBlownSteps/Step6.vue'
    import Step7 from './FullBlownSteps/Step7.vue'
    import AlertBox from '@/Components/AlertBox.vue'
    import axios from 'axios';
    import { useProposalFormStore } from '@/stores/proposalFormStore'
    import { storeToRefs } from 'pinia'

    const props = defineProps({
        submission_id: 0,
        submission_progress:0,
        cfp: Object,
        agencies: Object,
        country: Object,
        dostPillars: Object,
        hnrda: Object,
        hnrdaItems: Object,
        municipality: Object,
        portfolio: Object,
        priorityAreas: Object,
        province: Object,
        region: Object,
        sdg: Object,
        socioeconomic: Object,
        psTypes: Object,
        psPositions: Object,
        mooe: Object,
        mooeSubcategories: Object,
        mooeItems: Object,
    })


    const proposalFormStore = useProposalFormStore()
    const { formData, currentStep } = storeToRefs(proposalFormStore)

    const steps = [
        { key: 'step1', label: ['Step 1', 'Introduction'], component: Step1},
        { 
            key: 'step2b', 
            label: ['Step 2', 'Project Details'], 
            component: Step2b, 
            props: { 
                agencies: props.agencies,
                hnrda: props.hnrda,
                hnrdaItems: props.hnrdaItems,
                priorityAreas: props.priorityAreas,
                sdg: props.sdg,
                dostPillars: props.dostPillars,
                priorityAreas: props.priorityAreas,
                socioeconomic: props.socioeconomic,
                portfolio: props.portfolio,
            } 
        },
        { key: 'step3', label: ['Step 3', 'Line-Item Budget'], component: Step3 },
        // { key: 'step4', label: ['Step 4', 'Workplan'], component: Step4 },
        { key: 'step5', label: ['Step 4', 'Team Members'], component: Step5 },
        { key: 'step6', label: ['Step 5', 'Supplementary Files'], component: Step6 },
        { key: 'step7', label: ['Step 6', 'Review & Submit'], component: Step7 }
    ]

    function goToStep(index) {
        if (index >= 0 && index < steps.length) {
            currentStep.value = index
        }
    }

    function seedLibrariesFromProps () {
        proposalFormStore.setLibraries({
            cfp: props.cfp,
            agencies: props.agencies,
            country: props.country,
            dostPillars: props.dostPillars,
            hnrda: props.hnrda,
            hnrdaItems: props.hnrdaItems,
            municipality: props.municipality,
            portfolio: props.portfolio,
            priorityAreas: props.priorityAreas,
            province: props.province,
            region: props.region,
            sdg: props.sdg,
            socioeconomic: props.socioeconomic,
            psTypes: props.psTypes,
            psPositions: props.psPositions,
            mooe: props.mooe,
            mooeSubcategories: props.mooeSubcategories,
            mooeItems: props.mooeItems,
        })
    }
    onMounted(() => {
    proposalFormStore.submissionId = props.submission_id
    seedLibrariesFromProps()
    })

    watch(
        () => [
            props.psTypes, props.psPositions,
            props.mooe, props.mooeSubcategories, props.mooeItems,
            props.agencies, props.country, props.region, props.province, props.municipality
        ],
        seedLibrariesFromProps,
        { immediate: false, deep: false }
    )

    watch(() => props.submission_id,
        async (newVal) => {
            proposalFormStore.submissionId = newVal
            if (props.submission_id > 0) {
                proposalFormStore.currentStep = props.submission_progress - 1
            }else{
                proposalFormStore.currentStep = 0
            }
        },
        { immediate: true }
    )

</script>

<template>
    <div class="container mx-auto p-2">
        <div>
            <h3 class="text-2xl font-bold text-gray-700">Full-blown Proposal Submission</h3>
                <hr class="border-t border-gray-300 my-4" />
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
            v-model="formData[steps[currentStep].key]"
            @next="proposalFormStore.goToStep(currentStep + 1)"
            @prev="proposalFormStore.goToStep(currentStep - 1)"
            v-bind="steps[currentStep].props"
        />

    </div>
</template>
  
  