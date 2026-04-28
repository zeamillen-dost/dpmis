<script setup>
  import { ref, computed, onMounted, watch, nextTick, watchEffect} from 'vue';
  import { Head, router, usePage} from '@inertiajs/vue3';
  import Multiselect from 'vue-multiselect';
  import 'vue-multiselect/dist/vue-multiselect.min.css';
  import axios from 'axios';
  import Editor from '@tinymce/tinymce-vue';
  import AddnewButton from '@/Components/AddnewButton.vue';
  import Swal from 'sweetalert2';

const props = defineProps({
  userInfo: Object,
  allUsers: Array,
  callProposalId: Number,
  selectedProposalType: { type: Number, required: true },
  componentProjects: Array,
  goToMainStep: Function,
  concept: { type: Object, default: () => ({}) },
  programId: { type: [Number, String, null], default: null },
})

const emit = defineEmits(['goToNextStep']);

const page = usePage()
const resolvedConceptId = ref(null)

// ✅ Watch for changes in props or URL
watchEffect(() => {
  // 1️⃣ Highest priority — from props
  if (props.programId && Number(props.programId)) {
    resolvedConceptId.value = Number(props.programId)
    return
  }
  if (props.concept?.concept_id && Number(props.concept.concept_id)) {
    resolvedConceptId.value = Number(props.concept.concept_id)
    return
  }

  // 2️⃣ Fallback — from URL (works even after reload)
  const urlPath = window.location.pathname || page.url || ''
  // This will match "/concept/add/128" or "/concept/add/128/"
  const match = urlPath.match(/\/concept\/add\/(\d+)/)
  if (match && match[1]) {
    resolvedConceptId.value = Number(match[1])
  }
})



