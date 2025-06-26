
<script setup>
    import { ref,computed,onMounted } from 'vue';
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

    const selected_coimp_agency = ref([])
    const coimp_agencies = ['Apple', 'Banana', 'Orange', 'Grape']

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

    function handleNext() {
        if (formRef.value.checkValidity()) {
            proposalFormStore.updateStep('step2b', {
                public_title: 'Updated title'
            })

            emit('next')
        } else {
            formRef.value.reportValidity()
        }
    }
    
    function handlePrev() {
         emit('prev')
    }

    onMounted(async () => {
        if (proposalFormStore.submissionId) {
            try {
                const { data } = await axios.get(`/submissions/${proposalFormStore.submissionId}/step2b`)
                proposalFormStore.updateStep('step2b', data)
            } catch (err) {
                console.error('Failed to load Step 2b data:', err)
            }
        }
    })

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
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Project Title: <span class="text-red-500">*</span></label>
                    <textarea v-model="localData.public_title" class="col-span-10 w-full border p-2  rounded" required></textarea>
                </div>

                <!-- Project Duration -->
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Start Date: <span class="text-red-500">*</span></label>
                    <input type="date" v-model="localData.target_start_date" class="col-span-4 w-full border p-2 rounded" required>

                    <label class="col-span-2 block font-bold text-right">End Date: <span class="text-red-500">*</span></label>
                    <input type="date" v-model="localData.target_completion_date"  class="col-span-4 w-full border p-2 rounded" required>
                </div>

                <!-- Implementing Agencies -->
                <div class="grid grid-cols-12 gap-4 items-center">
                    <div class="col-span-2"></div>
                    <div class="col-span-10">
                        <AlertBox type="warning" margin="mb-2">
                            <h2 class="text-lg font-semibold">Note: </h2>
                            <p>If you are unable to find the agency, please email the name and address of the agency at pmis@dost.gov.ph</p>
                        </AlertBox>
                    </div>

                </div>
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Implementing Agency: <span class="text-red-500">*</span></label>
                     <div class="col-span-10 w-full">
                        <!-- {{ agencies }} -->
                        <Multiselect
                        v-model="localData.implementing_agency_id"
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
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Co-implementing Agencies:</label>
                     <div class="col-span-10 w-full border p-1">
                        <Multiselect
                            v-model="selected_coimp_agency"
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

            <!-- (2) COOPERATING AGENCY/IES -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(2) COOPERATING AGENCY/IES</h2>
                <hr class="mb-2"/>
                <!-- Cooperating Agencies -->
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Cooperating Agencies: <span class="text-red-500">*</span></label>
                    <div class="col-span-10 w-full border p-1">
                        <Multiselect
                            v-model="selected_coimp_agency"
                            :options="coimp_agencies"
                            :multiple="true"
                            placeholder="Select implementing Agencies"
                            class="border border-gray-500 rounded"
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
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Type of Research: <span class="text-red-500">*</span></label>
                    <div class="col-span-10 w-full">
                        <Multiselect
                            v-model="localData.research_type"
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
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">R&D Priority Area and Program (HNRDA): <span class="text-red-500">*</span></label>
                    <input type="text" class="col-span-10 w-full border p-2" required>
                </div>
                <!-- Select HNRDA Item -->
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Select HNRDA Item: <span class="text-red-500">*</span></label>
                    <input type="text" class="col-span-10 w-full border p-2" required>
                </div>
                <!-- Sustainable Development Goal (SDG) Addressed -->
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">Sustainable Development Goal (SDG) Addressed: <span class="text-red-500">*</span></label>
                    <input type="text" class="col-span-10 w-full border p-2" required>
                </div>
                <!-- 8-Point Socio-Economic Agenda  -->
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">8-Point Socio-Economic Agenda : <span class="text-red-500">*</span></label>
                    <input type="text" class="col-span-10 w-full border p-2" required>
                </div>
                <!-- DOST Portfolio -->
                <div class="grid grid-cols-12 gap-4 mb-2 items-center">
                    <label class="col-span-2 block font-bold text-right">DOST Portfolio: <span class="text-red-500">*</span></label>
                    <input type="text" class="col-span-10 w-full border p-2" required>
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
                        <input type="text" class="col-span-10 w-full border p-2 rounded" required>
                    </div>
                </div>
                
                <!-- (6) DOST Thematic Areas Covered -->
                <div>
                    <h2 class="text-md text-blue-700 font-bold">(6) PRIORITY AREAS </h2>
                    <hr class="mb-2"/>
                    <!-- PRIORITY AREAS  -->
                    <div class="w-full mb-2 items-center">
                        <select name="priority_areas" id = "priority_areas" v-model="localData.pareas_id" class="col-span-10 w-full border p-2 rounded" required>
                            <option value="">Select</option> 
                            <option value="1">Learning, Education, and Culture</option>
                            <option value="2">Health and Wellbeing</option>
                            <option value="3">Food and Agriculture</option>
                            <option value="4">Industrial Solutions and Competitiveness Development</option>
                            <option value="5">Transport and Mobility</option>
                            <option value="6">Climate, Disaster Resilence, and Human Security</option>
                            <option value="7">Energy and Utilities System</option>
                            <option value="8">Industrial Solutions and Competitiveness Development</option>
                            <option value="9">Governance on STI</option>
                        </select>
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

                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right">INTRODUCTION : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.introduction"/>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right">(8.1) RATIONALE / SIGNIFICANCE : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.rationale"/>
                    </div>
                </div>
                
                <!-- SCIENTIFIC BASIS/THEORETICAL FRAMEWORK -->
                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right"> (8.2) SCIENTIFIC BASIS / THEORETICAL FRAMEWORK : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.scientific_framework"/>
                    </div>
                </div>

                
                <!-- OBJECTIVES -->
                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right"> (8.3) GENERAL OBJECTIVES : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.objectives"/>
                    </div>
                </div>
                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right"> (8.3) SPECIFIC OBJECTIVES : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.specific_objectives"/>
                    </div>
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
                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right"> POTENTIAL OUTCOMES : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.expected_outcome"/>
                    </div>
                </div>
                <!-- SOCIAL IMPACT -->
                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right"> SOCIAL IMPACT : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.social_impact"/>
                    </div>
                </div>
                <!-- ECONOMIC IMPACT -->
                <div class="grid grid-cols-12 gap-4 mb-2">
                    <label class="col-span-2 block font-bold text-right"> ECONOMIC IMPACT : <span class="text-red-500">*</span></label>
                    <div class="col-span-10">
                        <TinyEditor v-model="localData.economic_impact"/>
                    </div>
                </div>
            </div>

            <!-- (12) EXPECTED OUTPUTS (6Ps) -->
            <div class="mb-4">
                <h2 class="text-md text-blue-700 font-bold">(12) EXPECTED OUTPUTS (6Ps) </h2>
                <hr class="mb-2"/>
                <!-- Publications -->
                <div class="grid grid-cols-12 gap-4 border border-black p-2">
                    <div class="col-span-2 font-bold"> Publications </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_publication.isi"> Number of ISI- and/or SCOPUS- indexed publications 
                            </div>
                            <input type="number" v-model="localData.six_p_publication.pub_isos" class="col-span-6 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_publication.highimpact"> High impact factor journal publication
                            </div>
                            <textarea v-model="localData.six_p_publication.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_publication.industry"> Industry Article Citation Impact (i.e., the influence and impact) 
                            </div>
                            <textarea v-model="localData.six_p_publication.pub_indus" class="col-span-6 block rounded"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Patents -->
                <div class="grid grid-cols-12 gap-4 border border-black p-2">
                    <div class="col-span-2 font-bold"> Patents </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.isi">Total Patent Volume (registered under WIPO/ IPOPHL) 
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.highimpact"> Total Patent Success (i.e., the ratio of patent application to grants over the assessed timeframe)
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry"> Number of Global Patents (i.e., the percentage of patents for which coverage was sought with the US, European and Japanese patent offices)  
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry">Number of utility models (filed and granted by WIPO/IPOPHL)  
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry">Patent Citations (i.e., total number of times a patent has been cited by other patents) 
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry">Percent of Patents Cited (i.e., the proportion of patents cited by other patents one or more times)
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry">Number Utility Models filed
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry">Number of Utility Models granted
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry">Number IP Patents filed
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_patent.industry">Number of Patents granted
                            </div>
                            <input type="number" v-model="localData.six_p_patent.pub_isos" class="col-span-4 block rounded">
                        </div>
                    </div>
                </div>

                <!-- Products/Processes -->     
                <div class="grid grid-cols-12 gap-4 border border-black p-2">
                    <div class="col-span-2 font-bold"> Products/Processes </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> R&D Ideation informed by industry, consumer, community, or market needs aligned with needs of industry 
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Technology Readiness (Determine the category that best fits the proposed R&D)
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <span class="col-span-12 w-full font-semibold">R&D leading to any of the following Tech Transfer Modalities:</span>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Technology Readiness (Determine the category that best fits the proposed R&D)
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Assignments of intellectual property rights
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Confidentiality agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Collaborative research agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Consultancy agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Sponsored research agreement
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Material transfer agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Contract research agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Academic spin-off agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> University research-based start-up agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 ml-6 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Joint venture agreements
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> R&D leading to Extension (i.e., knowledge diffusion and skills transfer)
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Integrated and used market, customer/user. trade, system requirement information in the R&D 
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> Business canvas developed 
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-6">
                                <input type="checkbox" v-model="localData.six_p_product.isi"> R&D product is commercialized
                            </div>
                            <textarea v-model="localData.six_p_product.pub_high_impact" class="col-span-6 block rounded"></textarea>
                        </div>
                    </div>
                </div>

                <!-- People Services -->
                <div class="grid grid-cols-12 gap-4 border border-black p-2">
                    <div class="col-span-2 font-bold"> People Services </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_people.isi">  Number of faculty provided support for graduate studies (MS/PhD) 
                            </div>
                            <input type="number" v-model="localData.six_p_people.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_people.highimpact">  Number of faculty/ research staff provided support for continuing professional development
                            </div>
                            <input type="number" v-model="localData.six_p_people.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_people.industry">  Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed 
                            </div>
                            <input type="number" v-model="localData.six_p_people.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_people.industry">  Number of S&T MSMEs assisted through skills transfer + Peso Value of S&T SMEs
                            </div>
                            <input type="number" v-model="localData.six_p_people.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_people.industry">  Number of STI jobs created
                            </div>
                            <input type="number" v-model="localData.six_p_people.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_people.industry">  Number of S&T startups or enterprises created
                            </div>
                            <input type="number" v-model="localData.six_p_people.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_people.industry">  Number of extension beneficiaries trained, and extension materials produced
                            </div>
                            <input type="number" v-model="localData.six_p_people.pub_isos" class="col-span-4 block rounded">
                        </div>
                    </div>
                </div>

                <!-- Places/Partnerships -->
                <div class="grid grid-cols-12 gap-4 border border-black p-2">
                    <div class="col-span-2 font-bold"> Places/Partnerships </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of projects conducted jointly with industry 
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of incubatees assisted by Technology Business Incubators 
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Total investments or grants received by the startups under the Technology Business incubators 
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Total Peso Value of industry-sponsored research expenditures 
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of individual private sector entities funding research grants and contracts 
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of industry collaborators 
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of community-based collaborators
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of grants, contracts and sub-agreements from private sector entities 
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of utility models commercialized/adopted by communities, LGUs, independent enterprises
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_place.isi"> Number of projects conducted jointly with industry  
                            </div>
                            <input type="number" v-model="localData.six_p_place.pub_isos" class="col-span-4 block rounded">
                        </div>
                    </div>
                </div>

                
                <!-- Policies -->
                <div class="grid grid-cols-12 gap-4 border border-black p-2">
                    <div class="col-span-2 font-bold"> Policies </div>
                    <div class="col-span-10">
                        <div class="grid grid-cols-12 gap-2 mb-2">
                            <div class="col-span-8">
                                <input type="checkbox" v-model="localData.six_p_policy.isi"> Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed 
                            </div>
                            <input type="number" v-model="localData.six_p_policy.pub_isos" class="col-span-4 block rounded">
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


  