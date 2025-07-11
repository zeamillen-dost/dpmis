<script setup>
    import { ref, computed, onMounted, watch, } from 'vue';
    import { Head } from '@inertiajs/vue3';
    import Multiselect from 'vue-multiselect';
    import 'vue-multiselect/dist/vue-multiselect.min.css';
    import axios from 'axios';
    import Editor from '@tinymce/tinymce-vue';
    import AddnewButton from '@/Components/AddnewButton.vue';

    const props = defineProps({
      userInfo: Object,
      allUsers: Array,
      callProposalId: Number,
      selectedProposalType: Number,
      componentProjects: Array,
      goToMainStep: Function
    });
    const allUsers = ref(props.allUsers || []);

    const showSaveNextButton = computed(() => {
      return props.componentProjects.length >= 2;
    });
    const componentProjects = ref([...props.componentProjects || []]);
    console.log('👀 Passed componentProjects:', props.componentProjects);

    const proposalTypeMap = {
      1: 2, // R&D Program → R&D Project
      3: 4, // Non-R&D Program → Non-R&D Project
      5: 6, // Startup R&D Program → Startup R&D Project
      7: 7, // TECHNICOM (stays the same)
    };

    // Modal state
    const showModal = ref(false);



    // Form data for a new component project
    const form = ref({
      title: '',
      startDate: '',
      endDate: '',
      amount: '',
      projectSummary: '',
      institution_id: null,
      agency_role_description: '',
      selectedPillar: '',
      selectedThemes: '',
      selectedUserId: '',
      position: '',
      organization: '',
      department: '',
      phone: '',
      email: '',
      ongoingProjects: []
    });

    const selectedProposalType = ref('');
    const selectedProposalClassification = ref('1');
    const selectedPillar = ref('');
    const selectedThemes = ref('');
    watch(selectedPillar, () => {
      selectedThemes.value = '';
    });
    const projectTitle = ref('');
    const projectStartDate = ref(''); 
    const projectEndDate = ref('');
    const estimatedBudget = ref(0);
    const projectSummary = ref('');
    const isProgramType = computed(() =>
      [1, 3, 5].includes(Number(selectedProposalType.value))
    );
    const selectedProgram = ref({
      category: '',   // e.g., "agriculture"
      type: '',       // "Basic" or "Applied"
    });

    const leader = ref({
      firstName: '',
      middleName: '',
      lastName: '',
      suffix: '',
      position: '',
      organization: '',
      department: '',
      phone: '',
      email: '',
    });

    const wordCount = computed(() => computeWordCount(form.value.projectSummary || ''));
    const isOverLimit = computed(() => wordCount.value >= 100);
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
    const componentProposalType = computed(() => proposalTypeMap[props.selectedProposalType] || null);

    // Agencies and roles
    const agencies = ref([]);
    const proponentRoles = ref([]);
    const selectedAgency = ref(null);

    const onAgencySelected = (agency) => {
      form.value.institution_id = agency?.agency_id || null;
      selectedAgency.value = agency;
    };

    // Modal control
    function closeModal() {
      showModal.value = false;
      resetForm();
    }
    const categoryMap = {
    "Agriculture, Aquatic and Natural Resources": 1,
    "Health": 2,
    "Industry, Energy and Emerging Technology": 3,
    "Disaster Risk Reduction and Climate Change Adaptation": 4
    };

    const typeMap = {
      "Basic": 1,
      "Applied": 2
    };


    function resetForm() {
      form.value = {
        title: '',
        startDate: '',
        endDate: '',
        amount: '',
        summary: '',
        institution_id: null,
        agency_role_description: '',
        selectedPillar: '',
        selectedThemes: ''
      };
      selectedAgency.value = null;
    }

    async function saveProject() {
      try {
      const payload = {
          concept_id: props.concept?.concept_id || route().params.id,      
          submission_id: props.userInfo.submission_id || null,
          user_id: props.userInfo.id,
          call_proposal_id: props.callProposalId,
          proposal_type: componentProposalType.value,
          proposal_classification: selectedProposalClassification.value,
          public_title: isProgramType.value ? programTitle.value : projectTitle.value,
          target_start_date: isProgramType.value ? programStartDate.value : projectStartDate.value,
          target_completion_date: isProgramType.value ? programEndDate.value : projectEndDate.value,
          estimated_budgetary: isProgramType.value ? programAmount.value : estimatedBudget.value,
          descriptive_summary: form.value.projectSummary,
          user_department: form.value.department,
          user_role_responsibility: form.value.agency_role_description,
          cooperating_agency_id: form.value.institution_id,
          site_of_implementations: sitesOfImplementation.value.map(site => ({
            site: null,
            country_id: site.country,
            region_id: site.country == 177 ? site.region : null,
            province_id: site.country == 177 ? site.province : null,
            municipality_id: site.country == 177 ? site.municipality : null,
            barangay_id: site.country == 177 ? site.barangay : null,
            foreign_region: site.country != 177 ? site.foreign_region : null,
            foreign_province: site.country != 177 ? site.foreign_province : null,
            foreign_municipality: site.country != 177 ? site.foreign_municipality : null,
            foreign_barangay: site.country != 177 ? site.foreign_barangay : null,
            foreign_district: site.country != 177 ? site.foreign_district : null,
          })),

          pillars_id: selectedPillar.value,
          pareas_id: selectedThemes.value,
          overall_summary: projectSummary.value,
          program_id: categoryMap[selectedProgram.value.category] || null,
          program_type: typeMap[selectedProgram.value.type] || null,
          current_status: 1
          

        };
        const { data } = await axios.post('/api/component-project/save', payload);

        if (data.success) {
          componentProjects.value.push(data.data);
          
          setTimeout(() => {
            closeModal();
          }, 100);
        }
      } catch (error) {
        console.error('Error saving component project:', error);
      }
    }


    // Word count and validation
    function computeWordCount(text) {
      return text.replace(/<[^>]*>/g, '').trim().split(/\s+/).filter(w => w.length > 0).length;
    }

    // Locations fetch
    onMounted(async () => {
      try {
        const [agencyRes, roleRes, countryRes] = await Promise.all([
          axios.get('/api/agencies'),
          axios.get('/api/proponent_roles'),
          axios.get('/api/locations/countries')
        ]);
        agencies.value = agencyRes.data;
        proponentRoles.value = roleRes.data;
        countries.value = countryRes.data;

        if (selectedCountry.value === 177) {
          const res = await axios.get(`/api/locations/regions/177`);
          regions.value = res.data;
        }
      } catch (err) {
        console.error('Error on mounted:', err);
      }
    });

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

    // Sites of implementation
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
        country: '',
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

    const fullName = computed(() => {
      const u = props.userInfo?.user_data;
      if (!u) return '';
      return [u.first_name, u.middle_name, u.last_name, u.suffix_name].filter(Boolean).join(' ');
    });
    console.log('All Users:', props.allUsers);

    const selectedName = ref(fullName.value); // Default selected

  watch(() => form.value.selectedUser, (selectedUser) => {
    if (!selectedUser) return;

    form.value.selectedUserId = selectedUser.id;
    form.value.position = selectedUser.position || '';
    form.value.organization = selectedUser.organization || '';
    form.value.phone = selectedUser.phone || '';
    form.value.email = selectedUser.email || '';
    form.value.ongoingProjects = selectedUser.ongoing_projects || [];
  });