const isReadyToShowProjects = ref(false)
    const allUsers = computed(() => Array.isArray(props.allUsers) ? props.allUsers : []);

    const showSaveNextButton = computed(() => componentProjects.value.length >= 2);

    const componentProjects = ref([...props.componentProjects || []]);
    const proposalTypeMap = {
      1: 2, // R&D Program → R&D Project
      3: 4, // Non-R&D Program → Non-R&D Project
      5: 6, // Startup R&D Program → Startup R&D Project
      7: 7, // TECHNICOM (stays the same)
    };

    // Modal state
    const showModal = ref(false);

    const savedConceptId = ref(null)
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
      selectedUser: null, // ✅ ADD THIS
      position: '',
      organization: '',
      department: '',
      phone: '',
      email: '',
      ongoingProjects: []
    });

    function hydrateLeaderFromUser(user) {
      if (!user) return;

      const ud = user.user_data ?? user; // depends sa shape ng allUsers payload

      form.value.selectedUserId = user.id ?? form.value.selectedUserId;

      form.value.position = ud.position ?? user.position ?? '';
      form.value.organization = ud.organization ?? user.organization ?? '';
      form.value.department = ud.department ?? user.department ?? '';
      form.value.phone = ud.contact_number ?? user.phone ?? '';
      form.value.email = user.email ?? ud.email ?? '';
      form.value.ongoingProjects = user.ongoing_projects ?? user.ongoingProjects ?? [];
    }

    // when user is picked from multiselect
    watch(
      () => form.value.selectedUser,
      (u) => hydrateLeaderFromUser(u)
    );

    // ✅ IMPORTANT: if editing sets selectedUserId first while options are still loading,
    // this watcher backfills selectedUser once options are available
    watch(
      [() => form.value.selectedUserId, allUsers],
      ([id, users]) => {
        if (!id) return;
        if (form.value.selectedUser && Number(form.value.selectedUser.id) === Number(id)) return;

        const u = users.find(x => Number(x.id) === Number(id));
        if (u) {
          form.value.selectedUser = u;
          hydrateLeaderFromUser(u);
        }
      },
      { immediate: true }
    );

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
    const isProgramType = computed(() => [1, 3, 5].includes(Number(props.selectedProposalType)));
    const selectedProgram = ref({
      category: '',   // e.g., "agriculture"
      type: '',       // "Basic" or "Applied"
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
    const componentProposalType = ref(Number(props.selectedProposalType || 0));
    const programAmount = ref(0);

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
        projectSummary: '',
        institution_id: null,
        agency_role_description: '',
        selectedPillar: '',
        selectedThemes: ''
      };
      selectedAgency.value = null;
    }
  const libEntries = ref([])
  const calculateYears = () => {
    const startDate = new Date(projectStartDate.value)
    const endDate = new Date(projectEndDate.value)

    if (isNaN(startDate.getTime()) || isNaN(endDate.getTime())) return

    const startYear = startDate.getFullYear()
    const endYear = endDate.getFullYear()

    const numYears = endYear - startYear
    const years = []

    for (let i = 0; i < numYears; i++) {
      const fromYear = startYear + i
      const toYear = fromYear + 1
      years.push({
        yearLabel: `Year ${i + 1}`,
        yearValue: `${fromYear}-${toYear}`,
        estimatedBudget: 0
      })
    }

    libEntries.value = years
  }

   // Automatically recalculate LIB years if dates change
  watch([projectStartDate, projectEndDate], calculateYears, { immediate: true })

  // Totals
    const totalBudget = computed(() =>
      libEntries.value.reduce((sum, lib) => sum + parseFloat(lib.estimatedBudget || 0), 0)
    )

    const saveEstimatedBudget = () => {
      if (editingIndex.value !== null) {
        libEntries.value[editingIndex.value] = {
          ...libEntries.value[editingIndex.value],
          estimatedBudget: parseFloat(modalData.value.estimatedBudget || 0)
        }
      }
      isModalOpen.value = false
    }

    function validateComponentForm() {
      const errors = [];

      // Section I
      if (!projectTitle.value.trim()) errors.push("Project Title is required.");
      if (!projectStartDate.value) errors.push("Start Date is required.");
      if (!projectEndDate.value) errors.push("End Date is required.");
      if (!form.value.projectSummary || !form.value.projectSummary.trim()) errors.push("Principal Research Question is required.");

      // Section II – Project Leader
      if (!form.value.selectedUserId) errors.push("Project Leader must be selected.");
      if (!form.value.department?.trim()) errors.push("Department is required.");
      if (!form.value.phone?.trim()) errors.push("Phone Number is required.");
      if (!form.value.email?.trim()) errors.push("Email is required.");

      // Section III – Project Profile
      if (!form.value.institution_id) errors.push("Cooperating Agency is required.");
      if (!form.value.agency_role_description?.trim()) errors.push("Role/Responsibility is required.");

      // Site(s) of Implementation
      const firstSite = sitesOfImplementation.value[0];
      if (!firstSite.country) errors.push("Country is required in Site(s) of Implementation.");
      if (firstSite.country == 177) {
        if (!firstSite.region) errors.push("Region is required for local sites.");
        if (!firstSite.province) errors.push("Province is required for local sites.");
        if (!firstSite.municipality) errors.push("Municipality is required for local sites.");
        if (!firstSite.barangay) errors.push("Barangay is required for local sites.");
      }

      // Type of Project
      if (!selectedProjectType.value) errors.push("Type of Project is required.");

      // R&D Program
      if ([1, 2].includes(Number(props.selectedProposalType))) {
        if (!selectedProgram.value.category || !selectedProgram.value.type)
          errors.push("R&D Program selection is required for R&D proposals.");
      }

      // Pillars / Thematic Areas
      if (!selectedPillar.value) errors.push("DOST Pillar Pursued is required.");
      if (!selectedThemes.value) errors.push("DOST Thematic Area is required.");

      // Show errors if any
      if (errors.length > 0) {
        Swal.fire({
          icon: "warning",
          title: "Incomplete Fields",
          html: `<ul class="text-left">${errors.map(e => `<li>• ${e}</li>`).join('')}</ul>`,
        });
        return false;
      }
      return true;
    }


    const isSavingProject = ref(false);
   async function saveProject() {
      if (!validateComponentForm()) return;

      // 🔒 prevent double-clicks
      if (isSavingProject.value) return;
      isSavingProject.value = true;

      try {
        const conceptId = currentEditConceptId.value ?? null;
        const parentConceptId = resolvedConceptId.value;
        const programData = selectedProgram.value || {};

        const payload = {
          concept_id: conceptId,
          reference_id: parentConceptId,
          submission_id: props.userInfo.submission_id || null,
          user_id: form.value.selectedUserId || form.value.selectedUser?.id || props.userInfo.id,
          call_proposal_id: props.callProposalId,
          proposal_type: componentProposalType.value,
          proposal_classification: selectedProposalClassification.value,
          public_title: projectTitle.value,
          target_start_date: projectStartDate.value,
          target_completion_date: projectEndDate.value,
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
            // foreign_district: site.country != 177 ? site.foreign_district : null,
          })),
          pillars_id: selectedPillar.value,
          pareas_id: selectedThemes.value,
          overall_summary: proposalSummary.value,
          program_id: categoryMap[programData.category] || null,
          program_type: typeMap[programData.type] || null,
          current_status: 1,
          type_of_project: selectedProjectType.value != null ? Number(selectedProjectType.value) : null,

        };

        const postRes = await axios.post('/api/component-project/save', payload);

        if (postRes.data?.success) {
          savedConceptId.value = postRes.data.component_id || postRes.data.data?.concept_id;

          const refreshed = await axios.get(
            `/api/concept/${parentConceptId}/component-projects`,
            { params: { _: Date.now() } }
          );

          componentProjects.value = (refreshed.data.projects || []).map(normalizeProject);
          isReadyToShowProjects.value = true;

          await Swal.fire({
            icon: 'success',
            title: conceptId ? 'Component Updated' : 'Details Saved',
            text: conceptId
              ? 'The component project has been updated successfully.'
              : 'Proceed to Estimated Budgetary.',
          });

          // switch to LIB tab
          modalTab.value = 'lib';

          // clear editing state
          isEditingComponent.value = false;
          currentEditConceptId.value = savedConceptId.value;
        }
      } catch (error) {
        console.error('Error saving component project:', error);
        Swal.fire({
          icon: 'error',
          title: 'Save Failed',
          text: 'An error occurred while saving the component.',
        });
      } finally {
        // 🔓 re-enable button
        isSavingProject.value = false;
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

    function onCountryChange(site) {
      if (site.country != 177) {
        site.region = '';
        site.province = '';
        site.municipality = '';
        site.barangay = '';
        site.provinces = [];
        site.municipalities = [];
        site.barangays = [];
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
        // foreign_district: '',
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
        // foreign_district: '',
      });
    }

    const fullName = computed(() => {
      const u = props.userInfo?.user_data;
      if (!u) return '';
      return [u.first_name, u.middle_name, u.last_name, u.suffix_name].filter(Boolean).join(' ');
    });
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

    function resetForCreate() {
      form.value = {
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
        selectedUser: null, // ✅ ADD THIS
        position: '',
        organization: '',
        department: '',
        phone: '',
        email: '',
        ongoingProjects: []
      };
      selectedAgency.value = null;
      projectTitle.value = '';
      projectStartDate.value = '';
      projectEndDate.value = '';
      estimatedBudget.value = 0;
      projectSummary.value = '';
      selectedPillar.value = '';
      selectedThemes.value = '';
      proposalSummary.value = '';
      sitesOfImplementation.value = [{
        country: 177, region: '', province: '', municipality: '', barangay: '',
        provinces: [], municipalities: [], barangays: [],
        foreign_region: '', foreign_province: '', foreign_municipality: '',
        foreign_barangay: '', 
        // foreign_district: ''
      }];
      // selectedProgram.value = { category: '', type: '' };
    }

    const openCreateModal = () => {
      resetForCreate();
      modalTab.value = 'details';
      showModal.value = true;
      isEditingComponent.value = false;
      currentEditConceptId.value = null;

      const numType = Number(props.selectedProposalType);
      if ([1, 2].includes(numType)) {
        selectedProjectType.value = 1; // force check R&D
      } else {
        selectedProjectType.value = null;
      }
    }





    function normalizePillar(val) {
      if (val === undefined || val === null || val === '') return '';
      return String(val); // radios compare as strings
    }

    function normalizeThemes(val) {
      if (Array.isArray(val)) return String(val[0] ?? '');
      if (val === undefined || val === null) return '';
      return String(val);
    }

    async function hydratePhListsForSite(site) {
      if (site.country !== 177) return;

      if (site.region) {
        site.provinces = (await axios.get(`/api/locations/provinces/${site.region}`)).data;
      }

      if (site.province) {
        site.municipalities = (await axios.get(`/api/locations/municipalities/${site.province}`)).data;
      }

      if (site.municipality) {
        site.barangays = (await axios.get(`/api/locations/barangays/${site.municipality}`)).data;
      }
    }


    watch(() => selectedThemes.value, (val) => {
      form.value.selectedThemes = val;
    });

    watch(() => form.value.selectedThemes, (val) => {
      selectedThemes.value = val;
    });
    const proposalSummary = ref('');
