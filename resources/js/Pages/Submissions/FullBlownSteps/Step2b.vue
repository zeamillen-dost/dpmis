
<script setup>
    import { ref,computed,onMounted, watch } from 'vue';
    import { storeToRefs } from 'pinia'
    import axios from 'axios';
    import TinyEditor from '@/Components/TinyEditor.vue'
    import AlertBox from '@/Components/AlertBox.vue'
    import Multiselect from 'vue-multiselect'
    import 'vue-multiselect/dist/vue-multiselect.css'
    import AddnewButton from '@/Components/AddnewButton.vue';


    import { useProposalFormStore } from '@/stores/proposalFormStore'
    const proposalFormStore = useProposalFormStore()
    const { libraries } = storeToRefs(proposalFormStore)

    const cfp = computed(() => libraries.value.cfp || [])
    const agencies = computed(() => libraries.value.agencies || [])
    const country = computed(() => libraries.value.country || [])
    const dostPillars = computed(() => libraries.value.dostPillars || [])
    const hnrda = computed(() => libraries.value.hnrda || [])
    const hnrdaItems = computed(() => libraries.value.hnrdaItems || [])
    const municipality = computed(() => libraries.value.municipality || [])
    const portfolio = computed(() => libraries.value.portfolio || [])
    const priorityAreas = computed(() => libraries.value.priorityAreas || [])
    const province = computed(() => libraries.value.province || [])
    const region = computed(() => libraries.value.region || [])
    const sdg = computed(() => libraries.value.sdg || [])
    const socioeconomic = computed(() => libraries.value.socioeconomic || [])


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
            ? hnrdaItems.value.filter(item => item.hnrda_id === localData.value.hnrda_id)
            : [];
    });

    // Computed value for multiselect binding
    const selectedImplementingAgency = computed({
        get() {
            return agencies.value.find(item => item.agency_id === localData.value.implementing_agency_id) || null;
        },
        set(selected) {
            localData.value.implementing_agency_id = selected?.agency_id ?? null;
        }
    });
    const selectedCoImplementingAgency = computed({
        get() {
            const idList = localData.value.co_implementing_agency_ids ? localData.value.co_implementing_agency_ids
                .split(',').map(id => Number(id.replace(/"/g, '').trim())) : [];
            return agencies.value.filter(item => idList.includes(item.agency_id));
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
            return agencies.value.filter(item => idList.includes(item.agency_id));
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
            return hnrda.value?.find(item => item.hnrda_id === localData.value.hnrda_id) || null;
        },
        set(selected) {
            localData.value.hnrda_id = selected?.hnrda_id ?? null;
        }
    });
    const selectedHnrdaItem = computed({
        get() {
            return hnrdaItems.value?.find(item => item.hnrda_item_id === localData.value.hnrda_item_id) || null;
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
            return sdg.value.filter(item => idList.includes(item.sdg_id));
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

            return socioeconomic.value.filter(item => idList.includes(item.socioE_id));
        },

        set(selectedArray) {
            const ids = selectedArray.map(item => `"${item.socioE_id}"`);
            localData.value.socioE_ids = ids.join(',');
        }
    });
    const selectedPortfolio = computed({
        get() {
            const id = Number(localData.value.portfolio_ids?.replace(/"/g, '').trim());
            return portfolio.value.find(item => item.portfolio_id === id) || null;
        },
        set(selected) {
            if (selected && selected.portfolio_id) {
                localData.value.portfolio_ids = `"${selected.portfolio_id}"`;
            } else {
                localData.value.portfolio_ids = null;
            }
        }
    });

    const selectedDostPillars = computed({
        get() {
            return dostPillars.value?.find(item => Number(item.pillars_id) === Number(localData.value.pillars_id)) || null;
        },
        set(selected) {
            localData.value.pillars_id = selected?.pillars_id ?? null;
        }
    });
    const selectedPriorityAreas = computed({
        get() {
            return priorityAreas.value?.find(item => Number(item.pareas_id) === Number(localData.value.pareas_id)) || null;
        },
        set(selected) {
            localData.value.pareas_id = selected?.pareas_id ?? null;
        }
    });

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

    const countries = ref([]);
    const regions = ref([]);
    const provinces = ref([]);
    const municipalities = ref([]);
    const barangays = ref([]);

    const selectedCountry = ref(177);
    const selectedRegion = ref('');
    const selectedProvince = ref('');
    const selectedMunicipality = ref('');
    const selectedBarangay = ref('');

    onMounted(() => {
    // Fetch country list
    axios.get('/api/locations/countries').then(res => {
        countries.value = res.data;
    });

    // For each site, watch its `country` change
    sitesOfImplementation.value.forEach((site) => {
        watch(() => site.country, async (countryId) => {
        if (countryId === 177) {
            const res = await axios.get(`/api/locations/regions/${countryId}`);
            regions.value = res.data;
        } else {
            regions.value = [];
        }
        // Reset downstream fields
        site.region = '';
        site.province = '';
        site.municipality = '';
        site.barangay = '';
        }, { immediate: true });
    });
    });

    // Sites of implementation (default one row)
    const sitesOfImplementation = ref([
    {
        country: 177,
        region: '',
        province: '',
        municipality: '',
        selectedProgrambarangay: '',
        regions: [],
        provinces: [],
        municipalities: [],
        barangays: [],
        foreign_region: '',
        foreign_province: '',
        foreign_municipality: '',
        foreign_barangay: '',
        foreign_district: '',
    }
    ]);

    function addSite() {
        sitesOfImplementation.value.push({
            country: 177,
            region: '',
            province: '',
            municipality: '',
            barangay: '',
            provinces: [],
            municipalities: [],
            barangays: [],
            foreign_region: '',
            foreign_province: '',
            foreign_municipality: '',
            foreign_barangay: '',
            foreign_district: '',
        });
    }

        // Country dependent lists
    watch(selectedCountry, (id) => {
    selectedRegion.value = null;
    selectedProvince.value = null;
    selectedMunicipality.value = null;
    selectedBarangay.value = null;

    if (!id) return;
    axios.get(`/api/locations/regions/${id}`).then(res => {
        regions.value = res.data;
        provinces.value = [];
        municipalities.value = [];
        barangays.value = [];
    });
    });

    function onCountryChange(site) {
        site.region = '';
        site.province = '';
        site.municipality = '';
        site.barangay = '';
        site.provinces = [];
        site.municipalities = [];
        site.barangays = [];

        if (site.country === 177) {
            axios.get(`/api/locations/regions/${site.country}`).then(res => {
            site.regions = res.data;
            });
        } else {
            site.regions = [];
        }
    }


    async function onRegionChange(site) {
    site.province = '';
    site.municipality = '';
    site.barangay = '';
    site.provinces = [];
    site.municipalities = [];
    site.barangays = [];
    if (site.region) {
        const res = await axios.get(`/api/locations/provinces/${site.region}`);
        site.provinces = res.data;
    }
    }
    async function onProvinceChange(site) {
    site.municipality = '';
    site.barangay = '';
    site.municipalities = [];
    site.barangays = [];
    if (site.province) {
        const res = await axios.get(`/api/locations/municipalities/${site.province}`);
        site.municipalities = res.data;
    }
    }
    async function onMunicipalityChange(site) {
    site.barangay = '';
    site.barangays = [];
    if (site.municipality) {
        const res = await axios.get(`/api/locations/barangays/${site.municipality}`);
        site.barangays = res.data;
    }
    }
    
    // Hardcoded mapping pillar_id -> pareas_id[]
    const pillarToAreasMap = {
    1: [1, 2],      // Human Wellbeing → Learning, Health
    2: [3, 4, 5],   // Wealth Creation → Food, Industrial, Transport
    3: [6, 7],      // Wealth Protection → Climate/DRR, Energy
    4: [8, 9],      // Sustainability → Environment, STI Governance
    }

    // Filter list based on selected pillar
    const filteredPriorityAreas = computed(() => {
    const pid = Number(localData.value.pillars_id)
    if (!pid) return []
    const allowed = pillarToAreasMap[pid] || []
    return priorityAreas.value.filter(pa => allowed.includes(Number(pa.pareas_id)))
    })

    // Clear invalid priority area when pillar changes
    watch(() => localData.value.pillars_id, () => {
    const isStillValid = filteredPriorityAreas.value.some(
        pa => Number(pa.pareas_id) === Number(localData.value.pareas_id)
    )
    if (!isStillValid) {
        localData.value.pareas_id = null
    }
    })


</script>

<template>
  <div class="container mx-auto p-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-2">Step 2: Basic Information</h2>
    <hr class="border-gray-300 mb-6" />

    <form ref="formRef" @submit.prevent="handleNext" class="space-y-6">
      <!-- (1) PROJECT PROFILE -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">
          (1) PROJECT PROFILE
        </div>
        <div class="p-6 space-y-4">
          <!-- Project Title -->
          <div class="space-y-2">
            <label class="block font-bold text-left">Project Title: <span class="text-red-500">*</span></label>
            <textarea v-model="localData.public_title" class="w-full border p-3 rounded" required></textarea>
          </div>

          <!-- Project Duration -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Start Target Date -->
            <div>
              <label class="font-bold text-left">Start Date: <span class="text-red-500">*</span></label>
              <div class="w-full mt-2">
                <input type="date" v-model="localData.target_start_date" class="w-full border p-2 rounded" required />
              </div>
            </div>

            <!-- End Target Date -->
            <div>
              <label class="font-bold text-left">End Date: <span class="text-red-500">*</span></label>
              <div class="w-full mt-2">
                <input type="date" v-model="localData.target_completion_date" class="w-full border p-2 rounded" required />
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
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Implementing Agencies -->
            <div>
              <label class="font-bold text-left">Implementing Agency: <span class="text-red-500">*</span></label>
              <div class="w-full mt-2">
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
              <label class="font-bold text-left">Co-implementing Agencies: <span class="text-red-500">*</span></label>
              <div class="w-full mt-2">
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
      </div>

      <!-- (2) COOPERATING AGENCY/IES -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">
          (2) COOPERATING AGENCY/IES
        </div>
        <div class="p-6">
          <div class="w-full">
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

      <!-- Site of Implementation -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200 flex items-center justify-between">
          <span>(3) Site(s) of Implementation <span class="text-red-500">*</span></span>
          <AddnewButton label="New Site(s) of Implementation" @click="addSite">
            Another Site of Implementation
          </AddnewButton>
        </div>
        <div class="p-6 space-y-4">
          <div v-for="(site, index) in sitesOfImplementation" :key="index" class="border rounded p-4">
            <template v-if="site">
              <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
                <!-- Country -->
                <div>
                  <label class="text-medium font-medium text-gray-700">Country <span class="text-red-500">*</span></label>
                  <select v-model="site.country" @change="onCountryChange(site)" class="w-full border rounded p-2">
                    <option value="">Select Country</option>
                    <option v-for="country in countries" :key="country.country_id" :value="country.country_id">{{ country.title }}</option>
                  </select>
                </div>

                <!-- IF Philippines -->
                <template v-if="site.country == 177">
                  <!-- Region -->
                  <div>
                    <label>Region <span class="text-red-500">*</span></label>
                    <select v-model="site.region" @change="onRegionChange(site)" class="w-full border rounded p-2">
                      <option value="">Select Region</option>
                      <option v-for="region in regions" :key="region.region_id" :value="region.region_id">{{ region.title }}</option>
                    </select>
                  </div>

                  <!-- Province -->
                  <div>
                    <label>Province <span class="text-red-500">*</span></label>
                    <select v-model="site.province" @change="onProvinceChange(site)" class="w-full border rounded p-2">
                      <option value="">Select Province</option>
                      <option v-for="province in site.provinces" :key="province.province_id" :value="province.province_id">{{ province.title }}</option>
                    </select>
                  </div>

                  <!-- Municipality -->
                  <div>
                    <label>Municipality <span class="text-red-500">*</span></label>
                    <select v-model="site.municipality" @change="onMunicipalityChange(site)" class="w-full border rounded p-2">
                      <option value="">Select Municipality</option>
                      <option v-for="muni in site.municipalities" :key="muni.municipality_id" :value="muni.municipality_id">{{ muni.title }}</option>
                    </select>
                  </div>

                  <!-- Barangay -->
                  <div>
                    <label>Barangay <span class="text-red-500">*</span></label>
                    <select v-model="site.barangay" class="w-full border rounded p-2">
                      <option value="">Select Barangay</option>
                      <option v-for="b in site.barangays" :key="b.barangay_id" :value="b.barangay_id">{{ b.title }}</option>
                    </select>
                  </div>
                </template>

                <!-- ELSE: non-Philippines -->
                <template v-else>
                  <div>
                    <label>Region <span class="text-red-500">*</span></label>
                    <input v-model="site.foreign_region" type="text" class="w-full border rounded p-2" placeholder="Enter Region" />
                  </div>
                  <div>
                    <label>Province <span class="text-red-500">*</span></label>
                    <input v-model="site.foreign_province" type="text" class="w-full border rounded p-2" placeholder="Enter Province" />
                  </div>
                  <div>
                    <label>Municipality <span class="text-red-500">*</span></label>
                    <input v-model="site.foreign_municipality" type="text" class="w-full border rounded p-2" placeholder="Enter Municipality" />
                  </div>
                  <div>
                    <label>Barangay <span class="text-red-500">*</span></label>
                    <input v-model="site.foreign_barangay" type="text" class="w-full border rounded p-2" placeholder="Enter District" />
                  </div>
                </template>
              </div>
            </template>
          </div>
        </div>
      </div>

      <!-- (4) R&D PROGRAM / Proposal Classification -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">
          (4) R&D PROGRAM / Proposal Classification
        </div>
        <div class="p-6 space-y-4">
          <!-- Type of Research -->
          <div>
            <label class="font-bold text-left">Type of Research: <span class="text-red-500">*</span></label>
            <div class="w-full mt-2">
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
          <label class="block font-bold text-left">R&D Priority Area and Program</label>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- HNRDA Select -->
            <div>
              <label class="font-bold text-left">HNRDA: <span class="text-red-500">*</span></label>
              <div class="w-full mt-2">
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
              <label class="font-bold text-left">HNRDA Item: <span class="text-red-500">*</span></label>
              <div class="w-full mt-2">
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
            <label class="font-bold text-left">Sustainable Development Goal (SDG) Addressed: <span class="text-red-500">*</span></label>
            <div class="w-full mt-2">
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
            <label class="font-bold text-left">8-Point Socio-Economic Agenda: <span class="text-red-500">*</span></label>
            <div class="w-full mt-2">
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
            <label class="font-bold text-left">DOST Portfolio: <span class="text-red-500">*</span></label>
            <div class="w-full mt-2">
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
      </div>

      <!-- (5) DOST Pillars Pursued | (6) DOST Thematic Areas Covered -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- (5) DOST PillARS -->
        <div class="border rounded shadow-lg bg-white">
          <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(5) DOST PILLARS</div>
          <div class="p-6">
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

        <!-- (6) PRIORITY AREAS -->
        <div class="border rounded shadow-lg bg-white">
          <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(6) PRIORITY AREAS</div>
          <div class="p-6">
            <Multiselect
              v-model="selectedPriorityAreas"
              :options="filteredPriorityAreas"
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
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(7) EXECUTIVE SUMMARY</div>
        <div class="p-6">
          <TinyEditor v-model="localData.executive_summary" class="border border-gray-300" />
        </div>
      </div>

      <!-- (8) INTRODUCTION -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(8) INTRODUCTION</div>
        <div class="p-6 space-y-4">
          <div>
            <label class="block font-bold text-left">INTRODUCTION : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.introduction" />
          </div>
          <div>
            <label class="block font-bold text-left">(8.1) RATIONALE / SIGNIFICANCE : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.rationale" />
          </div>
          <div>
            <label class="block font-bold text-left"> (8.2) SCIENTIFIC BASIS / THEORETICAL FRAMEWORK : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.scientific_framework" />
          </div>
          <div>
            <label class="block font-bold text-left"> (8.3) GENERAL OBJECTIVES : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.objectives" />
          </div>
          <div>
            <label class="block font-bold text-left"> (8.3) SPECIFIC OBJECTIVES : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.specific_objectives" />
          </div>
        </div>
      </div>

      <!-- (9) REVIEW OF LITERATURE -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(9) REVIEW OF LITERATURE</div>
        <div class="p-6">
          <TinyEditor v-model="localData.literature" />
        </div>
      </div>

      <!-- (10) METHODOLOGY -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(10) METHODOLOGY</div>
        <div class="p-6">
          <TinyEditor v-model="localData.methodology" />
        </div>
      </div>

      <!-- (11) POTENTIAL OUTCOMES & IMPACTS -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(11) POTENTIAL OUTCOMES & IMPACTS</div>
        <div class="p-6 space-y-4">
          <div>
            <label class="block font-bold text-left"> POTENTIAL OUTCOMES : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.expected_outcome" />
          </div>
          <div>
            <label class="block font-bold text-left"> SOCIAL IMPACT : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.social_impact" />
          </div>
          <div>
            <label class="block font-bold text-left"> ECONOMIC IMPACT : <span class="text-red-500">*</span></label>
            <TinyEditor v-model="localData.economic_impact" />
          </div>
        </div>
      </div>

      <!-- (12) EXPECTED OUTPUTS (6Ps) -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(12) EXPECTED OUTPUTS (6Ps)</div>
        <div class="p-6 space-y-6">
          <!-- Publications -->
          <div class="border rounded p-4">
            <div class="font-bold mb-2"> Publications </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-6">
                <input type="checkbox" v-model="localData.six_ps.pub_isoscopus_enabled" />
                <span class="ml-2">Number of ISI- and/or SCOPUS- indexed publications</span>
              </div>
              <input type="number" v-model="localData.six_ps.pub_isoscopus" class="col-span-12 md:col-span-6 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-start">
              <div class="col-span-12 md:col-span-6">
                <input type="checkbox" v-model="localData.six_ps.pub_highimpact_enabled" />
                <span class="ml-2">High impact factor journal publication</span>
              </div>
              <textarea v-model="localData.six_ps.pub_highimpact" class="col-span-12 md:col-span-6 block rounded border p-2"></textarea>
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-start">
              <div class="col-span-12 md:col-span-6">
                <input type="checkbox" v-model="localData.six_ps.pub_industry_enabled" />
                <span class="ml-2">Industry Article Citation Impact (i.e., the influence and impact)</span>
              </div>
              <textarea v-model="localData.six_ps.pub_industry" class="col-span-12 md:col-span-6 block rounded border p-2"></textarea>
            </div>
          </div>

          <!-- Patents -->
          <div class="border rounded p-4">
            <div class="font-bold mb-2"> Patents </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_volume_enabled" />
                <span class="ml-2">Total Patent Volume (registered under WIPO/ IPOPHL)</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_volume" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_success_enabled" />
                <span class="ml-2"> Total Patent Success (i.e., the ratio of patent application to grants over the assessed timeframe)</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_success" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_globalPat_enabled" />
                <span class="ml-2"> Number of Global Patents (i.e., the percentage of patents for which coverage was sought with the US, European and Japanese patent offices)</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_globalPat" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_um_enabled" />
                <span class="ml-2">Number of utility models (filed and granted by WIPO/IPOPHL)</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_um" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_citations_enabled" />
                <span class="ml-2">Patent Citations (i.e., total number of times a patent has been cited by other patents)</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_citations" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_percentCited_enabled" />
                <span class="ml-2">Percent of Patents Cited (i.e., the proportion of patents cited by other patents one or more times)</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_percentCited" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_umFiled_enabled" />
                <span class="ml-2">Number Utility Models filed</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_umFiled" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_umGranted_enabled" />
                <span class="ml-2">Number of Utility Models granted</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_umGranted" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_ipFiled_enabled" />
                <span class="ml-2">Number IP Patents filed</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_ipFiled" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pat_granted_enabled" />
                <span class="ml-2">Number of Patents granted</span>
              </div>
              <input type="number" v-model="localData.six_ps.pat_granted" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
          </div>

          <!-- Products/Processes -->
          <div class="border rounded p-4">
            <div class="font-bold mb-2"> Products/Processes </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-start">
              <div class="col-span-12 md:col-span-6">
                <input type="checkbox" v-model="localData.six_ps.prod_rdIdeation_enabled" />
                <span class="ml-2"> R&D Ideation informed by industry, consumer, community, or market needs aligned with needs of industry</span>
              </div>
              <textarea v-model="localData.six_ps.prod_rdIdeation" class="col-span-12 md:col-span-6 block rounded border p-2"></textarea>
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-start">
              <div class="col-span-12 md:col-span-6">
                <input type="checkbox" v-model="localData.six_ps.prod_techReadiness_enabled" />
                <span class="ml-2"> Technology Readiness (Determine the category that best fits the proposed R&D)</span>
              </div>
              <textarea v-model="localData.six_ps.prod_techReadiness" class="col-span-12 md:col-span-6 block rounded border p-2"></textarea>
            </div>
          </div>

          <!-- People Services -->
          <div class="border rounded p-4">
            <div class="font-bold mb-2"> People Services </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.ppl_gradStudies_enabled" />
                <span class="ml-2">  Number of faculty provided support for graduate studies (MS/PhD)</span>
              </div>
              <input type="number" v-model="localData.six_ps.ppl_gradStudies" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.ppl_profDev_enabled" />
                <span class="ml-2">  Number of faculty/ research staff provided support for continuing professional development</span>
              </div>
              <input type="number" v-model="localData.six_ps.ppl_profDev" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.ppl_policies_enabled" />
                <span class="ml-2">  Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed</span>
              </div>
              <input type="number" v-model="localData.six_ps.ppl_policies" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.ppl_stMsmes_enabled" />
                <span class="ml-2">  Number of S&T MSMEs assisted through skills transfer + Peso Value of S&T SMEs</span>
              </div>
              <input type="number" v-model="localData.six_ps.ppl_stMsmes" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.ppl_stiJobs_enabled" />
                <span class="ml-2">  Number of STI jobs created</span>
              </div>
              <input type="number" v-model="localData.six_ps.ppl_stiJobs" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.ppl_stStartups_enabled" />
                <span class="ml-2">  Number of S&T startups or enterprises created</span>
              </div>
              <input type="number" v-model="localData.six_ps.ppl_stStartups" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.ppl_extension_enabled" />
                <span class="ml-2">  Number of extension beneficiaries trained, and extension materials produced</span>
              </div>
              <input type="number" v-model="localData.six_ps.ppl_extension" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
          </div>

          <!-- Places/Partnerships -->
          <div class="border rounded p-4">
            <div class="font-bold mb-2"> Places/Partnerships </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_projects_enabled" />
                <span class="ml-2"> Number of projects conducted jointly with industry</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_projects" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_incubatees_enabled" />
                <span class="ml-2"> Number of incubatees assisted by Technology Business Incubators</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_incubatees" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_investment_enabled" />
                <span class="ml-2"> Total investments or grants received by the startups under the Technology Business incubators</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_investment" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_pesoValue_enabled" />
                <span class="ml-2"> Total Peso Value of industry-sponsored research expenditures</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_pesoValue" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_privateS_enabled" />
                <span class="ml-2"> Number of individual private sector entities funding research grants and contracts</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_privateS" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_industryCollab_enabled" />
                <span class="ml-2"> Number of industry collaborators</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_industryCollab" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_commCollab_enabled" />
                <span class="ml-2"> Number of community-based collaborators</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_commCollab" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_grants_enabled" />
                <span class="ml-2"> Number of grants, contracts and sub-agreements from private sector entities</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_grants" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pp_umCommercialized_enabled" />
                <span class="ml-2"> Number of utility models commercialized/adopted by communities, LGUs, independent enterprises</span>
              </div>
              <input type="number" v-model="localData.six_ps.pp_umCommercialized" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
          </div>

          <!-- Policies -->
          <div class="border rounded p-4">
            <div class="font-bold mb-2"> Policies </div>
            <div class="grid grid-cols-12 gap-2 mb-2 items-center">
              <div class="col-span-12 md:col-span-8">
                <input type="checkbox" v-model="localData.six_ps.pol_policies_enabled" />
                <span class="ml-2"> Number of policies, policy recommendations, local and national legislative bills developed, filed, and passed</span>
              </div>
              <input type="number" v-model="localData.six_ps.pol_policies" class="col-span-12 md:col-span-4 block rounded border p-2" />
            </div>
          </div>
        </div>
      </div>

      <!-- (13) TARGET BENEFICIARIES -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(13) TARGET BENEFICIARIES</div>
        <div class="p-6">
          <TinyEditor v-model="localData.beneficiaries" />
        </div>
      </div>

      <!-- (14) SUSTAINABILITY PLAN -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(14) SUSTAINABILITY PLAN</div>
        <div class="p-6">
          <TinyEditor v-model="localData.sustainability" />
        </div>
      </div>

      <!-- (15) GENDER AND DEVELOPMENT (GAD) SCORE -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(15) GENDER AND DEVELOPMENT (GAD) SCORE</div>
        <div class="p-6 space-y-4">
          <AlertBox type="warning" margin="mb-2">
            <h2 class="text-lg font-semibold">Note: </h2>
            <p>To get GAD Score, please <a href='https://dpmis.dost.gov.ph/images/gad_score.xlsx' target='_blank' class='underline text-blue-800 hover:text-blue-600'>CLICK HERE</a> to download the file and then upload in Step 6.</p>
          </AlertBox>
          <input type="number" v-model="localData.gad_score" step="any" class="w-full border p-2 rounded" required />
        </div>
      </div>

      <!-- (16) LIMITATIONS OF THE PROJECT -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(16) LIMITATIONS OF THE PROJECT</div>
        <div class="p-6">
          <TinyEditor v-model="localData.limitations" />
        </div>
      </div>

      <!-- (17) LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(17) LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN</div>
        <div class="p-6">
          <TinyEditor v-model="localData.risks_assumptions" />
        </div>
      </div>

      <!-- (18) LITERATURE CITED -->
      <div class="border rounded shadow-lg bg-white">
        <div class="w-full px-6 py-3 bg-blue-100 font-semibold text-blue-900 border-b border-blue-200">(18) LITERATURE CITED</div>
        <div class="p-6">
          <TinyEditor v-model="localData.literature_cited" />
        </div>
      </div>

      <!-- Actions -->
      <div class="flex items-center justify-between pt-2">
        <button @click="handlePrev" type="button" class="px-4 py-2 rounded bg-red-600 text-white hover:bg-red-700">← Back</button>
        <a href="/dashboard" class="px-4 py-2 border rounded bg-white hover:bg-gray-50">Cancel</a>
        <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Next →</button>
      </div>
    </form>
  </div>
</template>


  