async function editProject(index) {
  const proj = componentProjects.value[index];
  console.log('proj.department:', proj.department);

  console.log("Editing project:", proj);

  // Project fields
  form.value.title = proj.title || '';
  form.value.startDate = proj.startDate?.split('T')[0] || '';
  form.value.endDate = proj.endDate?.split('T')[0] || '';
  form.value.amount = proj.amount || 0;
  form.value.projectSummary = proj.projectSummary || '';
  form.value.institution_id = proj.institution_id || null;
  form.value.agency_role_description = proj.agency_role_responsibility || proj.user_role_responsibility || '';
  form.value.selectedPillar = proj.selectedPillar || '';
  form.value.selectedThemes = proj.selectedThemes || '';
  form.value.selectedUserId = proj.selectedUserId || null;

  // Set user object (if using <Multiselect v-model="form.selectedUser">)
  form.value.selectedUser = allUsers.value.find(u => u.id === proj.selectedUserId) || null;

  // Fallback to department from user list if missing from proj
  const fallbackUser = allUsers.value.find(u => u.id === proj.selectedUserId);

  form.value.position = proj.position || fallbackUser?.position || '';
  form.value.organization = proj.organization || fallbackUser?.organization || '';
  form.value.department = proj.department || fallbackUser?.department || '';
  form.value.phone = proj.phone || fallbackUser?.phone || '';
  form.value.email = proj.email || fallbackUser?.email || '';
  form.value.ongoingProjects = proj.ongoingProjects || fallbackUser?.ongoing_projects || [];

  // Leader dropdown + agency dropdown
  if (proj.institution_id) {
    selectedAgency.value = agencies.value.find(a => a.agency_id === proj.institution_id) || null;
  }

  // Set standalone refs
  projectTitle.value = proj.title || '';
  projectStartDate.value = proj.startDate?.split('T')[0] || '';
  projectEndDate.value = proj.endDate?.split('T')[0] || '';
  estimatedBudget.value = proj.amount || 0;
  projectSummary.value = proj.projectSummary || '';
  selectedPillar.value = proj.selectedPillar || '';
  selectedThemes.value = proj.selectedThemes || '';

  // Handle Program ID and Type
  selectedProgram.value = {
    category: Object.keys(categoryMap).find(key => categoryMap[key] === proj.program_id) || '',
    type: Object.keys(typeMap).find(key => typeMap[key] === proj.program_type) || ''
  };

  // Handle location
  if (proj.site) {
    const site = { ...proj.site, provinces: [], municipalities: [], barangays: [] };
    sitesOfImplementation.value = [site];

    if (site.region) {
      const res = await axios.get(`/api/locations/provinces/${site.region}`);
      site.provinces = res.data;
    }

    if (site.province) {
      const res = await axios.get(`/api/locations/municipalities/${site.province}`);
      site.municipalities = res.data;
    }

    if (site.municipality) {
      const res = await axios.get(`/api/locations/barangays/${site.municipality}`);
      site.barangays = res.data;
    }
  }

  showModal.value = true;
}