async function editProject(index) {
  const proj = componentProjects.value[index];

  if (!proj) return;

  currentEditConceptId.value = proj.concept_id ?? proj.id ?? savedConceptId.value ?? null;
  savedConceptId.value = currentEditConceptId.value;
  isEditingComponent.value = true;

  const toDateOnly = (v) => (v ? String(v).split(/[T ]/)[0] : '');

  // ✅ capture saved values FIRST (so we can re-apply after watchers/hydration)
  const savedDept = String(
    proj.department ?? proj.user_department ?? ''
  ).trim();

  const savedTypeRaw = proj.type_of_project ?? null;
  const savedType = (savedTypeRaw !== null && savedTypeRaw !== undefined)
    ? Number(savedTypeRaw)
    : null;

  // ✅ always read from the keys your API returns
  const descriptive =
    proj.descriptive_summary ??
    proj.descriptiveSummary ??
    proj.projectSummary ??
    '';

  const overall =
    proj.overall_summary ??
    proj.proposalSummary ??
    '';

  // ✅ set BOTH editors first
  form.value.projectSummary = descriptive; // Principal Research Question (100 words)
  proposalSummary.value = overall;         // Project Summary editor

  // ✅ basic fields
  form.value.title = proj.title || '';
  form.value.startDate = toDateOnly(proj.startDate);
  form.value.endDate = toDateOnly(proj.endDate);
  form.value.amount = proj.amount || 0;
  form.value.institution_id = proj.institution_id || null;
  form.value.agency_role_description =
    proj.agency_role_responsibility || proj.user_role_responsibility || '';

  projectTitle.value = proj.title || '';
  projectStartDate.value = toDateOnly(proj.startDate);
  projectEndDate.value = toDateOnly(proj.endDate);
  estimatedBudget.value = proj.amount || 0;

  // ✅ leader
  form.value.selectedUserId = proj.user_id || proj.selectedUserId || null;
  const fallbackUser =
    allUsers.value.find(u => Number(u.id) === Number(form.value.selectedUserId)) || null;

  form.value.selectedUser = fallbackUser;
  hydrateLeaderFromUser(fallbackUser); // ⚠️ may overwrite department via user_data

  // ✅ override AFTER hydrateLeaderFromUser so saved project values win (first pass)
  form.value.position = proj.position || fallbackUser?.position || '';
  form.value.organization = proj.organization || fallbackUser?.organization || '';
  form.value.department =
    savedDept || form.value.department || fallbackUser?.department || '';
  form.value.phone = proj.phone || fallbackUser?.phone || '';
  form.value.email = proj.email || fallbackUser?.email || '';
  form.value.ongoingProjects = proj.ongoingProjects || fallbackUser?.ongoing_projects || [];

  // ✅ type of project (radio is 1..4; DB sometimes stores 0)
  selectedProjectType.value =
    (savedType >= 1 && savedType <= 4) ? savedType : null;

  // ✅ agencies
  if (!agencies.value?.length) {
    const agencyRes = await axios.get('/api/agencies');
    agencies.value = agencyRes.data;
  }
  selectedAgency.value = form.value.institution_id
    ? (agencies.value.find(a => a.agency_id === form.value.institution_id) || null)
    : null;

  // ✅ pillars/themes
  const normalizePillar = (v) => (v === undefined || v === null || v === '' ? '' : String(v));
  const normalizeThemes = (v) => (Array.isArray(v) ? String(v[0] ?? '') : (v ?? '') + '');
  const pillar = normalizePillar(proj.pillars_id ?? proj.selectedPillar ?? '');
  const themes = normalizeThemes(proj.pareas_id ?? proj.selectedThemes ?? '');

  selectedPillar.value = pillar;
  selectedThemes.value = themes;
  form.value.selectedPillar = pillar;
  form.value.selectedThemes = themes;

  // ✅ program selection
  selectedProgram.value = {
    category: Object.keys(categoryMap).find(k => categoryMap[k] === proj.program_id) || '',
    type: Object.keys(typeMap).find(k => typeMap[k] === proj.program_type) || ''
  };

  // ✅ sites
  const sitesSrc = proj.sitesOfImplementation ?? proj.site_of_implementations ?? [];
  let incomingSites = [];

  if (Array.isArray(sitesSrc) && sitesSrc.length) {
    incomingSites = sitesSrc.map(s => ({
      country: s.country_id ?? s.country ?? 177,
      region: s.region_id ?? s.region ?? '',
      province: s.province_id ?? s.province ?? '',
      municipality: s.municipality_id ?? s.municipality ?? '',
      barangay: s.barangay_id ?? s.barangay ?? '',
      foreign_region: s.foreign_region ?? '',
      foreign_province: s.foreign_province ?? '',
      foreign_municipality: s.foreign_municipality ?? '',
      foreign_barangay: s.foreign_barangay ?? '',
      provinces: [], municipalities: [], barangays: [],
    }));
  }

  sitesOfImplementation.value = incomingSites.length ? incomingSites : [{
    country: 177, region: '', province: '', municipality: '', barangay: '',
    provinces: [], municipalities: [], barangays: [],
    foreign_region: '', foreign_province: '', foreign_municipality: '',
    foreign_barangay: '',
  }];

  for (const site of sitesOfImplementation.value) {
    await hydratePhListsForSite(site);
  }

  await nextTick();

  // ✅ FINAL OVERRIDE (wins vs watchers + DOM patch timing)
  form.value.department = savedDept || form.value.department || '';
  selectedProjectType.value = (savedType >= 1 && savedType <= 4) ? savedType : null;

  // ✅ LIB
  let rows = getEstimatedBudgetRows(proj);

  if (!rows.length && proj.concept_id) {
    try {
      const { data } = await axios.get(`/api/component-project/${proj.concept_id}/lib`, {
        params: { _: Date.now() }
      });
      rows = data.estimatedBudgetary || [];
      proj.estimatedBudgetary = rows;
      proj.computedAmount = data.computedAmount;
    } catch (e) {
      console.error('Failed to fetch LIB rows:', e);
    }
  }

  if (rows.length) {
    libEntries.value = rows.map((r, i) => ({
      yearLabel: `Year ${i + 1}`,
      yearValue: '',
      estimatedBudget: toNumber(r.eb_amount),
    }));
  } else {
    calculateYears();
  }

  modalTab.value = 'details';
  showModal.value = true;
}






