
<script setup>
    import { ref,computed,onMounted, watch } from 'vue';
    import axios from 'axios';
    import TinyEditor from '@/Components/TinyEditor.vue'
    import AlertBox from '@/Components/AlertBox.vue'
    import Multiselect from 'vue-multiselect'
    import 'vue-multiselect/dist/vue-multiselect.css'

    import { useProposalFormStore } from '@/stores/proposalFormStore'
    const proposalFormStore = useProposalFormStore()

    const props = defineProps({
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
    })

    const emit = defineEmits(['next','prev']);

    const researchTypeList = ref([
        {id:0, label:"Select"},
        {id:1, label:"Basic"},
        {id:2, label:"Applied"},
    ]);

    const formRef = ref(null);

    const localData = computed({
        get: () => proposalFormStore.formData.step2b,
        set: (val) => proposalFormStore.updateStep('step2b', val)
    })

    const filteredHnrdaItems = computed(() => {
        return localData.value.hnrda_id
            ? props.hnrdaItems.filter(item => item.hnrda_id === localData.value.hnrda_id)
            : [];
    });

    // Computed value for multiselect binding
    const selectedImplementingAgency = computed({
        get() {
            return props.agencies?.find(item => item.agency_id === localData.value.implementing_agency_id) || null;
        },
        set(selected) {
            localData.value.implementing_agency_id = selected?.agency_id ?? null;
        }
    });
    const selectedCoImplementingAgency = computed({
        get() {
            const idList = localData.value.co_implementing_agency_ids ? localData.value.co_implementing_agency_ids
                .split(',').map(id => Number(id.replace(/"/g, '').trim())) : [];
            return props.agencies.filter(item => idList.includes(item.agency_id));
        },
        set(selectedArray) {
            const ids = selectedArray.map(item => `"${item.agency_id}"`);
            localData.value.co_implementing_agency_ids = ids.join(',');
        }
    });
    const selectedCooperatingAgency = computed({
        get() {
            const idList = localData.value.cooperating_agencies ? localData.value.cooperating_agencies
                .split(',').map(id => Number(id.replace(/"/g, '').trim())) : [];
            return props.agencies.filter(item => idList.includes(item.agency_id));
        },
        set(selectedArray) {
            const ids = selectedArray.map(item => `"${item.agency_id}"`);
            localData.value.cooperating_agencies = ids.join(',');
        }
    });
    const selectedResearchType = computed({
        get() {
            return researchTypeList.value.find(
            item => item.id === localData.value.research_type
            ) || 0;
        },
        set(selected) {
            localData.value.research_type = selected?.id ?? null;
        }
    });
    const selectedHnrda = computed({
        get() {
            return props.hnrda?.find(item => item.hnrda_id === localData.value.hnrda_id) || null;
        },
        set(selected) {
            localData.value.hnrda_id = selected?.hnrda_id ?? null;
        }
    });
    const selectedHnrdaItem = computed({
        get() {
            return props.hnrdaItems?.find(item => item.hnrda_item_id === localData.value.hnrda_item_id) || null;
        },
        set(selected) {
            localData.value.hnrda_item_id = selected?.hnrda_item_id ?? null;
        }
    });
    const selectedSdg = computed({
        get() {
            // Convert: '"9","4","12"' ➜ [4, 9, 12]
            const idList = localData.value.sdg_ids ? localData.value.sdg_ids
                .split(',').map(id => Number(id.replace(/"/g, '').trim())) : [];

            // Return full objects for multiselect
            return props.sdg.filter(item => idList.includes(item.sdg_id));
        },

        set(selectedArray) {
            const ids = selectedArray.map(item => `"${item.sdg_id}"`);
            localData.value.sdg_ids = ids.join(',');
        }
    });
    const selectedsocioE = computed({
        get() {
            const idList = localData.value.socioE_ids ? localData.value.socioE_ids
                .split(',').map(id => Number(id.replace(/"/g, '').trim())) : [];

            return props.socioeconomic.filter(item => idList.includes(item.socioE_id));
        },

        set(selectedArray) {
            const ids = selectedArray.map(item => `"${item.socioE_id}"`);
            localData.value.socioE_ids = ids.join(',');
        }
    });
    const selectedPortfolio = computed({
        get() {
            const idList = localData.value.portfolio_ids ? localData.value.portfolio_ids
                .split(',').map(id => Number(id.replace(/"/g, '').trim())) : [];
            return props.portfolio.filter(item => idList.includes(item.portfolio_id));
        },
        set(selectedArray) {
            const ids = selectedArray.map(item => `"${item.portfolio_id}"`);
            localData.value.portfolio_ids = ids.join(',');
        }
    });
    const selectedDostPillars = computed({
        get() {
            return props.dostPillars?.find(item => Number(item.pillars_id) === Number(localData.value.pillars_id)) || null;
        },
        set(selected) {
            localData.value.pillars_id = selected?.pillars_id ?? null;
        }
    });
    const selectedPriorityAreas = computed({
        get() {
            return props.priorityAreas?.find(item => Number(item.pareas_id) === Number(localData.value.pareas_id)) || null;
        },
        set(selected) {
            localData.value.pareas_id = selected?.pareas_id ?? null;
        }
    });

    // function handleNext() {
    //     if (formRef.value.checkValidity()) {
    //         proposalFormStore.updateStep('step2b', localData)

    //         emit('next')
    //     } else {
    //         formRef.value.reportValidity()
    //     }
    // }

    async function handleNext() {
        if (formRef.value.checkValidity()) {
            if (proposalFormStore.submissionId) {
                await proposalFormStore.saveStep(2,"step2b")
                emit('next')
            }
        } else {
            formRef.value.reportValidity()
        }
    }
    
    function handlePrev() {
         emit('prev')
    }

    // onMounted(async () => {
    //     if (proposalFormStore.submissionId) {
    //         try {
    //             const { data } = await axios.get(`/submissions/${proposalFormStore.submissionId}/step2b`)
    //             proposalFormStore.updateStep('step2b', data)
    //         } catch (err) {
    //             console.error('Failed to load Step 2b data:', err)
    //         }
    //     }
    // })

    watch(() => proposalFormStore.submissionId,
        async (newVal) => {
            if (newVal) {
                try {
                    const { data } = await axios.get(`/submissions/${newVal}/step2b`)
                    proposalFormStore.updateStep('step2b', data)
                } catch (err) {
                    console.error('Failed to load Step 2b data:', err)
                }
            }
        },
        { immediate: true }
    )

</script>

<template>
    <div>
        <h2 class="text-lg font-bold mb-2">Step 2: Basic Information</h2>
        <hr/>

        <form ref="formRef" @submit.prevent="handleNext" class="border border-black p-2">
            <!-- (1) PROJECT PROFILE -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(1) PROJECT PROFILE</h2>
                <hr class="mb-2"/>
                
                <!-- Project Title -->
                <div class="mb-2">
                    <label class="block font-bold text-left">Project Title: <span class="text-red-500">*</span></label>
                    <textarea v-model="localData.public_title" class="w-full border p-2  rounded" required></textarea>
                </div>

                <!-- Project Duration -->
                <div class="grid grid-cols-2 gap-4">
                    <!-- Start Target Date -->
                    <div>
                        <label class="font-bold text-left">
                            Start Date: <span class="text-red-500">*</span>
                        </label>
                        <div class="w-full mb-2 items-center">
                            <input type="date" v-model="localData.target_start_date" class="w-full border p-2 rounded" required>
                        </div>
                    </div>

                    <!-- End Target Date -->
                    <div>
                        <label class="font-bold text-left">
                            End Date: <span class="text-red-500">*</span>
                        </label>
                        <div class="w-full mb-2 items-center">
                            <input type="date" v-model="localData.target_completion_date"  class="w-full border p-2 rounded" required>
                        </div>
                    </div>
                </div>

                
                <!-- Note -->
                <div>
                    <AlertBox type="warning" margin="mb-2">
                        <h2 class="text-lg font-semibold">Note: </h2>
                        <p>If you are unable to find the agency, please email the name and address of the agency at pmis@dost.gov.ph</p>
                    </AlertBox>
                </div>
                <!-- Implementing Agencies -->
                <div class="grid grid-cols-2 gap-4">
                    <!-- Implementing Agencies -->
                    <div>
                        <label class="font-bold text-left">
                            Implementing Agency: <span class="text-red-500">*</span>
                        </label>
                        <div class="w-full mb-2 items-center">
                            <Multiselect
                                v-model="selectedImplementingAgency"
                                :options="agencies"
                                :multiple="false"
                                placeholder="Select implementing Agency"
                                class="border border-gray-500 rounded"
                                label="title"
                                track-by="agency_id"
                            />                        
                        </div>
                    </div>

                    <!-- Co-Implementing Agencies -->
                    <div>
                        <label class="font-bold text-left">
                            Co-implementing Agencies: <span class="text-red-500">*</span>
                        </label>
                        <div class="w-full mb-2 items-center">
                            <Multiselect
                                v-model="selectedCoImplementingAgency"
                                :options="agencies"
                                :multiple="true"
                                placeholder="Select implementing Agencies"
                                class="border border-gray-500 rounded"
                                label="title"
                                track-by="agency_id"
                            />                        
                        </div>
                    </div>
                </div>
            </div>

            <!-- (2) COOPERATING AGENCY/IES -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(2) COOPERATING AGENCY/IES</h2>
                <hr class="mb-2"/>
                <!-- Cooperating Agencies -->
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    
                    <!-- <label class="col-span-2 block font-bold text-right">Cooperating Agencies: <span class="text-red-500">*</span></label> -->
                    <div class="col-span-12 w-full border p-1">
                            <Multiselect
                                v-model="selectedCooperatingAgency"
                                :options="agencies"
                                :multiple="true"
                                placeholder="Select Cooperating Agencies"
                                class="border border-gray-500 rounded"
                                label="title"
                                track-by="agency_id"
                            />   
                    </div>
                </div>
            </div>
            
            <!-- (3) SITE(S) OF IMPLEMENTATION -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(3) SITE(S) OF IMPLEMENTATION</h2>
                <hr class="mb-2"/>
                <!-- SITE(S) OF IMPLEMENTATION -->
                <div class="w-full mb-2 items-center">
                    <button type="button" class="bg-blue-500 px-2 py-2 mb-2 text-sm text-white font-bold rounded"> <font-awesome-icon icon="plus" /> Add New</button>
                    <table class="min-w-full bg-white border-collapse">
                        <thead class="bg-blue-200">
                            <tr>
                                <th> Implementation Site No.</th>
                                <th> Barangay </th>
                                <th> Municipality/City </th>
                                <th> District </th>
                                <th> Province </th>
                                <th> Region </th>
                                <th> Country </th>
                                <th> Action </th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

            <!-- (4) R&D PROGRAM / Proposal Classification -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(4) R&D PROGRAM / Proposal Classification</h2>
                <hr class="mb-2"/>
                <!-- Type of Research -->
                <div>
                    <label class="font-bold text-left">
                        Type of Research: <span class="text-red-500">*</span>
                    </label>
                    <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="selectedResearchType"
                            :options="researchTypeList"
                            :multiple="false"
                            placeholder="Select Research Type"
                            track-by="id"
                            label="label"
                            class="border border-gray-500 rounded"
                        />
                    </div>
                </div>

                <!-- R&D Priority Area and Program (HNRDA) -->
                <label class="block font-bold text-left">
                    R&D Priority Area and Program
                </label>
                <div class="grid grid-cols-2 gap-4">
                    <!-- HNRDA Select -->
                    <div>
                        <label class="font-bold text-left">
                            HNRDA: <span class="text-red-500">*</span>
                        </label>
                        <div class="w-full mb-2 items-center">
                            <Multiselect
                                v-model="selectedHnrda"
                                :options="hnrda"
                                :multiple="false"
                                placeholder="Select HNRDA"
                                track-by="hnrda_id"
                                label="title"
                                class="border border-gray-500 rounded"
                            />
                        </div>
                    </div>

                    <!-- HNRDA Item Select -->
                    <div>
                        <label class="font-bold text-left">
                            HNRDA Item: <span class="text-red-500">*</span>
                        </label>
                        <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="selectedHnrdaItem"
                            :options="filteredHnrdaItems"
                            :multiple="false"
                            :disabled="!selectedHnrda"
                            placeholder="Select HNRDA Item"
                            track-by="hnrda_item_id"
                            label="title"
                            class="border border-gray-500 rounded"
                        />
                        </div>
                    </div>

                </div>

                <!-- Sustainable Development Goal (SDG) Addressed -->
                <div>
                    <label class="font-bold text-left">
                        Sustainable Development Goal (SDG) Addressed: <span class="text-red-500">*</span>
                    </label>
                    <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="selectedSdg"
                            :options="sdg"
                            :multiple="true"
                            placeholder="Select SDG"
                            track-by="sdg_id"
                            label="title"
                            class="border border-gray-500 rounded"
                        />
                    </div>
                </div>
                <!-- 8-Point Socio-Economic Agenda  -->
                <div>
                    <label class="font-bold text-left">
                        8-Point Socio-Economic Agenda: <span class="text-red-500">*</span>
                    </label>
                    <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="selectedsocioE"
                            :options="socioeconomic"
                            :multiple="true"
                            placeholder="Select 8-Point Socio-Economic Agenda"
                            track-by="socioE_id"
                            label="title"
                            class="border border-gray-500 rounded"
                        />
                    </div>
                </div>
                <!-- DOST Portfolio -->
                <div>
                    <label class="font-bold text-left">
                        DOST Portfolio: <span class="text-red-500">*</span>
                    </label>
                    <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="selectedPortfolio"
                            :options="portfolio"
                            :multiple="false"
                            placeholder="Select 8-Point Socio-Economic Agenda"
                            track-by="portfolio_id"
                            label="title"
                            class="border border-gray-500 rounded"
                        />
                    </div>
                </div>
            </div>

            <!-- (5) DOST Pillars Pursued |  (6) DOST Thematic Areas Covered-->
            <div class="grid grid-cols-2 gap-4 mb-4">
                <!-- (5) DOST Pillars Pursued -->
                <div>
                    <h2 class="text-md text-blue-700 font-bold">(5) DOST PILLARS </h2>
                    <hr class="mb-2"/>
                    <!-- DOST PILLARS  -->
                    <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="selectedDostPillars"
                            :options="dostPillars"
                            :multiple="false"
                            placeholder="Select DOST PILLARS"
                            track-by="pillars_id"
                            label="title"
                            class="border border-gray-500 rounded"
                        />
                    </div>
                </div>
                
                <!-- (6) DOST Thematic Areas Covered -->
                <div>
                    <h2 class="text-md text-blue-700 font-bold">(6) PRIORITY AREAS </h2>
                    <hr class="mb-2"/>
                    
                    <!-- PRIORITY AREAS  -->
                    <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="selectedPriorityAreas"
                            :options="priorityAreas"
                            :multiple="false"
                            placeholder="Select PRIORITY AREAS"
                            track-by="pareas_id"
                            label="title"
                            class="border border-gray-500 rounded"
                        />
                    </div>
                </div>

            </div>

            <!-- (7) EXECUTIVE SUMMARY -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(7) EXECUTIVE SUMMARY</h2>
                <hr class="mb-2"/>
                <!-- EXECUTIVE SUMMARY -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.executive_summary" class="border border-black"/>
                </div>
            </div>
            
            <!-- (8) INTRODUCTION -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(8) INTRODUCTION </h2>
                <hr class="mb-2"/>
                <!-- INTRODUCTION -->

                <div class="mb-2">
                    <label class="block font-bold text-left">INTRODUCTION : <span class="text-red-500">*</span></label>
                    <TinyEditor v-model="localData.introduction"/>
                </div>

                <div class="mb-2">
                    <label class="block font-bold text-left">(8.1) RATIONALE / SIGNIFICANCE : <span class="text-red-500">*</span></label>
                    <TinyEditor v-model="localData.rationale"/>
                </div>
                
                <!-- SCIENTIFIC BASIS/THEORETICAL FRAMEWORK -->
                <div class="mb-2">
                    <label class="block font-bold text-left"> (8.2) SCIENTIFIC BASIS / THEORETICAL FRAMEWORK : <span class="text-red-500">*</span></label>
                    <TinyEditor v-model="localData.scientific_framework"/>
                </div>

                
                <!-- OBJECTIVES -->
                <div class="mb-2">
                    <label class="block font-bold text-left"> (8.3) GENERAL OBJECTIVES : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.objectives"/>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="block font-bold text-left"> (8.3) SPECIFIC OBJECTIVES : <span class="text-red-500">*</span></label>
                    <TinyEditor v-model="localData.specific_objectives"/>
                </div>

            </div>

            <!-- (9) REVIEW OF LITERATURE -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(9) REVIEW OF LITERATURE</h2>
                <hr class="mb-2"/>
                <!-- EXECUTIVE SUMMARY -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.literature"/>
                </div>
            </div>

            <!-- (10) METHODOLOGY -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(10) METHODOLOGY</h2>
                <hr class="mb-2"/>
                <!-- EXECUTIVE SUMMARY -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.methodology"/>
                </div>
            </div>
            
            <!-- (11) POTENTIAL OUTCOMES & IMPACTS -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(11) POTENTIAL OUTCOMES & IMPACTS </h2>
                <hr class="mb-2"/>
                <!-- POTENTIAL OUTCOMES -->
                <div class="mb-2">
                    <label class="col-span-2 block font-bold text-left"> POTENTIAL OUTCOMES : <span class="text-red-500">*</span></label>
                    <TinyEditor v-model="localData.expected_outcome"/>
                </div>
                <!-- SOCIAL IMPACT -->
                <div class="mb-2">
                    <label class="col-span-2 block font-bold text-left"> SOCIAL IMPACT : <span class="text-red-500">*</span></label>
                    <TinyEditor v-model="localData.social_impact"/>
                </div>
                <!-- ECONOMIC IMPACT -->
                <div class="mb-2">
                    <label class="col-span-2 block font-bold text-left"> ECONOMIC IMPACT : <span class="text-red-500">*</span></label>
                    <TinyEditor v-model="localData.economic_impact"/>
                </div>
            </div>

            <!-- (12) EXPECTED OUTPUTS (6Ps) -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(12) EXPECTED OUTPUTS (6Ps) </h2>
                <hr class="mb-2"/>
                <!-- Publications -->
                <div class="border border-black p-2">
                    <div class="font-bold"> Publications </div>
                    <hr class="mb-1"/>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_ps.pub_isoscopus_enabled"> Number of ISI- and/or SCOPUS- indexed publications 
                        </div>
                        <input type="number" v-model="localData.six_ps.pub_isoscopus" class="col-span-6 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_ps.pub_highimpact_enabled"> High impact factor journal publication
                        </div>
                        <textarea v-model="localData.six_ps.pub_highimpact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_ps.pub_industry_enabled"> Industry Article Citation Impact (i.e., the influence and impact) 
                        </div>
                        <textarea v-model="localData.six_ps.pub_industry" class="col-span-6 block rounded"></textarea>
                    </div>
                </div>

                <!-- Patents -->
                <div class="border border-black p-2">
                    <div class="font-bold"> Patents </div>
                    <hr class="mb-1"/>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_volume_enabled">Total Patent Volume (registered under WIPO/ IPOPHL) 
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_volume" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_success_enabled"> Total Patent Success (i.e., the ratio of patent application to grants over the assessed timeframe)
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_success" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_globalPat_enabled"> Number of Global Patents (i.e., the percentage of patents for which coverage was sought with the US, European and Japanese patent offices)  
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_globalPat" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_um_enabled">Number of utility models (filed and granted by WIPO/IPOPHL)  
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_um" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_citations_enabled">Patent Citations (i.e., total number of times a patent has been cited by other patents) 
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_citations" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_percentCited_enabled">Percent of Patents Cited (i.e., the proportion of patents cited by other patents one or more times)
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_percentCited" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_umFiled_enabled">Number Utility Models filed
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_umFiled" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_umGranted_enabled">Number of Utility Models granted
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_umGranted" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_ipFiled_enabled">Number IP Patents filed
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_ipFiled" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.pat_granted_enabled">Number of Patents granted
                        </div>
                        <input type="number" v-model="localData.six_ps.pat_granted" class="col-span-4 block rounded">
                    </div>
                </div>

                <!-- Products/Processes -->     
                <div class="border border-black p-2">
                    <div class="font-bold"> Products/Processes </div>
                    <hr class="mb-1"/>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_ps.prod_rdIdeation_enabled"> R&D Ideation informed by industry, consumer, community, or market needs aligned with needs of industry 
                        </div>
                        <textarea v-model="localData.six_ps.prod_rdIdeation" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_ps.prod_techReadiness_enabled"> Technology Readiness (Determine the category that best fits the proposed R&D)
                        </div>
                        <textarea v-model="localData.six_ps.prod_techReadiness" class="col-span-6 block rounded"></textarea>
                    </div>
                    <!-- <div class="grid grid-cols-12 gap-2 mb-2">
                        <span class="col-span-12 w-full font-semibold">R&D leading to any of the following Tech Transfer Modalities:</span>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Technology Readiness (Determine the category that best fits the proposed R&D)
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Assignments of intellectual property rights
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Confidentiality agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Collaborative research agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Consultancy agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Sponsored research agreement
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Material transfer agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Contract research agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Academic spin-off agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> University research-based start-up agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Joint venture agreements
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> R&D leading to Extension (i.e., knowledge diffusion and skills transfer)
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Integrated and used market, customer/user. trade, system requirement information in the R&D 
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> Business canvas developed 
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-6">
                            <input type="checkbox" v-model="localData.six_p_product.isi"> R&D product is commercialized
                        </div>
                        <textarea v-model="localData.six_p_product.six_ps.pub_high_impact" class="col-span-6 block rounded"></textarea>
                    </div> -->
                    
                </div>

                <!-- People Services -->
                <div class="border border-black p-2">
                    <div class="font-bold"> People Services </div>
                    <hr class="mb-1"/>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.ppl_gradStudies_enabled">  Number of faculty provided support for graduate studies (MS/PhD) 
                        </div>
                        <input type="number" v-model="localData.six_ps.ppl_gradStudies" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.ppl_profDev_enabled">  Number of faculty/ research staff provided support for continuing professional development
                        </div>
                        <input type="number" v-model="localData.six_ps.ppl_profDev" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.ppl_policies_enabled">  Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed 
                        </div>
                        <input type="number" v-model="localData.six_ps.ppl_policies" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.ppl_stMsmes_enabled">  Number of S&T MSMEs assisted through skills transfer + Peso Value of S&T SMEs
                        </div>
                        <input type="number" v-model="localData.six_ps.ppl_stMsmes" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.ppl_stiJobs_enabled">  Number of STI jobs created
                        </div>
                        <input type="number" v-model="localData.six_ps.ppl_stiJobs" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.ppl_stStartups_enabled">  Number of S&T startups or enterprises created
                        </div>
                        <input type="number" v-model="localData.six_ps.ppl_stStartups" class="col-span-4 block rounded">
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-2">
                        <div class="col-span-8">
                            <input type="checkbox" v-model="localData.six_ps.ppl_extension_enabled">  Number of extension beneficiaries trained, and extension materials produced
                        </div>
                        <input type="number" v-model="localData.six_ps.ppl_extension" class="col-span-4 block rounded">
                    </div>
                </div>

                <!-- Places/Partnerships -->
                <div class="border border-black p-2">
                    <div class="font-bold"> Places/Partnerships </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_projects_enabled"> Number of projects conducted jointly with industry 
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_projects" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_incubatees_enabled"> Number of incubatees assisted by Technology Business Incubators 
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_incubatees" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_investment_enabled"> Total investments or grants received by the startups under the Technology Business incubators 
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_investment" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_pesoValue_enabled"> Total Peso Value of industry-sponsored research expenditures 
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_pesoValue" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_privateS_enabled"> Number of individual private sector entities funding research grants and contracts 
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_privateS" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_industryCollab_enabled"> Number of industry collaborators 
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_industryCollab" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_commCollab_enabled"> Number of community-based collaborators
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_commCollab" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_grants_enabled"> Number of grants, contracts and sub-agreements from private sector entities 
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_grants" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pp_umCommercialized_enabled"> Number of utility models commercialized/adopted by communities, LGUs, independent enterprises
                            </div>
                            <input type="number" v-model="localData.six_ps.pp_umCommercialized" class="col-span-4 block rounded">
                        </div>
                    </div>
                </div>

                
                <!-- Policies -->
                <div class="border border-black p-2">
                    <div class="font-bold"> Policies </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_ps.pol_policies_enabled"> Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed 
                            </div>
                            <input type="number" v-model="localData.six_ps.pol_policies" class="col-span-4 block rounded">
                        </div>
                    </div>
                </div>
            </div>

            <!-- (13) TARGET BENEFICIARIES -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(13) TARGET BENEFICIARIES </h2>
                <hr class="mb-2"/>
                <!-- TARGET BENEFICIARIES -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.beneficiaries"/>
                </div>
            </div>

            <!-- (14) SUSTAINABILITY PLAN -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(14) SUSTAINABILITY PLAN </h2>
                <hr class="mb-2"/>
                <!-- SUSTAINABILITY PLAN -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.sustainability"/>
                </div>
            </div>
            
            <!-- (15) GENDER AND DEVELOPMENT (GAD) SCORE -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(15) GENDER AND DEVELOPMENT (GAD) SCORE </h2>
                <hr class="mb-2"/>
                <!-- GENDER AND DEVELOPMENT (GAD) SCORE -->
                <AlertBox type="warning" margin="mb-2">
                    <h2 class="text-lg font-semibold">Note: </h2>
                    <p>To get GAD Score, please <a href='https://dpmis.dost.gov.ph/images/gad_score.xlsx' target='_blank' class='underline text-blue-800 hover:text-blue-600'>CLICK HERE</a> to download the file and then upload in Step 6.</p>
                </AlertBox>

                <div class="w-full mb-2 items-center">
                    <input type="number" v-model="localData.gad_score" step="any" class="col-span-10 w-full border p-2" required>
                </div>
            </div>
            
            <!-- (16) LIMITATIONS OF THE PROJECT -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(16) LIMITATIONS OF THE PROJECT</h2>
                <hr class="mb-2"/>
                <!-- LIMITATIONS OF THE PROJECT -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.limitations"/>
                </div>
            </div>
            
            <!-- (17) LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(17) LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN </h2>
                <hr class="mb-2"/>
                <!-- RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.risks_assumptions"/>
                </div>
            </div>
            
            <!-- (18) LITERATURE CITED -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(18) LITERATURE CITED</h2>
                <hr class="mb-2"/>
                <!-- LITERATURE CITED -->
                <div class="w-full mb-2 items-center">
                    <TinyEditor v-model="localData.literature_cited"/>
                </div>
            </div>

            <div class="mt-6 flex justify-between">
                
                <button @click="handlePrev" type="button" class="px-4 py-2 border rounded bg-red-600 text-white hover:bg-blue-700">
                    ← Back
                </button>

                <a href="/dashboard" class="px-4 py-2 border rounded">
                    Cancel
                </a>
                
                <button type="submit" class="px-4 py-2 border rounded bg-blue-600 text-white hover:bg-blue-700">
                    Next →
                </button>
            </div>

        </form>
    </div>
</template>


  