watch(() => showModal, (newVal) => {
  if (newVal) {
    // Clear form values
    projectTitle.value = ''
    projectStartDate.value = ''
    projectEndDate.value = ''
    estimatedBudget.value = ''
    form.projectSummary = ''
    form.selectedUser = null
    form.position = ''
    form.organization = ''
    form.department = ''
    form.phone = ''
    form.email = ''
    form.ongoingProjects = []
    selectedAgency.value = null
    form.agency_role_description = ''
    sitesOfImplementation.value = [
      { country: '', region: '', province: '', municipality: '', barangay: '' }
    ]
    selectedProgram.value = null
    selectedPillar.value = null
    selectedThemes.value = null
  }
})

const emit = defineEmits(['goToNextStep']);

</script>


  <template>
      <div class="mb-4 border rounded shadow p-6">
          <div class="flex justify-between items-center mb-4">
          <h2 class="text-lg font-bold">Component Projects</h2>
          <AddnewButton @click="showModal = true" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
            New Component Project
          </AddnewButton>
          </div>
          <div class="bg-yellow-50 border border-yellow-300 p-4 text-medium text-gray-700 rounded">
                      <strong class="block text-red-700 mb-2">
                      ⚠ Please be advised that the program must contain a <strong> minimum of two (2) component projects</strong>. Failure to comply with this requirement may affect the evaluation and approval process.
                      </strong>
          </div><br>

          <template v-if="componentProjects.length">
            <table class="w-full text-sm border mt-4">
              <thead class="bg-blue-100 text-left">
                <tr>
                  <th class="px-4 py-2 border">Project Title</th>
                  <th class="px-4 py-2 border">Start Date</th>
                  <th class="px-4 py-2 border">End Date</th>
                  <th class="px-4 py-2 border">Budget (₱)</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(proj, index) in componentProjects"
                  :key="index"
                  class="hover:bg-blue-50 cursor-pointer"
                  @click="editProject(index)"
                >
                  <td class="px-4 py-2 border text-blue-700 underline">{{ proj.title }}</td>
                  <td class="px-4 py-2 border">{{ proj.startDate?.split('T')[0] }}</td>
                  <td class="px-4 py-2 border">{{ proj.endDate?.split('T')[0] }}</td>
                  <td class="px-4 py-2 border">₱{{ proj.amount?.toLocaleString() }}</td>
                </tr>
              </tbody>
            </table>

            <!-- Save and Next button -->
             <div class="flex justify-end gap-4 pt-6" v-if="componentProjects.length >= 2">
                <button type="button" @click="emit('goToNextStep')" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                  Save and Next →
                </button>
              </div>
          </template>

          <template v-else>
            <p class="text-gray-500 mt-4">No component projects added yet.</p>
          </template>


          <!-- Modal -->
          <div v-if="showModal" class="fixed inset-0 z-50 bg-black bg-opacity-40 flex items-center justify-center p-4 overflow-auto"  v-cloak>
              <!-- Modal Box -->
              <div class="bg-white w-full max-w-[90rem] md:max-w-[80%] xl:max-w-[75%] max-h-[90vh] overflow-y-auto rounded-xl p-8 relative shadow-xl">
                  <!-- Close Button -->
                  <button @click="closeModal" class="absolute top-4 right-6 text-gray-600 hover:text-black text-xl">
                  &times;
                  </button>

                  <!-- Modal Header -->
                  <h3 class="text-2xl font-bold mb-6">New Component Project</h3>

                  <!-- SECTION I -->
                  <div class="border rounded shadow mb-6 p-6">
                      <div class="bg-blue-100 px-4 py-2 rounded mb-4">
                          <h4 class="text-lg font-semibold text-blue-900">I. CONCEPT PROJECT PROPOSAL SUMMARY INFORMATION</h4>
                      </div>

                      <!-- Project Title -->
                      <div class="mb-4">
                          <label class=" text-medium font-medium text-black-700">Project Title<span class="text-red-500">*</span></label>
                          <input v-model="projectTitle" type="text" class="w-full border rounded p-2" />
                      </div>

                      <!-- Project Duration -->
                      <div class="mb-4">
                          <label class=" text-medium font-medium text-black-700">Project Duration<span class="text-red-500">*</span></label>
                          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                              <div>
                              <label class=" text-xs text-gray-600 mb-1">Start Date</label>
                              <input type="date" v-model="projectStartDate" class="w-full border rounded p-2" />
                              </div>
                              <div>
                              <label class=" text-xs text-gray-600 mb-1">End Date</label>
                              <input type="date" v-model="projectEndDate" class="w-full border rounded p-2" />
                              </div>
                          </div>
                      </div>

                      <!-- Budget -->
                      <div class="mb-4">
                          <label class=" text-medium font-medium text-black-700">Estimated Budgetary Requirement<span class="text-red-500">*</span></label>
                          <input type="number" v-model="estimatedBudget" class="w-full border rounded p-2" min="0" step="any" />
                      </div>

                      <!-- Descriptive Summary -->
                      <div class="mb-4">
                          <label class=" text-medium font-medium text-black-700">
                              Descriptive Summary (maximum of 100 words)<span class="text-red-500">*</span>
                          </label>
                          <Editor v-model="form.projectSummary" :tinymce-script-src="'/tinymce/tinymce.min.js'"
                              :init="{
                                height: 300,
                                menubar: false,
                                plugins: 'lists link image table code wordcount',
                                toolbar: 'undo redo | bold italic underline | bullist numlist | link | removeformat',
                                branding: false,
                                setup(editor) {
                                  editor.on('Paste', (e) => {
                                    const pastedText = (e.clipboardData || e.originalEvent.clipboardData).getData('text/plain');
                                    const words = pastedText.trim().split(/\s+/).filter(word => word.length > 0);
                                    const existingText = editor.getContent({ format: 'text' });
                                    const existingWords = existingText.trim().split(/\s+/).filter(w => w.length > 0);
                                    const remaining = 100 - existingWords.length;
                                    if (remaining <= 0) {
                                      e.preventDefault();
                                      return;
                                    }
                                    const allowedWords = words.slice(0, remaining).join(' ');
                                    e.preventDefault();
                                    editor.insertContent(`<p>${allowedWords}</p>`);
                                  });

                                  editor.on('input', () => {
                                    const text = editor.getContent({ format: 'text' });
                                    const words = text.trim().split(/\s+/).filter(word => word.length > 0);
                                    if (words.length > 100) {
                                      const trimmed = words.slice(0, 100).join(' ');
                                      editor.setContent(`<p>${trimmed.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>`);
                                    }
                                  });
                                }
                              }"
                            />

                          <p class="text-medium mt-1" :class="isOverLimit ? 'text-red-600' : 'text-gray-600'">
                            {{ wordCount }} / 100 words
                          </p>
                          <p v-if="isOverLimit" class="text-medium text-red-600">
                            ⚠️ You’ve reached the 100-word limit.
                          </p>
                      </div>
                  </div>
                  <div class="border rounded shadow mb-6 p-6">
                      <!-- SECTION II -->
                      <div class="bg-blue-100 px-4 py-2 rounded mb-4">
                      <h4 class="text-lg font-semibold text-blue-900">II. PROJECT LEADER PROFILE</h4>
                      </div>
                      <div class="mb-6 space-y-6">
                          <Multiselect v-model="form.selectedUser" :options="allUsers.sort((a, b) => a.full_name.localeCompare(b.full_name))" :searchable="true" :close-on-select="true":clear-on-select="false" placeholder="Select Name" label="full_name" track-by="id" class="w-full"/>

                          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Position <span class="text-red-500">*</span></label>
                                  <input v-model="form.position" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed  " placeholder="Position" readonly  />
                              </div>
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Organization <span class="text-red-500">*</span></label>
                                  <input v-model="form.organization" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed " placeholder="Organization" readonly />
                              </div>
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Department / Division <span class="text-red-500">*</span></label>
                                  <input v-model="form.department" class="border rounded p-2 w-full" placeholder="Department / Division" />
                              </div>
                          </div>

                          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                                  <input type="number" v-model="form.phone" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed " placeholder="e.g. 0917XXXXXXX"  readonly/>
                              </div>
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Email <span class="text-red-500">*</span></label>
                                  <input type="email" v-model="form.email" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed " placeholder="e.g. name@email.com" readonly />
                              </div>
                          </div>
                      </div>

                      <div>
                        <div class="flex justify-between items-center mb-1">
                          <label class="font-medium">
                            Ongoing Projects
                          </label>
                        </div>

                        <table v-if="form.ongoingProjects && form.ongoingProjects.length" class="min-w-full border border-gray-300 text-medium mt-4">
                          <thead class="bg-gray-100 text-left">
                            <tr>
                              <th class="border border-gray-300 px-3 py-2">Title of the Project</th>
                              <th class="border border-gray-300 px-3 py-2">Funding Agency</th>
                              <th class="border border-gray-300 px-3 py-2">Involvement in the Project</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr v-for="(project, index) in form.ongoingProjects" :key="index" class="bg-white">
                              <td class="border border-gray-300 px-3 py-2">{{ project.title }}</td>
                              <td class="border border-gray-300 px-3 py-2">{{ project.agency }}</td>
                              <td class="border border-gray-300 px-3 py-2">{{ project.involvement }}</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>

                  </div>

                  <!-- SECTION III -->
                  <div class="border rounded shadow mb-6 p-6">
                      <div class="bg-blue-100 px-4 py-2 rounded mb-4">
                          <h4 class="text-lg font-semibold text-blue-900">III. PROJECT PROFILE</h4>
                      </div>

                      <div class="mb-4 border rounded shadow">
                          <!-- Cooperating Agencies -->
                          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                                              <div>
                                                  <label class=" font-medium mb-1">Cooperating Agency/ies <span class="text-red-500">*</span></label>
                                                  <Multiselect id="institution_id" name="institution_id" class="w-full" :options="agencies" :searchable="true" :close-on-select="true" :clear-on-select="false":preserve-search="true" placeholder="Select Primary Institution" label="title" track-by="agency_id" :model-value="selectedAgency" @update:modelValue="onAgencySelected"/>
                                              </div>

                                              <div>
                                                  <label class=" font-medium mb-1">Role/Responsibility<span class="text-red-500">*</span></label>
                                                  <textarea rows="2" class="w-full border rounded p-2" placeholder="Include role/responsibility"v-model="form.agency_role_description"></textarea>
                                              </div>
                          </div>
                      <!-- Site of Implementation -->
                      <div class="flex justify-between items-center mb-1">
                          <label class=" font-medium">
                              Site(s) of Implementation <span class="text-red-500">*</span>
                          </label>
                          <AddnewButton label="New Site(s) of Implementation" @click="addSite">
                              Another Site of Implementation
                          </AddnewButton>
                      </div>
                        <div v-for="(site, index) in sitesOfImplementation" :key="index" class="mb-4 border p-4 rounded-md">
                          <template v-if="site">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">

                              <!-- Country -->
                              <div>
                                <label class="text-medium font-medium text-gray-700">
                                  Country <span class="text-red-500">*</span>
                                </label>
                                <select v-model="site.country" class="w-full border rounded p-2">
                                  <option value="">Select Country</option>
                                  <option v-for="country in countries" :key="country.country_id" :value="country.country_id">
                                    {{ country.title }}
                                  </option>
                                </select>
                              </div>

                              <!-- IF Philippines -->
                              <template v-if="site.country == 177">
                                <!-- Region -->
                                <div>
                                  <label>Region <span class="text-red-500">*</span></label>
                                  <select v-model="site.region" @change="onRegionChange(site)" class="w-full border rounded p-2">
                                    <option value="">Select Region</option>
                                    <option v-for="region in regions" :key="region.region_id" :value="region.region_id">
                                      {{ region.title }}
                                    </option>
                                  </select>
                                </div>

                                <!-- Province -->
                                <div>
                                  <label>Province <span class="text-red-500">*</span></label>
                                  <select v-model="site.province" @change="onProvinceChange(site)" class="w-full border rounded p-2">
                                    <option value="">Select Province</option>
                                    <option v-for="province in site.provinces" :key="province.province_id" :value="province.province_id">
                                      {{ province.title }}
                                    </option>
                                  </select>
                                </div>

                                <!-- Municipality -->
                                <div>
                                  <label>Municipality <span class="text-red-500">*</span></label>
                                  <select v-model="site.municipality" @change="onMunicipalityChange(site)" class="w-full border rounded p-2">
                                    <option value="">Select Municipality</option>
                                    <option v-for="muni in site.municipalities" :key="muni.municipality_id" :value="muni.municipality_id">
                                      {{ muni.title }}
                                    </option>
                                  </select>
                                </div>

                                <!-- Barangay -->
                                <div>
                                  <label>Barangay <span class="text-red-500">*</span></label>
                                  <select v-model="site.barangay" class="w-full border rounded p-2">
                                    <option value="">Select Barangay</option>
                                    <option v-for="b in site.barangays" :key="b.barangay_id" :value="b.barangay_id">
                                      {{ b.title }}
                                    </option>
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
                                  <input v-model="site.foreign_barangay" type="text" class="w-full border rounded p-2" placeholder="Put N/A if not applicable" />
                                </div>
                              </template>
                            </div>
                          </template>
                        </div>

                        <!-- R&D Program -->
                          <div>
                            <label class="block font-medium mb-1">R&D Program<span class="text-red-500">*</span></label>
                            <table class="w-full border text-medium">
                              <thead>
                                <tr class="bg-gray-100">
                                  <th class="border px-2 py-1 text-left">Program</th>
                                  <th class="border px-2 py-1 text-center" >Basic</th>
                                  <th class="border px-2 py-1 text-center">Applied</th>
                                </tr>
                              </thead>
                                <tbody>
                                  <tr>
                                    <td class="border px-2 py-1">a) Agriculture, Aquatic and Natural Resources</td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Basic' }" v-model="selectedProgram" />
                                    </td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Applied' }" v-model="selectedProgram" />
                                    </td>
                                  </tr>
                                  <tr>
                                    <td class="border px-2 py-1">b) Health</td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Health', type: 'Basic' }" v-model="selectedProgram" />
                                    </td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Health', type: 'Applied' }" v-model="selectedProgram" />
                                    </td>
                                  </tr>
                                  <tr>
                                    <td class="border px-2 py-1">c) Industry, Energy and Emerging Technology</td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Basic' }" v-model="selectedProgram" />
                                    </td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Applied' }" v-model="selectedProgram" />
                                    </td>
                                  </tr>
                                  <tr>
                                    <td class="border px-2 py-1">d) Disaster Risk Reduction and Climate Change Adaptation</td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Basic' }" v-model="selectedProgram" />
                                    </td>
                                    <td class="border px-2 py-1 text-center">
                                      <input type="radio" :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Applied' }" v-model="selectedProgram" />
                                    </td>
                                  </tr>
                                </tbody>


                            </table>
                          </div>

                          <div class="flex flex-col md:flex-row gap-8 mb-4">
                            <!-- DOST Pillar Pursued -->
                            <div class="flex-1">
                              <label class="block font-medium text-black-700 mb-2">
                                DOST Pillar Pursued <span class="text-red-500">*</span>
                              </label>
                              <div class="space-y-2 pl-2">
                                <label class="flex items-center gap-2">
                                  <input type="radio" value="1" v-model="selectedPillar" /> Human Wellbeing
                                </label>
                                <label class="flex items-center gap-2">
                                  <input type="radio" value="2" v-model="selectedPillar" /> Wealth Creation
                                </label>
                                <label class="flex items-center gap-2">
                                  <input type="radio" value="3" v-model="selectedPillar" /> Wealth Protection
                                </label>
                                <label class="flex items-center gap-2">
                                  <input type="radio" value="4" v-model="selectedPillar" /> Sustainability
                                </label>
                              </div>
                            </div>

                            <!-- Thematic Areas Covered -->
                            <div class="flex-1" v-if="selectedPillar">
                              <label class="block font-medium text-black-700 mb-2">
                                DOST Thematic Areas Covered <span class="text-red-500">*</span>
                              </label>

                              <div class="grid grid-cols-1 gap-y-2 pl-2">
                                <template v-if="selectedPillar === '1'">
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="1" />
                                    Learning, Education, and Culture
                                  </label>
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="2" />
                                    Health and Wellbeing
                                  </label>
                                </template>

                                <template v-else-if="selectedPillar === '2'">
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="3" />
                                    Food and Agriculture
                                  </label>
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="4" />
                                    Industrial Solutions and Competitiveness
                                  </label>
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="5" />
                                    Transport and Mobility
                                  </label>
                                </template>

                                <template v-else-if="selectedPillar === '3'">
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="6" />
                                    Environment and Natural Resources
                                  </label>
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="7" />
                                    Climate, Disaster Resilience, and Human Security
                                  </label>
                                </template>

                                <template v-else-if="selectedPillar === '4'">
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="8" />
                                    Energy and Utilities System
                                  </label>
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="9" />
                                    STI Governance
                                  </label>
                                </template>
                              </div>
                            </div>
                          </div>
                        </div>
                      <!-- Modal Footer -->
                      <div class="mt-8 flex justify-end">
                          <button @click="saveProject" class="px-6 py-3 bg-green-600 text-white font-semibold rounded hover:bg-green-700 transition">
                              Save Component
                          </button>
                      </div>
                  </div>
              </div>
          </div>
      </div>
  </template>