watch(showModal, (newVal) => {
  // ✅ only reset when closing
  if (!newVal) {
    isEditingComponent.value = false;
    currentEditConceptId.value = null;

    modalTab.value = 'details';
    projectTitle.value = '';
    projectStartDate.value = '';
    projectEndDate.value = '';
    estimatedBudget.value = '';
    form.value.projectSummary = '';
    form.value.selectedUser = null;
    form.value.position = '';
    form.value.organization = '';
    form.value.department = '';
    form.value.phone = '';
    form.value.email = '';
    form.value.ongoingProjects = [];
    selectedAgency.value = null;
    form.value.agency_role_description = '';
    sitesOfImplementation.value = [{ country: '', region: '', province: '', municipality: '', barangay: '' }];
    selectedProgram.value = null;
    selectedPillar.value = null;
    selectedThemes.value = null;
    libEntries.value = [];

    // ✅ reset the radio ONLY on close
    selectedProjectType.value = null;
  }
});

    const modalTab = ref('details')
    const isModalOpen = ref(false)
    const editingIndex = ref(null)
    const modalData = ref({})

    const handleEdit = (index) => {
      editingIndex.value = index
      modalData.value = { ...libEntries.value[index] }
      isModalOpen.value = true
    }


    async function saveLIB() {
      const conceptId = savedConceptId.value;
      if (!conceptId) {
        return Swal.fire({ icon: 'error', title: 'Missing Concept ID' });
      }

      const libPayload = {
        concept_id: conceptId,
        submission_id: props.userInfo.submission_id,
        estimated_budgetary_years: libEntries.value.map((entry, index) => ({
          year: entry.year ?? (index + 1), // ✅ send year for year_no
          eb_amount: parseFloat(entry.estimatedBudget || 0),
        }))
      };

      try {
        const res = await axios.post('/api/component-project/save-lib', libPayload);

        // 1) optimistic local update for the one row
        if (res.data?.computedAmount != null) {
          const idx = componentProjects.value.findIndex(p => p.concept_id === conceptId);
          if (idx !== -1) {
            componentProjects.value[idx] = {
              ...componentProjects.value[idx],
              computedAmount: res.data.computedAmount
            };
          }
        }

        // 2) also refetch the whole list to stay consistent
        const parentConceptId = resolvedConceptId.value;
        if (!parentConceptId) {
          console.warn('[❌ Missing parentConceptId] Could not refresh component projects.');
          return;
        }

        const refreshed = await axios.get(`/api/concept/${parentConceptId}/component-projects`, {
          params: { _: Date.now() }
        });

        componentProjects.value = (refreshed.data.projects || []).map(normalizeProject);

        await Swal.fire({ icon: 'success', title: 'LIB Saved' });
        showModal.value = false;

      } catch (err) {
        console.error('Error saving LIB:', err);
        Swal.fire({ icon: 'error', title: 'Save Failed', text: 'LIB saving failed' });
      }
    }



    function getProjectId(proj) {
      return proj?.concept_id ?? proj?.concept_id ?? proj?.concept_id;
    }

    async function confirmDeleteComponentProject(proj) {
      const cid = proj?.reference_id;        // the program's concept_id
      const pid = proj?.concept_id;          // the component project's concept_id

     // console.log('Deleting component:', { cid, pid, proj });

      if (!cid || !pid) {
        Swal.fire('Missing IDs', 'Concept or project ID is missing.', 'warning');
        return;
      }

      const res = await Swal.fire({
        title: 'Delete this component project?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, delete it',
      });

      if (!res.isConfirmed) return;

      try {
        await axios.delete(`/api/concept/${cid}/component-projects/${pid}`);

        componentProjects.value = componentProjects.value.filter(p => p.concept_id !== pid);

        Swal.fire('Deleted', 'Component project removed.', 'success');
      } catch (error) {
        console.error('Delete error:', error);
        Swal.fire('Error', 'Failed to delete component project.', 'error');
      }
    }




    const toNumber = (v) => {
      const n = parseFloat(String(v ?? '').replace(/,/g, ''));
      return Number.isFinite(n) ? n : 0;
    };

    const getEstimatedBudgetRows = (proj) =>
      Array.isArray(proj.estimatedBudgetary)
        ? proj.estimatedBudgetary
        : (Array.isArray(proj.estimated_budgetary) ? proj.estimated_budgetary : []);

        watch([projectStartDate, projectEndDate], () => {
      if (modalTab.value === 'details') {
        calculateYears();  // only build Year 1..N while on Details
      }
    }, { immediate: true });


        const getComputedAmount = (proj) => {
          if (proj.computedAmount != null) return toNumber(proj.computedAmount);
          if (proj.computed_amount != null) return toNumber(proj.computed_amount);
          return null;
        };

      const totaldisplayBudget = (proj) => {
        // 1) prefer server-computed total if present
        const server = getComputedAmount(proj);
        if (server != null) return server;

        // 2) else sum detail rows
        const rows = getEstimatedBudgetRows(proj);
        if (!rows.length) return 0;
        return rows.reduce((sum, r) => sum + toNumber(r.eb_amount), 0);
      };

      const formatAmount = (num) =>
        toNumber(num).toLocaleString(undefined, {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });

      const normalizeProject = (p) => ({
      concept_id: p.concept_id ?? p.id ?? null, 
      user_id: p.user_id,
      public_title: p.public_title,
      startDate: p.target_start_date,
      endDate: p.target_completion_date,
      estimatedBudgetary: Array.isArray(p.estimatedBudgetary)
        ? p.estimatedBudgetary
        : (Array.isArray(p.estimated_budgetary) ? p.estimated_budgetary : []),
      computedAmount: p.computedAmount ?? p.computed_amount ?? null,
       type_of_project: p.type_of_project ?? null,
      ...p, // keep all other fields intact
    });
    watch(
      () => props.componentProjects,
      (val) => {
        if (Array.isArray(val)) {
          componentProjects.value = val.map(normalizeProject);
        } else if (val && Array.isArray(val.projects)) {
          componentProjects.value = val.projects.map(normalizeProject);
        } else {
          componentProjects.value = [];
        }
      },
      { immediate: true }
    );

