
<script setup>
    import { ref } from 'vue'
    import axios from 'axios'
    import AlertBox from '@/Components/AlertBox.vue'


    defineProps({
        modelValue: Object
    })

    defineEmits(['update:modelValue', 'next']);

    const cfpList = ref([
        {id:1, label:"Test1"},
        {id:2, label:"Test2"},
    ]);

    const formRef = ref(null)

    function handleNext() {
        if (formRef.value.checkValidity()) {
            $emit('next')
        } else {
            formRef.value.reportValidity()
        }
    }

</script>

<template>
    <div>
        <h2 class="text-lg font-bold mb-2">Step 1: Introduction</h2>
        <hr/>
        <h2 class="text-lg text-blue-700 font-bold mb-2">DOST- Grants-In-Aid</h2>
        <div class="mb-4 ml-6 text-sm text-justify">
            <p>
                The Department of Science and Technology (DOST) through its Grants-In-Aid (GIA) Program aims to harness the country’s scientific and technological capabilities to spur and attain sustainable economic growth and development. Through the funding of relevant science and technology (S&T) undertakings, the GIA program aims to contribute to productivity improvement and quality of life of Filipinos by generating and promoting appropriate technologies. Likewise, it seeks to strengthen the participation of various S&T sectors particularly in research and development (R&D), promotion, technology transfer and utilization, human resources development, information dissemination, advocacy, and linkages.
            </p>
            <p>
                The GIA program provides grants for the implementation of programs/projects identified in the current DOST priorities and thrusts and supports S&T activities classified in the General Appropriations Act (GAA).
            </p>
            <p class="text-center text-lg">
                <span class="text-red-500 font-bold"><strong>LINK TO STEP BY STEP PROPOSAL SUBMISSION GUIDE : </strong></span> 
                <a href="https://bit.ly/DPMISGuide"> https://bit.ly/DPMISGuide </a>
            </p>
        </div>
        <div class="mb-2">
            <h2 class="text-lg text-blue-700 font-bold">Call for Proposal</h2>
            <hr/>
        </div>

        <AlertBox type="info" margin="mx-12 mb-2" message='Note: Please select the correct "Call for Proposal" in this field. Any proposal submitted in the wrong call will be automatically <strong>DISAPPROVED</strong>. Note that a specific time period for submission is allocated per call.'/>

        <form ref="formRef" @submit.prevent="handleNext" class="mx-12 border border-black p-4">
            <!-- Capsule Proposal -->
            <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                <label class="col-span-3 block font-bold text-right">Concept Proposal: <span class="text-red-500">*</span></label>
                <select id="concept" name="concept" class="col-span-9 w-full border px-3 py-2" required >
                    <option value="">Select</option>
                </select>
            </div>

            <!-- Call for Proposal -->
            <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                <label class="col-span-3 block font-bold text-right">Call for Proposal: <span class="text-red-500">*</span></label>
                <select id="call_for_proposal" name="call_for_proposal" class="col-span-9 w-full border px-3 py-2" required >
                    <option value="">Select</option>
                    <option v-for="cfp in cfpList" :key="cfp.id" :value="cfp.id">
                        {{ cfp.label }}
                    </option>
                </select>
            </div>
            <!-- Type of Proposal -->
            <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                <label class="col-span-3 block font-bold text-right"> Type of Proposal: <span class="text-red-500">*</span> </label>
                <select
                id="proposal_type"
                name="proposal_type"
                class="col-span-9 w-full border px-3 py-2"
                required
                >
                <optgroup label="R&D">
                    <option value="1">R&D Program (Minimum of 2 component projects required)</option>
                    <option value="2" selected>R&D Project</option>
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
        </form>
    </div>
</template>
  