async function refreshComponentProjects() {
  const parentConceptId = resolvedConceptId.value;
  if (!parentConceptId) return;

  try {
    const { data } = await axios.get(`/api/concept/${parentConceptId}/component-projects`, {
      params: { _: Date.now() }
    });
    componentProjects.value = (data.projects || []).map(normalizeProject);

    // ✅ show the table once data exists
    if (componentProjects.value.length > 0) {
      isReadyToShowProjects.value = true;
    }
  } catch (e) {
    console.error('Failed to refresh component projects:', e);
  }
}

  
const hasFetchedOnce = ref(false)

watch(
  () => resolvedConceptId.value,
  async (newId, oldId) => {
    if (newId && !hasFetchedOnce.value) {
      isReadyToShowProjects.value = true; // ✅ restored
      await refreshComponentProjects();
      hasFetchedOnce.value = true;
    }
  },
  { immediate: true } 
);





  // // ✅ Unified and safe loading logic
  // onMounted(async () => {
  //   // Immediate fetch if concept/program is already available
  //   const parentConceptId = props.programId || props.concept?.concept_id || route().params.id || null;
  //   if (parentConceptId) {
  //     console.log('[Step3] onMounted → fetching component projects for', parentConceptId);
  //     await refreshComponentProjects();
  //   }
  // });

  // // 🔄 Reactive watcher: when concept_id or programId becomes available later (e.g. after Step 2)
  // watch(
  //   () => [props.concept?.concept_id, props.programId],
  //   async ([conceptId, programId], [oldConceptId, oldProgramId]) => {
  //     const parentConceptId = programId || conceptId;
  //     if (parentConceptId && parentConceptId !== (oldProgramId || oldConceptId)) {
  //       console.log('[Step3] concept/program became ready → refreshing list', parentConceptId);
  //       await refreshComponentProjects();
  //     }
  //   },
  //   { immediate: false }
  // );


    const isEditingComponent = ref(false);
    const currentEditConceptId = ref(null);
    async function addComponentProject() {
      // includes proposal_type = derived from parent
      await axios.post('/api/component-project/create', payload);
    }

    async function updateComponentProject() {
      // does NOT set proposal_type
      await axios.post('/api/component-project/update', payload);
    }

  const selectedProjectType = ref(null);


  const projectTypes = [
  { id: 1, label: 'Research and Development' },
  { id: 2, label: 'R&D Results Utilization' },
  { id: 3, label: 'Innovative Human Resource Development' },
  { id: 4, label: 'Provision of Quality S&T Service' }
  ];


  const selectedProjectTypeLabel = computed(() => {
  if (!selectedProjectType.value) return '';
  const typeMap = {
  1: 'Research and Development',
  2: 'R&D Results Utilization',
  3: 'Innovative Human Resource Development',
  4: 'Provision of Quality S&T Service'
  };
  return typeMap[selectedProjectType.value] || selectedProjectType.value;
  });


  const isProgramSelectionDisabled = computed(() =>
  [3, 4].includes(Number(props.selectedProposalType))
  );


  const isRDOrNonRDProposal = computed(() => {
  return [1, 2].includes(Number(props.selectedProposalType));
  });

watch(
  () => props.selectedProposalType,
  (newType) => {
    // ✅ don't fight the user's selection while editing / modal open
    if (showModal.value || isEditingComponent.value) return;

    const numType = Number(newType);
    if ([1, 2].includes(numType)) {
      selectedProjectType.value = 1;
    } else if ([3, 4].includes(numType)) {
      if (selectedProjectType.value === 1) selectedProjectType.value = null;
    }
  },
  { immediate: true }
);

const wordCountSummary = computed(() => {
  const html = proposalSummary.value || ''

  const text = html
    .replace(/<[^>]*>/g, ' ')
    .replace(/&nbsp;|&#160;/gi, ' ')
    .replace(/\u00A0/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

  if (!text) return 0
  return text.split(' ').filter(Boolean).length
})

const isOverLimitSummary = computed(() => wordCountSummary.value >= 1500)

const canProceedToNextStep = computed(() => {
  if (componentProjects.value.length < 2) return false;

  return componentProjects.value.every(proj => {
    const amount = totaldisplayBudget(proj);
    return amount && amount > 0;
  });
});
function handleNextStep() {
  if (componentProjects.value.length < 2) {
    Swal.fire({
      icon: 'warning',
      title: 'Minimum Components Required',
      text: 'A Program proposal must contain at least two Component Projects.',
    });
    return;
  }

  const missingBudget = componentProjects.value.find(
    proj => totaldisplayBudget(proj) <= 0
  );

  if (missingBudget) {
    Swal.fire({
      icon: 'warning',
      title: 'Estimated Budgetary Required',
      text: 'Each Component Project must have an Estimated Budgetary before proceeding.',
    });
    return;
  }

  emit('goToNextStep');
}

const startDateRef = ref(null);
const endDateRef = ref(null);

const openPicker = (inputRef) => {
    inputRef?.showPicker?.();
};

const blockTyping = (e) => {
    e.preventDefault();
};

</script>


  <template>
      <div class="mb-4 border rounded shadow p-6">
          <div class="flex justify-between items-center mb-4">
          <h2 class="text-lg font-bold">Component Projects</h2>
          <AddnewButton @click="openCreateModal" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
            New Component Project
          </AddnewButton>
          </div>

          <template v-if="isReadyToShowProjects">
            <table class="w-full text-sm border mt-4">
              <thead class="bg-blue-100 text-left">
                <tr>
                  <th class="px-4 py-2 border">Project Title</th>
                  <th class="px-4 py-2 border">Start Date</th>
                  <th class="px-4 py-2 border">End Date</th>
                  <th class="px-4 py-2 border">Budget (₱)</th>
                  <th class="px-4 py-2 border text-center">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(proj, index) in componentProjects" :key="proj.concept_id ?? index" class="hover:bg-blue-50">
                  <td class="px-4 py-2 border text-blue-700 underline">
                    <button type="button" @click="editProject(index)">{{ proj.title }}</button>
                  </td>
                  <td class="px-4 py-2 border">{{ String(proj.startDate ?? '').split(/[T ]/)[0] }}</td>
                  <td class="px-4 py-2 border">{{ String(proj.endDate ?? '').split(/[T ]/)[0] }}</td>
                  <td class="px-4 py-2 border">₱{{ formatAmount(totaldisplayBudget(proj)) }}</td>

                  <td class="px-4 py-2 border">
                    <div class="flex items-center justify-center gap-2">
                      <button type="button" class="px-2 py-1 rounded bg-blue-600 text-white hover:bg-blue-700"
                              @click="editProject(index)">
                        Edit
                      </button>
                      <button
                        type="button"
                        class="px-2 py-1 rounded bg-red-600 text-white hover:bg-red-700"
                        @click="confirmDeleteComponentProject(proj)"
                      >
                        Delete
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
            <!-- Save and Next button -->
            <div class="flex justify-end gap-4 pt-6">
              <button
                type="button"
                @click="handleNextStep"
                :disabled="!canProceedToNextStep"
                class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Save and Save and Next →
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
                  <div class="flex space-x-4 mb-6 border-b pb-2">
                      <button @click="modalTab = 'details'" :class="modalTab === 'details' ? 'font-bold border-b-2 border-blue-600 text-blue-600' : 'text-gray-600'">
                        Details
                      </button>
                      <button @click="modalTab = 'lib'" :class="modalTab === 'lib' ? 'font-bold border-b-2 border-blue-600 text-blue-600' : 'text-gray-600'">
                        Estimated Budgetary
                      </button>
                  </div>
              <div v-if="modalTab === 'details'">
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
                                  <label class="block text-xs text-gray-600 mb-1">Start Date</label>
                                  <div class="relative">
                                      <input
                                          ref="projectStartDateRef"
                                          type="date"
                                          v-model="projectStartDate"
                                          @keydown="blockTyping"
                                          @keypress="blockTyping"
                                          @beforeinput="blockTyping"
                                          @paste.prevent
                                          @drop.prevent
                                          class="w-full border rounded p-2 pr-10 cursor-pointer"
                                      />

                                      <button
                                          type="button"
                                          @click="openPicker(projectStartDateRef)"
                                          class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                                      >
                                          <!-- <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                              <path
                                                  stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M8 7V3m8 4V3m-9 8h10m-13 9h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v11a2 2 0 002 2z"
                                              />
                                          </svg> -->
                                      </button>
                                  </div>
                              </div>

                              <div>
                                  <label class="block text-xs text-gray-600 mb-1">End Date</label>
                                  <div class="relative">
                                      <input
                                          ref="projectEndDateRef"
                                          type="date"
                                          v-model="projectEndDate"
                                          :min="projectStartDate"
                                          @input="validateEndDate"
                                          @keydown="blockTyping"
                                          @keypress="blockTyping"
                                          @beforeinput="blockTyping"
                                          @paste.prevent
                                          @drop.prevent
                                          class="w-full border rounded p-2 pr-10 cursor-pointer"
                                      />

                                      <button
                                          type="button"
                                          @click="openPicker(projectEndDateRef)"
                                          class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                                      >
                                          <!-- <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                              <path
                                                  stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M8 7V3m8 4V3m-9 8h10m-13 9h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v11a2 2 0 002 2z"
                                              />
                                          </svg> -->
                                      </button>
                                  </div>
                              </div>
                          </div>
                      </div>
                      <!-- Descriptive Summary -->
                      <div class="mb-4">
                          <label class=" text-medium font-medium text-black-700">
                              Principal Research Question to be Addressed (maximum of 100 words):<span class="text-red-500">*</span>
                          </label>
                          <Editor  :key="`desc-${currentEditConceptId}`" v-model="form.projectSummary" :tinymce-script-src="'/tinymce/tinymce.min.js'"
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
                              <!-- <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Position <span class="text-red-500">*</span></label>
                                  <input v-model="form.position" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed  " placeholder="Position" readonly  />
                              </div>
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Organization <span class="text-red-500">*</span></label>
                                  <input v-model="form.organization" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed " placeholder="Organization" readonly />
                              </div> -->
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Department / Division <span class="text-red-500">*</span></label>
                                  <input v-model="form.department" class="border rounded p-2 w-full" placeholder="Department / Division" />
                              </div>
                          </div>

                          <!-- <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Phone Number <span class="text-red-500">*</span></label>
                                  <input type="number" v-model="form.phone" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed " placeholder="e.g. 0917XXXXXXX"  readonly/>
                              </div>
                              <div>
                                  <label class=" text-medium font-medium text-black-700 mb-1">Email <span class="text-red-500">*</span></label>
                                  <input type="email" v-model="form.email" class="border rounded p-2 w-full bg-gray-100 cursor-not-allowed " placeholder="e.g. name@email.com" readonly />
                              </div>
                          </div> -->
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
                                        <select
                                          v-model.number="site.country"
                                          @change="onCountryChange(site)"
                                          class="w-full border rounded p-2"
                                        >
                                          <option value="">Select Country</option>
                                          <option
                                            v-for="country in countries"
                                            :key="country.country_id"
                                            :value="country.country_id"
                                          >
                                            {{ country.title }}
                                          </option>
                                        </select>
                                      </div>

                                      <!-- Region -->
                                      <div>
                                        <label>Region <span class="text-red-500">*</span></label>
                                        <select
                                          v-model="site.region"
                                          @change="onRegionChange(site)"
                                          class="w-full border rounded p-2"
                                          :disabled="site.country !== 177"
                                          :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                                        >
                                          <option value="">Select Region</option>
                                          <option v-for="region in regions" :key="region.region_id" :value="region.region_id">
                                            {{ region.title }}
                                          </option>
                                        </select>
                                      </div>

                                      <!-- Province -->
                                      <div>
                                        <label>Province <span class="text-red-500">*</span></label>
                                        <select
                                          v-model="site.province"
                                          @change="onProvinceChange(site)"
                                          class="w-full border rounded p-2"
                                          :disabled="site.country !== 177"
                                          :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                                        >
                                          <option value="">Select Province</option>
                                          <option v-for="province in site.provinces" :key="province.province_id" :value="province.province_id">
                                            {{ province.title }}
                                          </option>
                                        </select>
                                      </div>

                                      <!-- Municipality -->
                                      <div>
                                        <label>Municipality <span class="text-red-500">*</span></label>
                                        <select
                                          v-model="site.municipality"
                                          @change="onMunicipalityChange(site)"
                                          class="w-full border rounded p-2"
                                          :disabled="site.country !== 177"
                                          :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                                        >
                                          <option value="">Select Municipality</option>
                                          <option v-for="muni in site.municipalities" :key="muni.municipality_id" :value="muni.municipality_id">
                                            {{ muni.title }}
                                          </option>
                                        </select>
                                      </div>

                                      <!-- Barangay -->
                                      <div>
                                        <label>Barangay <span class="text-red-500">*</span></label>
                                        <select
                                          v-model="site.barangay"
                                          class="w-full border rounded p-2"
                                          :disabled="site.country !== 177"
                                          :class="{ 'bg-gray-100 text-gray-500 cursor-not-allowed': site.country !== 177 }"
                                        >
                                          <option value="">Select Barangay</option>
                                          <option v-for="b in site.barangays" :key="b.barangay_id" :value="b.barangay_id">
                                            {{ b.title }}
                                          </option>
                                        </select>
                                      </div>

                                    </div>

                                  </template>
                          </div>

                        <!-- STEP 3: Type of Project -->
                        <div class="mb-6">
                          <label class="block font-medium mb-1 text-gray-800">
                            <span class="underline font-semibold">Type of Project</span>
                            <span class="text-red-500">*</span>
                          </label>

                          <table class="w-full border text-sm">
                            <tbody>
                              <tr v-for="(type, index) in projectTypes" :key="index">
                                <td class="border px-2 py-1">
                                  <label class="flex items-center gap-2">
                                    <input
                                      type="radio"
                                      :value="type.id"
                                        v-model.number="selectedProjectType"
                                      :disabled="(
                                        [1, 2].includes(Number(selectedProposalType)) && type.label !== 'Research and Development'
                                      ) || (
                                        [3, 4].includes(Number(selectedProposalType)) && type.label === 'Research and Development'
                                      )"
                                    />
                                    <span
                                      :class="[ 
                                        'font-xl',
                                        ([1, 2].includes(Number(selectedProposalType)) && type.label !== 'Research and Development') ||
                                        ([3, 4].includes(Number(selectedProposalType)) && type.label === 'Research and Development')
                                          ? 'opacity-40 cursor-not-allowed'
                                          : ''
                                      ]"
                                    >
                                      {{ type.label }}
                                    </span>
                                  </label>
                                </td>
                                <td class="border px-2 py-1 text-blue-600 text-sm text-right pr-4">
                                  <span v-if="type.note">{{ type.note }}</span>
                                </td>
                              </tr>
                            </tbody>
                          </table>
                        </div>



                        
                        <!-- Step 4 R&D Program -->
                        <div>
                          <label class="block font-medium mb-1">
                            R&D Program<span class="text-red-500">*</span>
                          </label>
                          <table class="w-full border text-medium">
                            <thead>
                              <tr class="bg-gray-100">
                                <th class="border px-2 py-1 text-left">Program</th>
                                <th class="border px-2 py-1 text-center">Basic</th>
                                <th class="border px-2 py-1 text-center">Applied</th>
                              </tr>
                            </thead>
                            <tbody>
                              <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                                <td class="border px-2 py-1">a) Agriculture, Aquatic and Natural Resources</td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Basic' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
                                </td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Agriculture, Aquatic and Natural Resources', type: 'Applied' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
                                </td>
                              </tr>

                              <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                                <td class="border px-2 py-1">b) Health</td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Health', type: 'Basic' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
                                </td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Health', type: 'Applied' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
                                </td>
                              </tr>

                              <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                                <td class="border px-2 py-1">c) Industry, Energy and Emerging Technology</td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Basic' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
                                </td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Industry, Energy and Emerging Technology', type: 'Applied' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
                                </td>
                              </tr>

                              <tr :class="{ 'opacity-40 cursor-not-allowed': isProgramSelectionDisabled }">
                                <td class="border px-2 py-1">d) Disaster Risk Reduction and Climate Change Adaptation</td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Basic' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
                                </td>
                                <td class="border px-2 py-1 text-center">
                                  <input type="radio"
                                    :value="{ category: 'Disaster Risk Reduction and Climate Change Adaptation', type: 'Applied' }"
                                    v-model="selectedProgram"
                                    :disabled="isProgramSelectionDisabled"
                                  />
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
                                <label class="flex items-center gap-2">
                                  <input type="radio" value="5" v-model="selectedPillar" /> Governance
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
                                </template>
                                <template v-else-if="selectedPillar === '5'">
                                  <label class="flex items-center gap-2">
                                    <input type="radio" v-model="selectedThemes" value="9" />
                                      Governance
                                  </label>
                                </template>
                              </div>
                            </div>
                          </div>
                        </div>
                  </div>
                              <!-- IV. Project SUMMARY -->
                  <div class="mb-4 border rounded shadow">
                      <div class="bg-blue-100 px-4 py-2 rounded mb-4">
                      <h4 class="text-lg font-semibold text-blue-900">IV. PROJECT SUMMARY</h4>
                      </div>
                      <div class="p-6 space-y-4">
                        <p class="text-medium text-gray-600 italic mb-2">
                        (Please briefly describe your proposed project ensuring the clarity of the scientific rationale; the deficit, needs, gaps or problems to be addressed; significance and the solutions/benefits that it will offer; and relevance to the Philippine context. Include basis of problem identification (i.e., roadmap, value chain, industry request, etc.). Explicitly identify the objectives of the project and its target accomplishments and outputs. (Maximum of 1,500 words).
                        </p>
                        <Editor   :key="`overall-${currentEditConceptId}`"
                          v-model="proposalSummary"
                          :tinymce-script-src="'/tinymce/tinymce.min.js'"
                          :init="{
                            height: 400,
                            menubar: false,
                            branding: false,
                            plugins: 'lists link image table code wordcount',
                            toolbar: 'undo redo | bold italic underline | bullist numlist | link | removeformat',
                            setup(editor) {
                              editor.on('Paste', (e) => {
                                const pastedText = (e.clipboardData || e.originalEvent.clipboardData).getData('text/plain');
                                const words = pastedText.trim().split(/\s+/).filter(word => word.length > 0);
                                const existingWords = editor.getContent({ format: 'text' }).trim().split(/\s+/).filter(w => w.length > 0);
                                const remaining = 1500 - existingWords.length;
                                if (remaining <= 0) e.preventDefault();
                                else {
                                  const allowedWords = words.slice(0, remaining).join(' ');
                                  e.preventDefault();
                                  editor.insertContent(`<p>${allowedWords}</p>`);
                                }
                              });
                              editor.on('input', () => {
                                const words = editor.getContent({ format: 'text' }).trim().split(/\s+/).filter(w => w.length > 0);
                                if (words.length > 1500) {
                                  editor.setContent(`<p>${words.slice(0, 1500).join(' ')}</p>`);
                                }
                              });
                            }
                          }"
                        />
                        <p class="text-medium mt-1" :class="isOverLimitSummary ? 'text-red-600' : 'text-gray-600'">
                          {{ wordCountSummary }} / 1500 words
                        </p>

                        <p v-if="isOverLimitSummary" class="text-medium text-red-600">
                          ⚠️ You’ve reached the 1500-word limit.
                        </p>
                      </div>
                  </div>
                  <div class="mt-8 flex justify-end">
                    <button
                      @click="saveProject"
                      class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition disabled:opacity-60 disabled:cursor-not-allowed"
                      :disabled=" isSavingProject"
                    >
                      {{ isSavingProject ? 'Saving…' : 'Save Details and Save and Next →' }}
                    </button>
                  </div>
              </div>
               <!-- LIB TAB -->
              <div v-if="modalTab === 'lib'">
                <div class="border rounded shadow mb-4">
                  <div class="bg-blue-100 px-6 py-4 font-semibold text-gray-800 text-lg">Estimated Budgetary</div>
                  <div class="bg-blue-50 px-6 py-4 text-sm text-gray-700 border-b">
                    <div class="text-red-600 mt-2 font-semibold">
                      Reminder: Your project duration is
                      <span class="underline">{{ new Date(projectStartDate).toLocaleDateString() }}</span> to
                      <span class="underline">{{ new Date(projectEndDate).toLocaleDateString() }}</span> — you're only ALLOWED to put
                      "<strong>{{ libEntries.length }}</strong> Estimated Budgetary".
                    </div>
                  </div>

                  <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left">
                      <thead class="bg-blue-100 text-gray-800 font-semibold">
                        <tr>
                          <th class="p-3">YEAR</th>
                          <th class="p-3 text-right">TOTAL</th>
                          <th class="p-3 text-center">ACTION</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-for="(lib, index) in libEntries" :key="index" class="border-t">
                          <td class="p-3">{{ lib.yearLabel }}</td>
                          <td class="p-3 text-right">₱{{ parseFloat(lib.estimatedBudget || 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</td>
                          <td class="p-3 text-center space-x-2">
                            <button @click="handleEdit(index)" class="text-blue-600 hover:underline">✏️ Edit</button>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <div class="text-right mt-4 pr-6 font-bold text-lg">
                    <div>Total Estimated Budgetary Requirement: ₱{{ totalBudget.toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</div>
                  </div>
                </div>
                <!-- Modal Footer -->
                      <div class="mt-8 flex justify-end">
                          <button @click="saveLIB" class="px-6 py-3 bg-green-600 text-white font-semibold rounded hover:bg-green-700 transition">
                            Save Component
                          </button>
                      </div>
              </div>

                  <!-- Edit LIB Modal -->
            <div v-if="isModalOpen" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
              <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h2 class="text-lg font-bold mb-4">{{ modalData.yearLabel }} – Edit Funds</h2>
                
                <div class="mb-4">
                  <label class="block font-medium mb-1">Estimated Budgetary Requirement</label>
                  <input type="number" v-model.number="modalData.estimatedBudget" min="0" step="any"
                    class="w-full border p-2 rounded" />
                </div>
                
                <div class="flex justify-end gap-2 mt-4">
                  <button @click="isModalOpen = false" class="px-4 py-2 border rounded text-gray-600">Cancel</button>
                  <button @click="saveEstimatedBudget" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
                </div>
              </div>
            </div>
          </div>
          </div>
  </div>
      
  </template>

