<script setup>
import { ref, onMounted, computed, watch, nextTick } from "vue";
import { usePage, router } from "@inertiajs/vue3";
import axios from "axios";
import Swal from "sweetalert2";
import { storeToRefs } from "pinia";
import TinyEditor from "@/Components/TinyEditor.vue";
import AlertBox from "@/Components/AlertBox.vue";
import Multiselect from "vue-multiselect";
import "vue-multiselect/dist/vue-multiselect.css";
import AddnewButton from "@/Components/AddnewButton.vue";
import CounterpartTable from "./CounterpartTable.vue";
import { useProposalFormStore } from "@/stores/proposalFormStore";

const proposalFormStore = useProposalFormStore();
const props = defineProps({
    programId: Number,
    projectId: Number,
    submission: Object,
    conceptId: {
        type: [Number, null],
        default: null,
    },
    submissionId: {
        type: [Number, null],
        default: null,
    },
    isEditing: Boolean,
    allUsers: {
        type: Array,
        default: () => [],
    },
});
const { libraries, selectedConcept, libMap } = storeToRefs(proposalFormStore);

const localData = computed({
  get: () => proposalFormStore.formData.component,
  set: (val) => proposalFormStore.updateStep("component", val),
});

const libItems = computed({
    get: () => proposalFormStore.formData.step3,
    set: (val) => proposalFormStore.updateStep("step3", val),
});
const currentSubmissionId = ref(null);

const finalSubmissionId = computed(
    () =>
        localData.value?.submission_id ||
        proposalFormStore.componentSubmissionId ||
        props.submissionId ||
        props.submission?.submission_id ||
        null
);

// ✅ Selected Project Leader (multiselect object)
// We store the ID in localData.user_id (change this key if your DB uses a different column)

const proponents = ref([]);       // ✅ holds fetched proponents
const proponentsLoading = ref(false);

async function fetchProponents() {
  proponentsLoading.value = true;
  try {
    // ✅ use the route you created for proponents()
    const { data } = await axios.get("/listof/proponents"); 
    proponents.value = Array.isArray(data) ? data : [];
  } catch (err) {
    console.error("[fetchProponents] failed:", err);
    proponents.value = [];
  } finally {
    proponentsLoading.value = false;
  }
}
const allUsersList = computed(() =>
  Array.isArray(props.allUsers) ? props.allUsers : []
);

const projectLeaderOptions = computed(() =>
  (proponents.value || []).map(p => ({
    ...p,
    id: Number(p.id),
    display: `${p.title ? p.title + " " : ""}${p.full_name || p.email || ""}`.trim(),
  }))
);


// v-model object must come from the SAME options array:
const selectedProjectLeader = computed({
  get() {
    const id = Number(localData.value?.user_id || 0);
    if (!id) return null;
    return projectLeaderOptions.value.find(p => Number(p.id) === id) || null;
  },
  set(p) {
    proposalFormStore.updateStep("component", {
      user_id: p?.id ?? null,
    });
  },
});



// ✅ If user_id is already set (edit mode) but list/options arrive later,
// this ensures the dropdown resolves correctly once allUsers loads.
watch(
    [() => localData.value?.user_id, allUsersList],
    ([id, users]) => {
        if (!id) return;
        // just touching computed resolves v-model properly once users exist
        const _ = users.find((u) => Number(u.id) === Number(id));
    },
    { immediate: true }
);

async function loadComponentProject() {
  // 🔥 Priority 1: submission_id (standalone or edit mode)
  if (props.submissionId) {
    await loadFromSubmission(props.submissionId)
    return
  }

  // 🔥 Priority 2: concept_id (prefill / concept-based)
  if (props.conceptId) {
    await loadFromConcept(props.conceptId)
    return
  }

  // 🔥 Otherwise: new empty component project
  resetForm()
}


async function generateLibYears(submissionId, startDate, endDate) {
    if (!submissionId || !startDate || !endDate) return;

    const subId =
        typeof submissionId === "object" && submissionId.value
            ? submissionId.value
            : submissionId;

    // ✅ Do not regenerate if already populated
    if (libMap.value[subId] && Object.keys(libMap.value[subId]).length > 0) {
        // console.warn(
        //     `[LIB] Skipping generateLibYears — already exists for submission ${subId}`
        // );
        return;
    }

    const start = new Date(startDate);
    const end = new Date(endDate);

    const diffMonths =
        (end.getFullYear() - start.getFullYear()) * 12 +
        (end.getMonth() - start.getMonth()) +
        (end.getDate() >= start.getDate() ? 0 : -1);

    const totalYears = Math.ceil((diffMonths + 1) / 12);
    const libRows = [];

    for (let i = 1; i <= totalYears; i++) {
        libRows.push({
            cyear: `Year ${i}`,
            dost_fund: 0,
            counterpart_fund: 0,
            total: 0,
            items: [],
            counter_part_funds: [],
            submission_id: subId,
            draft_lib_revision_id: 0,
            status: 0,
        });
    }

    libMap.value[subId] = {};

    libRows.forEach((row, idx) => {
        libMap.value[subId][`Year ${idx + 1}`] = row;
    });

    console.log("[LIB] Final libMap:", JSON.stringify(libMap.value, null, 2));

    proposalFormStore.updateStep("step3", [...libRows]);
}

const activeLibRows = computed(() => {
    const rowsObj = libMap.value[finalSubmissionId.value] || {};
    return Object.values(rowsObj).sort((a, b) => {
        const aYear = Number(String(a.cyear).replace(/[^0-9]/g, ""));
        const bYear = Number(String(b.cyear).replace(/[^0-9]/g, ""));
        return aYear - bYear;
    });
});

const libKey = computed(() => {
    const id = finalSubmissionId.value ?? "na";
    const s = localData.value?.target_start_date ?? "na";
    const e = localData.value?.target_completion_date ?? "na";
    return `${id}-${s}-${e}`;
});

watch(
    [
        () => finalSubmissionId.value,
        () => localData.value?.target_start_date,
        () => localData.value?.target_completion_date,
    ],
    ([sid, s, e]) => {
        const hasExisting = Object.keys(libMap.value[sid] || {}).length > 0;

        if (sid && s && e && !hasExisting) {
            generateLibYears(sid, s, e); // ✅ only generate if nothing exists
        }
    },
    { immediate: true }
);

const libRows = ref([]);

const activeTab = ref("details");

function switchTab(tab) {
    activeTab.value = tab;

    if (tab === "lib") {
        const startDate = localData.value.target_start_date;
        const endDate = localData.value.target_completion_date;
        const newSubmissionId =
            proposalFormStore.formData.component?.submission_id ||
            proposalFormStore.componentSubmissionId ||
            null;

        if (
            startDate &&
            endDate &&
            newSubmissionId &&
            !libMap.value[newSubmissionId]
        ) {
            generateLibYears(newSubmissionId, startDate, endDate);
        } else {
            // console.warn(
            //     "⛔ Missing data for LIB generation (component context only):",
            //     {
            //         startDate,
            //         endDate,
            //         newSubmissionId,
            //     }
            // );
        }
    }
}

//console.log("[S2B] selectedConcept:", selectedConcept);
const agencies = computed(() => libraries.value.agencies || []);
const dostPillars = computed(() => libraries.value.dostPillars || []);
const priorityAreas = computed(() => libraries.value.priorityAreas || []);
const hnrda = computed(() => libraries.value.hnrda || []);
const hnrdaItems = computed(() => libraries.value.hnrdaItems || []);
const sdg = computed(() => libraries.value.sdg || []);
const socioeconomic = computed(() => libraries.value.socioeconomic || []);
const portfolio = computed(() => libraries.value.portfolio || []);

const emit = defineEmits(["next", "prev"]);
const formRef = ref(null);

const researchTypeList = ref([
    { id: 0, label: "Select" },
    { id: 1, label: "Basic" },
    { id: 2, label: "Applied" },
]);

/* ===== Multiselect bindings ===== */
const selectedImplementingAgency = computed({
    get: () =>
        agencies.value.find(
            (a) => a.agency_id === localData.value.implementing_agency_id
        ) || null,
    set: (s) =>
        proposalFormStore.updateStep("component", {
            implementing_agency_id: s?.agency_id ?? null,
        }),
});
const selectedCoImplementingAgency = computed({
    get() {
        const ids = (localData.value.co_implementing_agency_ids || "")
            .split(",")
            .map((x) => Number(x.replace(/"/g, "").trim()))
            .filter(Boolean);
        return agencies.value.filter((a) => ids.includes(a.agency_id));
    },
    set(arr) {
        const csv = arr.map((a) => `"${a.agency_id}"`).join(",");
        proposalFormStore.updateStep("component", {
            co_implementing_agency_ids: csv,
        });
    },
});
const selectedCooperatingAgency = computed({
    get() {
        const ids = (localData.value.cooperating_agencies || "")
            .split(",")
            .map((x) => Number(x.replace(/"/g, "").trim()))
            .filter(Boolean);
        return agencies.value.filter((a) => ids.includes(a.agency_id));
    },
    set(arr) {
        const csv = arr.map((a) => `"${a.agency_id}"`).join(",");
        proposalFormStore.updateStep("component", {
            cooperating_agencies: csv,
        });
    },
});
const selectedResearchType = computed({
    get: () =>
        researchTypeList.value.find(
            (i) => i.id === localData.value.research_type
        ) || 0,
    set: (s) =>
        proposalFormStore.updateStep("component", {
            research_type: s?.id ?? null,
        }),
});
const selectedHnrda = computed({
    get: () =>
        hnrda.value.find((i) => i.hnrda_id === localData.value.hnrda_id) ||
        null,
    set: (s) =>
        proposalFormStore.updateStep("component", {
            hnrda_id: s?.hnrda_id ?? null,
        }),
});
const filteredHnrdaItems = computed(() =>
    localData.value.hnrda_id
        ? hnrdaItems.value.filter(
              (i) => i.hnrda_id === localData.value.hnrda_id
          )
        : []
);
const selectedHnrdaItem = computed({
    get: () =>
        hnrdaItems.value.find(
            (i) => i.hnrda_item_id === localData.value.hnrda_item_id
        ) || null,
    set: (s) =>
        proposalFormStore.updateStep("component", {
            hnrda_item_id: s?.hnrda_item_id ?? null,
        }),
});
const selectedSdg = computed({
    get() {
        const ids = (localData.value.sdg_ids || "")
            .split(",")
            .map((x) => Number(x.replace(/"/g, "").trim()))
            .filter(Boolean);
        return sdg.value.filter((i) => ids.includes(i.sdg_id));
    },
    set(arr) {
        const csv = arr.map((i) => `"${i.sdg_id}"`).join(",");
        proposalFormStore.updateStep("component", { sdg_ids: csv });
    },
});
const selectedsocioE = computed({
    get() {
        const ids = (localData.value.socioE_ids || "")
            .split(",")
            .map((x) => Number(x.replace(/"/g, "").trim()))
            .filter(Boolean);
        return socioeconomic.value.filter((i) => ids.includes(i.socioE_id));
    },
    set(arr) {
        const csv = arr.map((i) => `"${i.socioE_id}"`).join(",");
        proposalFormStore.updateStep("component", { socioE_ids: csv });
    },
});
const selectedPortfolio = computed({
    get() {
        const id = Number(
            localData.value.portfolio_ids?.replace(/"/g, "").trim()
        );
        return (
            (libraries.value.portfolio || []).find(
                (i) => i.portfolio_id === id
            ) || null
        );
    },
    set(s) {
        proposalFormStore.updateStep("component", {
            portfolio_ids: s?.portfolio_id ? `"${s.portfolio_id}"` : null,
        });
    },
});
const selectedDostPillars = computed({
    get: () =>
        dostPillars.value.find(
            (i) => Number(i.pillars_id) === Number(localData.value.pillars_id)
        ) || null,
    set: (s) =>
        proposalFormStore.updateStep("component", {
            pillars_id: s?.pillars_id ?? null,
        }),
});
const selectedPriorityAreas = computed({
    get: () =>
        priorityAreas.value.find(
            (i) => Number(i.pareas_id) === Number(localData.value.pareas_id)
        ) || null,
    set: (s) =>
        proposalFormStore.updateStep("component", {
            pareas_id: s?.pareas_id ?? null,
        }),
});

/* ===== Sites of Implementation ===== */
const countries = ref([]);
const sitesOfImplementation = ref([
    {
        country: 177,
        region: "",
        province: "",
        municipality: "",
        barangay: "",
        regions: [],
        provinces: [],
        municipalities: [],
        barangays: [],
        foreign_region: "",
        foreign_province: "",
        foreign_municipality: "",
        foreign_barangay: "",
        foreign_district: "",
    },
]);

const fmtDate = (d) => {
    if (!d) return "";
    // handle case where it's a Date object
    if (d instanceof Date) return d.toISOString().slice(0, 10);
    // handle string input: "2025-08-18T00:00:00.000000Z" or "2025-08-18 00:00:00"
    return String(d).slice(0, 10);
};

const hasReal = (v) =>
    v !== undefined &&
    v !== null &&
    String(v).trim() !== "" &&
    String(v).trim() !== "Untitled";

async function onCountryChange(site) {
    site.region = site.province = site.municipality = site.barangay = "";
    site.regions = site.provinces = site.municipalities = site.barangays = [];
    if (site.country === 177) {
        const { data } = await axios.get(
            `/api/locations/regions/${site.country}`
        );
        site.regions = data;
    }
}
async function onRegionChange(site) {
    site.province = site.municipality = site.barangay = "";
    site.provinces = site.municipalities = site.barangays = [];
    if (site.region) {
        const { data } = await axios.get(
            `/api/locations/provinces/${site.region}`
        );
        site.provinces = data;
    }
}
async function onProvinceChange(site) {
    site.municipality = site.barangay = "";
    site.municipalities = site.barangays = [];
    if (site.province) {
        const { data } = await axios.get(
            `/api/locations/municipalities/${site.province}`
        );
        site.municipalities = data;
    }
}
async function onMunicipalityChange(site) {
    site.barangay = "";
    site.barangays = [];
    if (site.municipality) {
        const { data } = await axios.get(
            `/api/locations/barangays/${site.municipality}`
        );
        site.barangays = data;
    }
}
function addSite() {
    sitesOfImplementation.value.push({
        country: 177,
        region: "",
        province: "",
        municipality: "",
        barangay: "",
        regions: [],
        provinces: [],
        municipalities: [],
        barangays: [],
        foreign_region: "",
        foreign_province: "",
        foreign_municipality: "",
        foreign_barangay: "",
        foreign_district: "",
    });
}

async function hydrateSitesFromPayload(c) {
    const rows = c?.site_of_implementations || [];
    if (!rows.length) return;

    const hydratedSites = [];

    for (const r of rows) {
        const site = {
            country: r.country_id ?? 177,
            region: "",
            province: "",
            municipality: "",
            barangay: "",
            regions: [],
            provinces: [],
            municipalities: [],
            barangays: [],
            foreign_region: r.foreign_region || "",
            foreign_province: r.foreign_province || "",
            foreign_municipality: r.foreign_municipality || "",
            foreign_barangay: r.foreign_barangay || "",
            foreign_district: r.foreign_district || "",
        };

        if (site.country === 177) {
            await onCountryChange(site);
            // Wait for options to load before assigning each value
            if (r.region_id) {
                site.region = r.region_id;
                await onRegionChange(site);
            }

            if (r.province_id) {
                site.province = r.province_id;
                await onProvinceChange(site);
            }

            if (r.municipality_id) {
                site.municipality = r.municipality_id;
                await onMunicipalityChange(site);
            }

            if (r.barangay_id) {
                site.barangay = r.barangay_id;
                // No need to await further — barangays already loaded by onMunicipalityChange
            }
        }

        hydratedSites.push(site);
    }

    // Assign after all sites are hydrated to ensure reactivity
    sitesOfImplementation.value = hydratedSites;
    // console.log('[S2B] hydrated sites:', JSON.stringify(sitesOfImplementation.value, null, 2))
}

/* ===== Prefill & guarded load ===== */
const hasAnyStep2bData = (d) =>
    !!(
        d &&
        typeof d === "object" &&
        (d.public_title ||
            d.target_start_date ||
            d.target_completion_date ||
            d.pillars_id ||
            d.pareas_id)
    );

// async function prefillFromConcept() {
//   const c = componentConcept.value
//   if (!c) return

//   const current = localData.value

//   proposalFormStore.updateStep('component', {
//     public_title:           hasReal(current.public_title)           ? current.public_title           : (c.public_title || ''),
//     target_start_date:      fmtDate(c.target_start_date),
//     target_completion_date: fmtDate(c.target_completion_date),

//     implementing_agency_id: hasReal(current.implementing_agency_id) ? current.implementing_agency_id : null,
//     cooperating_agencies:   hasReal(current.cooperating_agencies)
//                               ? current.cooperating_agencies
//                               : (c.cooperating_agency_id ? `"${c.cooperating_agency_id}"` : ''),
//     pillars_id: hasReal(current.pillars_id) ? Number(current.pillars_id) : hasReal(c.pillars_id) ? Number(c.pillars_id) : null,
//     pareas_id:  hasReal(current.pareas_id)  ? Number(current.pareas_id)  : Number(c.pareas_id ?? 0),
//     executive_summary:      hasReal(current.executive_summary)
//                               ? current.executive_summary
//                               : (c.executive_summary || c.descriptive_summary || ''),
//     proposal_type: Number(c.proposal_type),
//   })

//   await hydrateSitesFromPayload(c)
// }

// async function loadSavedStep2bIfAny() {
//   if (!proposalFormStore.submissionId || !props.projectId) return false
//   try {
//     const { data } = await axios.get(`/submissions/${proposalFormStore.submissionId}/components/${props.projectId}/edit`)

//     console.log('[DEBUG] Step2B Loaded for Project ID:', props.projectId)
//     // console.log('[DEBUG] Received Step2b data:', JSON.stringify(data, null, 2))
//     console.log('[DEBUG] Submission ID:', proposalFormStore.submissionId)

//     if (hasAnyStep2bData(data)) {
//       proposalFormStore.updateStep('component', data)

//       if (Array.isArray(data.submission?.site_of_implementations)) {
//         await hydrateSitesFromPayload({ site_of_implementations: data.submission.site_of_implementations })
//       }

//       return true
//     }
//   } catch (e) {
//     console.warn('No saved component yet:', e)
//   }
//   return false
// }

// onMounted(async () => {
//   try {
//     const { data } = await axios.get('/api/locations/countries')
//     countries.value = data
//   } catch {}

//   if (!props.submission) {
//     await loadSavedStep2bIfAny() || await prefillFromConcept()
//   }

//    const s = localData.value.six_ps || {}

//   if (s.pub_highimpact?.trim()) s.pub_highimpact_enabled = true
//   if (s.pub_industry?.trim()) s.pub_industry_enabled = true
//   if (Number(s.pub_isoscopus) > 0) s.pub_isoscopus_enabled = true
//   if (Number(s.pat_volume) > 0) s.pat_volume_enabled = true
//   if (Number(s.pat_success) > 0) s.pat_success_enabled = true
//   if (Number(s.pat_globalPat) > 0) s.pat_globalPat_enabled = true
//   if (Number(s.pat_um) > 0) s.pat_um_enabled = true
//   if (Number(s.pat_citations) > 0) s.pat_citations_enabled = true
//   if (Number(s.pat_percentCited) > 0) s.pat_percentCited_enabled = true
//   if (Number(s.pat_umFiled) > 0) s.pat_umFiled_enabled = true
//   if (Number(s.pat_umGranted) > 0) s.pat_umGranted_enabled = true
//   if (Number(s.pat_ipFiled) > 0) s.pat_ipFiled_enabled = true
//   if (Number(s.pat_granted) > 0) s.pat_granted_enabled = true
//   if (s.prod_rdIdeation?.trim()) s.prod_rdIdeation_enabled = true
//   if (s.prod_techReadiness?.trim()) s.prod_techReadiness_enabled = true
//   if (Number(s.ppl_gradStudies) > 0) s.ppl_gradStudies_enabled = true
//   if (Number(s.ppl_profDev) > 0) s.ppl_profDev_enabled = true
//   if (Number(s.ppl_policies) > 0) s.ppl_policies_enabled = true
//   if (Number(s.ppl_stMsmes) > 0) s.ppl_stMsmes_enabled = true
//   if (Number(s.ppl_stiJobs) > 0) s.ppl_stiJobs_enabled = true
//   if (Number(s.ppl_extension) > 0) s.ppl_extension_enabled = true
//   if (Number(s.pp_projects) > 0) s.pp_projects_enabled = true
//   if (Number(s.pp_incubatees) > 0) s.pp_incubatees_enabled = true
//   if (Number(s.pp_investment) > 0) s.pp_investment_enabled = true
//   if (Number(s.pp_pesoValue) > 0) s.pp_pesoValue_enabled = true
//   if (Number(s.pp_privateS) > 0) s.pp_privateS_enabled = true
//   if (Number(s.pp_industryCollab) > 0) s.pp_industryCollab_enabled = true
//   if (Number(s.pp_commCollab) > 0) s.pp_commCollab_enabled = true
//   if (Number(s.pp_grants) > 0) s.pp_grants_enabled = true
//   if (Number(s.pp_umCommercialized) > 0) s.pp_umCommercialized_enabled = true
//   if (Number(s.pol_policies) > 0) s.pol_policies_enabled = true

// })

onMounted(async () => {
    try {
        const { data } = await axios.get("/api/locations/countries");
        countries.value = data;
    } catch (err) {
        console.warn("[WARN] Failed to load countries:", err);
    }
    await fetchProponents();
    // ✅ Keep only local initialization for Six P's
    const s = localData.value.six_ps || {};

    if (s.pub_highimpact?.trim()) s.pub_highimpact_enabled = true;
    if (s.pub_industry?.trim()) s.pub_industry_enabled = true;
    if (Number(s.pub_isoscopus) > 0) s.pub_isoscopus_enabled = true;
    if (Number(s.pat_volume) > 0) s.pat_volume_enabled = true;
    if (Number(s.pat_success) > 0) s.pat_success_enabled = true;
    if (Number(s.pat_globalPat) > 0) s.pat_globalPat_enabled = true;
    if (Number(s.pat_um) > 0) s.pat_um_enabled = true;
    if (Number(s.pat_citations) > 0) s.pat_citations_enabled = true;
    if (Number(s.pat_percentCited) > 0) s.pat_percentCited_enabled = true;
    if (Number(s.pat_umFiled) > 0) s.pat_umFiled_enabled = true;
    if (Number(s.pat_umGranted) > 0) s.pat_umGranted_enabled = true;
    if (Number(s.pat_ipFiled) > 0) s.pat_ipFiled_enabled = true;
    if (Number(s.pat_granted) > 0) s.pat_granted_enabled = true;
    if (s.prod_rdIdeation?.trim()) s.prod_rdIdeation_enabled = true;
    if (s.prod_techReadiness?.trim()) s.prod_techReadiness_enabled = true;
    if (Number(s.ppl_gradStudies) > 0) s.ppl_gradStudies_enabled = true;
    if (Number(s.ppl_profDev) > 0) s.ppl_profDev_enabled = true;
    if (Number(s.ppl_policies) > 0) s.ppl_policies_enabled = true;
    if (Number(s.ppl_stMsmes) > 0) s.ppl_stMsmes_enabled = true;
    if (Number(s.ppl_stiJobs) > 0) s.ppl_stiJobs_enabled = true;
    if (Number(s.ppl_extension) > 0) s.ppl_extension_enabled = true;
    if (Number(s.pp_projects) > 0) s.pp_projects_enabled = true;
    if (Number(s.pp_incubatees) > 0) s.pp_incubatees_enabled = true;
    if (Number(s.pp_investment) > 0) s.pp_investment_enabled = true;
    if (Number(s.pp_pesoValue) > 0) s.pp_pesoValue_enabled = true;
    if (Number(s.pp_privateS) > 0) s.pp_privateS_enabled = true;
    if (Number(s.pp_industryCollab) > 0) s.pp_industryCollab_enabled = true;
    if (Number(s.pp_commCollab) > 0) s.pp_commCollab_enabled = true;
    if (Number(s.pp_grants) > 0) s.pp_grants_enabled = true;
    if (Number(s.pp_umCommercialized) > 0) s.pp_umCommercialized_enabled = true;
    if (Number(s.pol_policies) > 0) s.pol_policies_enabled = true;
});

function checkIsRDProject(type) {
    return type === 2;
}

function checkIsNonRDProject(type) {
    return type === 4;
}

function checkIsStartupProject(type) {
    return type === 6;
}

function validateRequiredFields() {
    const type = proposalType.value;
    const errors = [];

    // Always required
    if (!localData.value.public_title) errors.push("Project/Program Title");
    if (!localData.value.target_start_date) errors.push("Start Date");
    if (!localData.value.target_completion_date) errors.push("End Date");
    if (!selectedImplementingAgency.value) errors.push("Implementing Agency");
    if (!selectedDostPillars.value) errors.push("DOST Pillar");
    if (!selectedPriorityAreas.value) errors.push("Priority Area");
    if (!localData.value.executive_summary) errors.push("Executive Summary");
    if (!localData.value.objectives) errors.push("General Objectives");
    if (!localData.value.specific_objectives)
        errors.push("Specific Objectives");
    if (!localData.value.rationale) errors.push("Rationale / Significance");
    if (!localData.value.gad_score) errors.push("GAD Score");
    if (!localData.value.methodology) errors.push("Methodology");
    if (!localData.value.user_id) errors.push("Project Leader");


    // Shared (Program + Project)
    if (!selectedSdg.value || selectedSdg.value.length === 0)
        errors.push("SDG Addressed");
    if (!selectedsocioE.value || selectedsocioE.value.length === 0)
        errors.push("8-Point Socio-Economic Agenda");
    if (!selectedPortfolio.value) errors.push("DOST Portfolio");

    if (
        checkIsRDProject(type) ||
        checkIsNonRDProject(type) ||
        checkIsStartupProject(type)
    ) {
        if (!sitesOfImplementation.value.length)
            errors.push("Site(s) of Implementation");
        else {
            sitesOfImplementation.value.forEach((site, i) => {
                if (!site.country) errors.push(`Country (Site #${i + 1})`);
                if (site.country === 177) {
                    if (!site.region) errors.push(`Region (Site #${i + 1})`);
                    if (!site.province)
                        errors.push(`Province (Site #${i + 1})`);
                    if (!site.municipality)
                        errors.push(`Municipality (Site #${i + 1})`);
                    if (!site.barangay)
                        errors.push(`Barangay (Site #${i + 1})`);
                }
            });
        }
        if (!localData.value.introduction) errors.push("Introduction");
       
        if (!localData.value.expected_outcome)
            errors.push("Potential Outcomes");
        if (!localData.value.social_impact) errors.push("Social Impact");
        if (!localData.value.economic_impact) errors.push("Economic Impact");
        if (!localData.value.beneficiaries) errors.push("Target Beneficiaries");
        if (!localData.value.sustainability) errors.push("Sustainability Plan");
        
        // ✅ 6Ps validation: At least one output anywhere across all categories
        const sixPs = localData.value.six_ps || {};

        // groups you already have
        const psGroups = {
            Publications: ["pub_isoscopus", "pub_highimpact", "pub_industry"],
            Patents: [
                "pat_volume",
                "pat_success",
                "pat_globalPat",
                "pat_um",
                "pat_citations",
                "pat_percentCited",
                "pat_umFiled",
                "pat_umGranted",
                "pat_ipFiled",
                "pat_granted",
            ],
            "Products/Processes": [
                "prod_rdIdeation",
                "prod_trl1",
                "prod_trl2",
                "prod_trl3",
                "prod_trl4",
                "prod_trl5",
                "prod_trl6",
                "prod_trl7",
                "prod_trl8",
                "prod_trl9",
                "prod_investment",
                "prod_rdTechtransfer",
                "prod_rdExtension",
                "prod_integrated",
                "prod_canvasDev",
                "prod_rdCommercialized",
            ],
            "People Services": [
                "ppl_gradStudies",
                "ppl_profDev",
                "ppl_policies",
                "ppl_stMsmes",
                "ppl_stiJobs",
                "ppl_stStartups",
                "ppl_extension",
            ],
            "Places/Partnerships": [
                "pp_projects",
                "pp_incubatees",
                "pp_investment",
                "pp_pesoValue",
                "pp_privateS",
                "pp_industryCollab",
                "pp_commCollab",
                "pp_grants",
                "pp_umCommercialized",
            ],
            Policies: ["pol_policies"],
        };

        // helper: non-empty numeric/text (0 should NOT count)
        const hasValue = (v) =>
            v !== null &&
            v !== undefined &&
            v !== "" &&
            !(typeof v === "number" && v === 0);

        // special check for TRL entries (no *_enabled flags; use selectedTrl)
        const isTrlKey = (key) => /^prod_trl[1-9]$/.test(key);
        const trlNumberOf = (key) => Number(key.replace("prod_trl", ""));

        function isKeyActive(key) {
            if (isTrlKey(key)) {
                return selectedTrl === trlNumberOf(key) && hasValue(sixPs[key]);
            }
            const enabledKey = `${key}_enabled`;
            return !!sixPs[enabledKey] && hasValue(sixPs[key]);
        }

        // flatten all keys from all groups
        const allSixPsKeys = Object.values(psGroups).flat();

        // check “at least one anywhere”
        const anySixPsFilled = allSixPsKeys.some(isKeyActive);

        if (!anySixPsFilled) {
            errors.push(
                "Expected Outputs (6Ps): Provide at least one output across any category"
            );
        }
    }

    if (checkIsRDProject(type) || checkIsStartupProject(type)) {
        if (!localData.value.literature) errors.push("Review of Literature");
        if (!localData.value.limitations)
            errors.push("Limitations of the Project");
        if (!localData.value.risks_assumptions)
            errors.push("Risk Management Plan");
        if (!localData.value.scientific_framework)
            errors.push("Scientific Basis / Theoretical Framework");
        if (!localData.value.literature_cited) errors.push("Literature Cited");

    }

    if (checkIsStartupProject(type)) {
        if (!localData.value.marketing_commercial_viability)
            errors.push("Marketing and Commercial Viability");
    }

    return errors;
}

// If the user changes concept after coming back from step1
watch(selectedConcept, async (v) => {
    if (v) await prefillFromConcept();
});
const isSubmitted = ref(false);
/* ====== Actions ====== */
async function handleNext() {
    isSubmitted.value = true;
    const errors = validateRequiredFields();

    if (errors.length > 0) {
        Swal.fire({
            icon: "error",
            title: "Missing Required Fields",
            html: `
        <p class="text-left text-gray-700 mb-2">
          Please complete the following required field(s):
        </p>
        <ul class="text-left text-red-600 list-disc ml-6">
          ${errors.map((e) => `<li>${e}</li>`).join("")}
        </ul>
      `,
            width: 600,
            confirmButtonText: "OK",
        });
        scrollToFirstError();
        return;
    }

    if (!formRef.value.checkValidity()) {
        return formRef.value.reportValidity();
    }

    // make sites available to store
    window.sitesOfImplementation = sitesOfImplementation.value;

    try {
        // console.log(
        //     "[DEBUG handleNext] componentConcept:",
        //     JSON.parse(JSON.stringify(componentConcept.value))
        // );
        // console.log(
        //     "[DEBUG handleNext] localData:",
        //     JSON.parse(JSON.stringify(localData.value))
        // );

        //  Step 1: Hydrate concept_id & submission_id from props
        if (!localData.value.concept_id && props.conceptId) {
        localData.value.concept_id = props.conceptId;
        }


        if (!localData.value.submission_id && props.submissionId) {
            localData.value.submission_id = props.submissionId;
            console.warn(
                "[handleNext] Injected missing submission_id from props:",
                props.submissionId
            );
        }

        //  Step 2: FORCE save the correct values to store before calling saveComponentProject
        proposalFormStore.updateStep("component", {
            ...localData.value,
            concept_id: localData.value.concept_id,
            submission_id: localData.value.submission_id,
            reference_id: (props.programId ?? proposalFormStore.submissionId) ? (proposalFormStore.submissionId || props.programId) : null,

        });

        //  Step 3: Save component
        const savedComponent = await proposalFormStore.saveComponentProject();

        const submissionId = savedComponent?.submission_id;
        const startDate =
            savedComponent?.target_start_date ||
            localData.value?.target_start_date;
        const endDate =
            savedComponent?.target_completion_date ||
            localData.value?.target_completion_date;

        if (!submissionId || !startDate || !endDate) {
            console.warn(
                "[handleNext] Missing start/end/submissionId:",
                startDate,
                endDate,
                submissionId
            );
            return;
        }

        //  Step 4: Ensure componentConcept is populated for use in parent
        componentConcept.value = {
            ...(componentConcept.value || {}),
            concept_id: localData.value.concept_id,
            submission_id: submissionId,
        };

        //  Step 5: Generate LIB rows
        await generateLibYears(submissionId, startDate, endDate);

        //  Step 6: Persist to store
        await proposalFormStore.saveStep(2, "component");
        syncImplementingAgenciesToStore();

        await nextTick();

        //  Show alert and only switch tab after user confirms
        Swal.fire({
            icon: "success",
            title: "Details Saved",
            text: "Proceed to Line-Item Budget form!",
            confirmButtonText: "Go to LIB",
            allowOutsideClick: false,
            allowEscapeKey: false,
            backdrop: true,
        }).then((result) => {
            if (result.isConfirmed) {
                switchTab("lib");
                // emit('component-saved', savedComponent)
            }
        });
    } catch (err) {
        console.error("[handleNext ERROR]", err);
        Swal.fire({
            icon: "error",
            title: "Save Failed",
            text: "There was a problem saving this component.",
            confirmButtonText: "OK",
        });
    }
}

function syncImplementingAgenciesToStore() {
    const allAgencies = proposalFormStore.libraries.agencies || [];

    // Map: agency_id → full agency object
    const agencyMap = Object.fromEntries(
        allAgencies.map((a) => [a.agency_id, a])
    );

    const impl = selectedImplementingAgency.value
        ? [selectedImplementingAgency.value]
        : [];

    const coimpl = Array.isArray(selectedCoImplementingAgency.value)
        ? selectedCoImplementingAgency.value
        : [];

    const all = [...impl, ...coimpl].map((a) => {
        const full = agencyMap[a.agency_id];
        return {
            agency_id: a.agency_id,
            title: full?.title ?? a.title ?? "",
            code: full?.code ?? a.code ?? "",
        };
    });

    proposalFormStore.implementingAgencies = all;
   // console.log("[SYNC] Implementing agencies sent to store:", all);
}

function handlePrev() {
    emit("prev");
}

/* Pillar → Areas filter */
const pillarToAreasMap = { 1: [1, 2], 2: [3, 4, 5], 3: [6, 7], 4: [8], 5: [9]};
const filteredPriorityAreas = computed(() => {
    const pid = Number(localData.value.pillars_id);
    const selected = priorityAreas.value.find(
        (pa) => Number(pa.pareas_id) === Number(localData.value.pareas_id)
    );
    const allowed = pillarToAreasMap[pid] || [];
    const filtered = priorityAreas.value.filter((pa) =>
        allowed.includes(Number(pa.pareas_id))
    );

    // If selected item is not in filtered list, include it so it can display
    if (
        selected &&
        !filtered.some((pa) => pa.pareas_id === selected.pareas_id)
    ) {
        filtered.push(selected);
    }

    return filtered;
});

watch(
    () => localData.value.pillars_id,
    () => {
        const ok = filteredPriorityAreas.value.some(
            (pa) => Number(pa.pareas_id) === Number(localData.value.pareas_id)
        );
        if (!ok) proposalFormStore.updateStep("component", { pareas_id: null });
    }
);

// TRL Descriptions
const trlLabels = {
    1: "Basic principles and research",
    2: "Application formulated",
    3: "Proof of Concept",
    4: "Components validated in laboratory environment",
    5: "Integrated components demonstrated in a laboratory environment",
    6: "Prototype system demonstrated in a relevant environment",
    7: "Prototype demonstrated in operational environment",
    8: "Technology proven in operational environment",
    9: "Technology refined and adopted, and commercialized",
};
const selectedTrl = ref(null);

function checkIsProgram(type) {
    return [1, 3, 5].includes(type);
}

const isRDProject = computed(() => localData.value?.proposal_type === 2);
const isNonRDProject = computed(() => localData.value?.proposal_type === 4);
const isStartupProject = computed(() => localData.value?.proposal_type === 6);

const proposalType = computed(() => {
    const fromComponent = componentConcept.value?.proposal_type;
    const fromStep2b = localData.value?.proposal_type;
    const fromMain = selectedConcept.value?.concept?.proposal_type;
    return Number(fromComponent ?? fromStep2b ?? fromMain ?? 0);
});

const componentConcept = ref(null);

onMounted(async () => {
    // 1) EDIT MODE – we have a saved submission from the server
    if (props.submission) {
        const s = props.submission;

        componentConcept.value = s;
        proposalFormStore.componentSubmissionId = s.submission_id;

        //  merge root-level + submission_data + concept_id
        proposalFormStore.updateStep("component", {
            ...(s.submission_data || {}),
            concept_id:
                s.concept_id ||
                s.submission_data?.concept_id ||
                selectedConcept.value?.concept?.concept_id || // 👈 fallback here
                props.projectId, // 👈 fallback to prop
            submission_id: s.submission_id,
            target_start_date: fmtDate(
                s.submission_data?.target_start_date || s.target_start_date
            ),
            target_completion_date: fmtDate(
                s.submission_data?.target_completion_date ||
                    s.target_completion_date
            ),
        });

        if (Array.isArray(s.implementation_sites)) {
            await hydrateSitesFromPayload({
                site_of_implementations: s.implementation_sites,
            });
        }

        return;
    }

    // 2) PREFILL MODE – no submission yet, so fallback to concept
    if (props.projectId) {
        const res = await axios.get(`/components/${props.projectId}`);
        componentConcept.value = res.data;

        proposalFormStore.updateStep("component", {
            ...res.data,
            concept_id: res.data.concept_id, // keep this
            target_start_date: fmtDate(res.data.target_start_date),
            target_completion_date: fmtDate(res.data.target_completion_date),
        });

        if (Array.isArray(res.data.site_of_implementations)) {
            await hydrateSitesFromPayload({
                site_of_implementations: res.data.site_of_implementations,
            });
        }
    }
});

async function hydrateFromSubmission(submission) {
    componentConcept.value = submission;
    proposalFormStore.componentSubmissionId = submission.submission_id;

    // 🧠 Use proposal_type from submission if available, otherwise fallback to concept (e.g., submission.concept.proposal_type)
    const proposalType =
        submission?.submission?.proposal_type ??
        submission?.proposal_type ??
        submission?.concept?.proposal_type ??
        null;

    proposalFormStore.updateStep("component", {
        ...(submission.submission_data || {}),
        concept_id: submission.concept_id,
        submission_id: submission.submission_id,
        proposal_type: proposalType,
        target_start_date: fmtDate(
            submission.submission_data?.target_start_date ||
                submission.target_start_date
        ),
        target_completion_date: fmtDate(
            submission.submission_data?.target_completion_date ||
                submission.target_completion_date
        ),
    });

    if (Array.isArray(submission.implementation_sites)) {
        await hydrateSitesFromPayload({
            site_of_implementations: submission.implementation_sites,
        });
    }
}

async function hydrateFromConcept(concept) {
    componentConcept.value = concept;

    proposalFormStore.updateStep("component", {
        ...concept,
        concept_id: concept.concept_id,
        target_start_date: fmtDate(concept.target_start_date),
        target_completion_date: fmtDate(concept.target_completion_date),
    });

    if (Array.isArray(concept.site_of_implementations)) {
        await hydrateSitesFromPayload({
            site_of_implementations: concept.site_of_implementations,
        });
    }
}

// onMounted(async () => {

//   try {
//     // 1) If props.submission is directly passed
//     if (props.submission && props.submission.submission_id) {
//       console.log('[S2B]  Hydrating from props.submission')
//       await hydrateFromSubmission(props.submission)
//       return
//     }

//     // 2) If submissionId is passed (Edit mode)
//     if (props.submissionId) {
//       const { data } = await axios.get(`/submissions/component-project/${props.submissionId}/edit`)
//       console.log('[S2B]  heyHydrating from submissionId via API:', data)
//       await hydrateFromSubmission(data)
//       syncImplementingAgenciesToStore()

//       return
//     }

//     // 3) If conceptId is passed but no submission yet (New Mode)
//     if (props.conceptId) {
//       const { data: check } = await axios.get(`/api/concepts/${props.conceptId}/submission-check`)
//       const submissionId = check?.submission_id ?? null
//       console.log('[S2B] 🔍 Check result:', check)

//       if (submissionId) {
//         const { data } = await axios.get(`/submissions/component-project/${submissionId}/edit`)
//         console.log('[S2B]  Hydrating from concept → submission:', submissionId)
//         await hydrateFromSubmission(data)
//         syncImplementingAgenciesToStore()

//       } else {
//         const { data } = await axios.get(`/components/${props.conceptId}`)
//         console.log('[S2B] 🟡 Fallback to concept only:', data)
//         await hydrateFromConcept(data)
//       }
//     }
//   } catch (err) {
//     console.error('[S2B ❌ Error in onMounted hydration]', err)
//   }
// })

function goBackToStep3() {
    const programConceptId = proposalFormStore.submissionId;
    if (programConceptId) {
        router.visit(`/submissions/${programConceptId}/edit`, {
            preserveScroll: true,
            preserveState: true,
        });
    } else {
        console.warn("[BackToStep3] submissionId not available");
    }
}

const isBelowThreshold = ref(false);

// Clears the paired value when the *_enabled checkbox is turned OFF
const toggleSixPs = (enabledKey, valueKey, type = "text") => {
    const s = localData.value.six_ps;
    if (!s[enabledKey]) {
        s[valueKey] = type === "number" ? null : "";
    }
};

onMounted(() => {
    if (!proposalFormStore.formData.component?.public_title) {
        proposalFormStore.formData.component = {
            ...(proposalFormStore.formData.component || {}),
            concept_id: props.conceptId,
            submission_id: props.submissionId,
        };
    }
});

const isLoadingLib = ref(false);
// OCTOBER 23
// watch(
//     () => activeTab.value,
//     async (tab) => {
//         if (tab === "lib" && finalSubmissionId.value) {
//             try {
//                 isLoadingLib.value = true;
//                 console.log(
//                     "[LIB WATCHER] Fetching LIB rows for",
//                     finalSubmissionId.value
//                 );

//                 const { data } = await axios.get(
//                     `/lib/by-submission/${finalSubmissionId.value}`
//                 );
//                 const normalized = proposalFormStore.normalizeLibRows(data);

//                 console.log("[LIB WATCHER] Normalized:", normalized);
//                 proposalFormStore.updateStep("step3", normalized);
//             } catch (error) {
//                 console.error("[LIB WATCHER ERROR]", error);
//             } finally {
//                 isLoadingLib.value = false;
//             }
//         }
//     },
//     { immediate: true }
// );

watch(
    () => activeTab.value,
    async (tab) => {
        if (tab === "lib" && finalSubmissionId.value) {
            try {
                isLoadingLib.value = true;
                const sid = finalSubmissionId.value;
                const { data } = await axios.get(`/lib/by-submission/${sid}`);
                const normalized = proposalFormStore.normalizeLibRows(data); // ← array

                // Write to BOTH step3 (array) and libMap (object keyed by Year N)
                proposalFormStore.updateStep("step3", normalized);

                // Build libMap for the current submission id
                const byYear = {};
                normalized.forEach((row, i) => {
                    const key = row.cyear || `Year ${i + 1}`;
                    byYear[key] = {
                        ...row,
                        submission_id: sid,
                        total:
                            Number(row.dost_fund || 0) +
                            Number(row.counterpart_fund || 0),
                    };
                });
                proposalFormStore.libMap[sid] = byYear;
            } catch (error) {
                console.error("[LIB WATCHER ERROR]", error);
            } finally {
                isLoadingLib.value = false;
            }
        }
    },
    { immediate: true }
);

watch(proposalType, (v) => {
    console.log("[DEBUG] proposalType is:", v);
});

// ======================================================
// 🚀 SINGLE HYDRATION ENTRY POINT (no flicker guaranteed)
// ======================================================
let hydrationInProgress = false;

watch(
  () => [props.conceptId, props.submissionId],
  async ([newConceptId, newSubmissionId]) => {
    if (hydrationInProgress) return;
    hydrationInProgress = true;

    try {
      // ✅ FULL RESET (component + LIB)
      const prevSid =
        localData.value?.submission_id ||
        proposalFormStore.componentSubmissionId ||
        props.submissionId ||
        props.submission?.submission_id ||
        null;

      proposalFormStore.componentSubmissionId = null;
      componentConcept.value = null;

      // clear component + step3 array
      proposalFormStore.updateStep("component", {});
      proposalFormStore.updateStep("step3", []);

      // clear libMap for previous sid
      if (prevSid && libMap.value?.[prevSid]) {
        delete libMap.value[prevSid];
      }

      const blankComponent = {
        concept_id: newConceptId || null,
        submission_id: null,
        reference_id: props.programId ?? null,
        public_title: "",
        executive_summary: "",
        introduction: "",
        literature: "",
        methodology: "",
        scientific_framework: "",
        objectives: "",
        rationale: "",
        specific_objectives: "",
        expected_outcome: "",
        social_impact: "",
        economic_impact: "",
        six_ps: (() => {
          const sixps = {};
          for (let n = 1; n <= 9; n++) sixps[`prod_trl${n}`] = "";
          Object.assign(sixps, {
            pub_isoscopus: "",
            pub_highimpact: "",
            pub_industry: "",
            pat_volume: "",
            pat_success: "",
            pat_globalPat: "",
            pat_um: "",
            pat_citations: "",
            pat_percentCited: "",
            pat_umFiled: "",
            pat_umGranted: "",
            pat_ipFiled: "",
            pat_granted: "",
            prod_rdIdeation: "",
            prod_investment: "",
            prod_rdTechtransfer: "",
            prod_rdExtension: "",
            prod_integrated: "",
            prod_canvasDev: "",
            prod_rdCommercialized: "",
            ppl_gradStudies: "",
            ppl_profDev: "",
            ppl_policies: "",
            ppl_stMsmes: "",
            ppl_stiJobs: "",
            ppl_stStartups: "",
            ppl_extension: "",
            pp_projects: "",
            pp_incubatees: "",
            pp_investment: "",
            pp_pesoValue: "",
            pp_privateS: "",
            pp_industryCollab: "",
            pp_commCollab: "",
            pp_grants: "",
            pp_umCommercialized: "",
            pol_policies: "",
          });
          return sixps;
        })(),
        beneficiaries: "",
        sustainability: "",
        gad_score: "",
        limitations: "",
        risks_assumptions: "",
        literature_cited: "",
        marketing_commercial_viability: "",
        project_management: "",
        expected_output: "",
        workplan: "",
        references: "",
        target_start_date: "",
        target_completion_date: "",
        implementing_agency_id: null,
        co_implementing_agency_ids: "",
        cooperating_agencies: "",
        pillars_id: null,
        pareas_id: null,
        research_type: null,
        hnrda_id: null,
        hnrda_item_id: null,
        sdg_ids: "",
        socioE_ids: "",
        portfolio_ids: "",
      };

      proposalFormStore.updateStep("component", blankComponent);

      // reset sites
      sitesOfImplementation.value = [{
        country: 177,
        region: "",
        province: "",
        municipality: "",
        barangay: "",
        regions: [],
        provinces: [],
        municipalities: [],
        barangays: [],
        foreign_region: "",
        foreign_province: "",
        foreign_municipality: "",
        foreign_barangay: "",
        foreign_district: "",
      }];

            // 🔍 3️⃣ Now hydrate
            if (newSubmissionId) {
                console.log("[HYDRATE] by submissionId →", newSubmissionId);
                const { data } = await axios.get(
                    `/submissions/component-project/${newSubmissionId}/edit`
                );
                await hydrateFromSubmission(data);
                syncImplementingAgenciesToStore();
            } else if (newConceptId) {
               // console.log("[HYDRATE] by conceptId →", newConceptId);
                const { data: check } = await axios.get(
                    `/api/concepts/${newConceptId}/submission-check`
                );
                const submissionId = check?.submission_id ?? null;
                if (submissionId) {
                    const { data } = await axios.get(
                        `/submissions/component-project/${submissionId}/edit`
                    );
                    await hydrateFromSubmission(data);
                    syncImplementingAgenciesToStore();
                } else {
                    const { data } = await axios.get(
                        `/components/${newConceptId}`
                    );
                    await hydrateFromConcept(data);
                }
            }

            const d = proposalFormStore.formData.component;
            proposalFormStore.updateStep("component", {
                target_start_date: fmtDate(d.target_start_date),
                target_completion_date: fmtDate(d.target_completion_date),
            });
        } catch (err) {
            console.error("[HYDRATE ❌ failed]", err);
        } finally {
            hydrationInProgress = false;
        }
    },
    { immediate: true }
);

function removeSite(index) {
  // prevent deleting the last remaining site
  if (sitesOfImplementation.value.length <= 1) {
    Swal.fire(
      'Not allowed',
      'You must have at least one Site of Implementation.',
      'warning'
    );
    return;
  }

  sitesOfImplementation.value.splice(index, 1);
}

</script>

<template>
    <div class="container mx-auto p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-2">
            COMPONENT PROJECT DETAILS
        </h2>
        <hr class="border-gray-300 mb-6" />
        <button
            @click="switchTab('details')"
            :class="[
                'pb-2 font-semibold mr-4',
                activeTab === 'details'
                    ? 'border-b-2 border-blue-600 text-blue-700'
                    : 'text-gray-600 hover:text-blue-600',
            ]"
        >
            Details
        </button>

        <button
            @click="switchTab('lib')"
            :class="[
                'pb-2 font-semibold',
                activeTab === 'lib'
                    ? 'border-b-2 border-blue-600 text-blue-700'
                    : 'text-gray-600 hover:text-blue-600',
            ]"
        >
            Line-Item Budget
        </button>
        <form
            v-if="activeTab === 'details'"
            ref="formRef"
            @submit.prevent="handleNext"
            class="space-y-6"
        >
            <!-- (1) PROJECT PROFILE -->
            <div class="border rounded shadow-lg bg-white">
                <div
                    class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                >
                    (1) PROJECT PROFILE
                </div>
                <div class="p-6 space-y-4">
                    <!-- Project Title -->
                    <div class="space-y-2">
                        <label class="font-bold text-black-700">
                            <span
                                >Proposal Title
                                <span class="text-red-500">*</span></span
                            >
                        </label>
                        <textarea
                            v-model="localData.public_title"
                            class="w-full border p-3 rounded"
                            required
                        ></textarea>
                    </div>
                    <div class="space-y-2">
                    <label class="font-bold text-black-700">
                        <span>
                        Project Leader
                        <span class="text-red-500">*</span>
                        </span>
                    </label>

                        <Multiselect
                        v-model="selectedProjectLeader"
                        :options="projectLeaderOptions"
                        track-by="id"
                        label="display"
                        placeholder="Select Name"
                        :show-labels="false"
                        />

                        <p class="mt-1 text-m text-red-600">
                        If Project Leader is not found in the drop-down list, He/She needs to register in the system.
                        </p>

                    </div>



                    <!-- Project Duration -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Start Target Date -->
                        <div>
                            <label class="font-bold text-left"
                                >Start Date:
                                <span class="text-red-500">*</span></label
                            >
                            <div class="w-full mt-2">
                                <input
                                    type="date"
                                    v-model="localData.target_start_date"
                                    class="w-full border p-2 rounded"
                                    required
                                />
                            </div>
                        </div>

                        <!-- End Target Date -->
                        <div>
                            <label class="font-bold text-left"
                                >End Date:
                                <span class="text-red-500">*</span></label
                            >
                            <div class="w-full mt-2">
                                <input
                                    type="date"
                                    v-model="localData.target_completion_date"
                                    class="w-full border p-2 rounded"
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Note -->
                    <div>
                        <AlertBox type="warning" margin="mb-2">
                            <h2 class="text-lg font-semibold">Note:</h2>
                            <p>
                                If you are unable to find the agency, please
                                email the name and address of the agency at
                                pmis@dost.gov.ph
                            </p>
                        </AlertBox>
                    </div>

                    <!-- Implementing Agencies -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Implementing Agencies -->
                        <div>
                            <label class="font-bold text-left"
                                >Implementing Agency:
                                <span class="text-red-500">*</span></label
                            >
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
                            <label class="font-bold text-left"
                                >Co-implementing Agencies:
                            </label>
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
                <div
                    class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                >
                    COOPERATING AGENCY/IES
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
            <div v-if="checkIsRDProject || checkIsNonRDProject || isStartupProject">
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200 flex items-center justify-between"
                    >
                        <span
                            >SITE(S) OF IMPLEMENTATION
                            <span class="text-red-500">*</span></span
                        >
                        <AddnewButton
                            label="New Site(s) of Implementation"
                            @click="addSite"
                        >
                            Another Site of Implementation
                        </AddnewButton>
                    </div>
                    <div class="p-6 space-y-4">
                        <div
                            v-for="(site, index) in sitesOfImplementation"
                            :key="index"
                            class="border rounded p-4">
                            <div class="flex justify-between items-center mb-3">
                                <label class="font-medium text-gray-700">
                                    Site of Implementation #{{ index + 1 }}
                                </label>

                                <button
                                    type="button"
                                    @click="removeSite(index)"
                                    class="text-red-600 hover:text-red-800 text-sm font-semibold"
                                >
                                    🗑 Remove
                                </button>
                            </div>

                            <template v-if="site">
                                <div
                                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4"
                                >
                                    <!-- Country -->
                                    <div>
                                        <label
                                            class="text-medium font-medium text-gray-700"
                                            >Country
                                            <span class="text-red-500"
                                                >*</span
                                            ></label
                                        >
                                        <select
                                            v-model.number="site.country"
                                            @change="onCountryChange(site)"
                                            class="w-full border rounded p-2"
                                        >
                                            <option value="">
                                                Select Country
                                            </option>
                                            <option
                                                v-for="country in countries"
                                                :key="country.country_id"
                                                :value="
                                                    Number(country.country_id)
                                                "
                                            >
                                                {{ country.title }}
                                            </option>
                                        </select>
                                    </div>

                                    <!-- IF Philippines -->
                                    <template v-if="site.country == 177">
                                        <!-- Region -->
                                        <div>
                                            <label
                                                >Region
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <select
                                                v-model="site.region"
                                                @change="onRegionChange(site)"
                                                class="w-full border rounded p-2"
                                            >
                                                <option value="">
                                                    Select Region
                                                </option>
                                                <option
                                                    v-for="region in site.regions"
                                                    :key="region.region_id"
                                                    :value="region.region_id"
                                                >
                                                    {{ region.title }}
                                                </option>
                                            </select>
                                        </div>

                                        <!-- Province -->
                                        <div>
                                            <label
                                                >Province
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <select
                                                v-model="site.province"
                                                @change="onProvinceChange(site)"
                                                class="w-full border rounded p-2"
                                            >
                                                <option value="">
                                                    Select Province
                                                </option>
                                                <option
                                                    v-for="province in site.provinces"
                                                    :key="province.province_id"
                                                    :value="
                                                        province.province_id
                                                    "
                                                >
                                                    {{ province.title }}
                                                </option>
                                            </select>
                                        </div>

                                        <!-- Municipality -->
                                        <div>
                                            <label
                                                >Municipality
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <select
                                                v-model="site.municipality"
                                                @change="
                                                    onMunicipalityChange(site)
                                                "
                                                class="w-full border rounded p-2"
                                            >
                                                <option value="">
                                                    Select Municipality
                                                </option>
                                                <option
                                                    v-for="muni in site.municipalities"
                                                    :key="muni.municipality_id"
                                                    :value="
                                                        muni.municipality_id
                                                    "
                                                >
                                                    {{ muni.title }}
                                                </option>
                                            </select>
                                        </div>

                                        <!-- Barangay -->
                                        <div>
                                            <label
                                                >Barangay
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <select
                                                v-model="site.barangay"
                                                class="w-full border rounded p-2"
                                            >
                                                <option value="">
                                                    Select Barangay
                                                </option>
                                                <option
                                                    v-for="b in site.barangays"
                                                    :key="b.barangay_id"
                                                    :value="b.barangay_id"
                                                >
                                                    {{ b.title }}
                                                </option>
                                            </select>
                                        </div>
                                    </template>

                                    <!-- ELSE: non-Philippines -->
                                    <!-- <template v-else>
                                        <div>
                                            <label
                                                >Region
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                v-model="site.foreign_region"
                                                type="text"
                                                class="w-full border rounded p-2"
                                                placeholder="Enter Region"
                                            />
                                        </div>
                                        <div>
                                            <label
                                                >Province
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                v-model="site.foreign_province"
                                                type="text"
                                                class="w-full border rounded p-2"
                                                placeholder="Enter Province"
                                            />
                                        </div>
                                        <div>
                                            <label
                                                >Municipality
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                v-model="
                                                    site.foreign_municipality
                                                "
                                                type="text"
                                                class="w-full border rounded p-2"
                                                placeholder="Enter Municipality"
                                            />
                                        </div>
                                        <div>
                                            <label
                                                >Barangay
                                                <span class="text-red-500"
                                                    >*</span
                                                ></label
                                            >
                                            <input
                                                v-model="site.foreign_barangay"
                                                type="text"
                                                class="w-full border rounded p-2"
                                                placeholder="Enter District"
                                            />
                                        </div>
                                    </template> -->
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- (4) R&D PROGRAM / Proposal Classification -->

            <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        PROPOSAL CLASSIFICATION
                    </div>
                    <div v-if="isRDProject || isStartupProject">

                        <div class="p-6 space-y-4">
                            <!-- Type of Research -->
                            <div>
                                <label class="font-bold text-left">
                                    Type of Research:
                                    <span class="text-red-500">*</span>
                                </label>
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
                            <label class="block font-bold text-left"
                                >R&D Priority Area and Program</label
                            >
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- HNRDA Select -->
                                <div>
                                    <label class="font-bold text-left"
                                        >HNRDA:
                                        <span class="text-red-500">*</span></label
                                    >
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
                                    <label class="font-bold text-left"
                                        >HNRDA Item:
                                        <span class="text-red-500">*</span></label
                                    >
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
                        </div>
                    </div>
                    <div class="p-6 space-y-4">
                        <!-- Sustainable Development Goal (SDG) Addressed -->
                        <div>
                            <label class="font-bold text-left">
                                Sustainable Development Goal (SDG) Addressed:
                                <span class="text-red-500">*</span>
                            </label>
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

                        <!-- 8-Point Socio-Economic Agenda -->
                        <div>
                            <label class="font-bold text-left">
                                8-Point Socio-Economic Agenda:
                                <span class="text-red-500">*</span>
                            </label>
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
                            <label class="font-bold text-left">
                                DOST Portfolio:
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="w-full mt-2">
                                <Multiselect
                                    v-model="selectedPortfolio"
                                    :options="portfolio"
                                    :multiple="false"
                                    placeholder="Select DOST Portfolio"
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
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        DOST PILLARS <span class="text-red-500">*</span>
                    </div>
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
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        PRIORITY AREAS <span class="text-red-500">*</span>
                    </div>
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
                <div
                    class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                >
                    EXECUTIVE SUMMARY (not to exceed 300 words)<span class="text-red-500">*</span>
                </div>
                <div class="p-6">
                    <TinyEditor
                        v-model="localData.executive_summary"
                        class="border border-gray-300"
                    />
                </div>
            </div>

            <!-- (8) INTRODUCTION -->
            <div class="border rounded shadow-lg bg-white">
                <div
                    class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                >
                    INTRODUCTION
                </div>
                <div class="p-6 space-y-4">
                        <div>
                            <label class="block font-bold text-left"
                                >INTRODUCTION :
                                <span class="text-red-500">*</span></label
                            >
                            <TinyEditor v-model="localData.introduction" />
                        </div>
                        <br />
                    
                    <div v-if="isRDProject || isStartupProject">
                        <div>
                            <label class="block font-bold text-left"
                                >SCIENTIFIC BASIS/THEORETICAL FRAMEWORK :
                                <span class="text-red-500">*</span></label
                            >
                            <TinyEditor
                                v-model="localData.scientific_framework"
                            />
                        </div>
                        <br />
                    </div>
                    <div>
                        <label class="block font-bold text-left"
                            >GENERAL OBJECTIVES :
                            <span class="text-red-500">*</span></label
                        >
                        <TinyEditor v-model="localData.objectives" />
                    </div>
                    <br />
                    <div>
                        <label class="block font-bold text-left"
                            >SPECIFIC OBJECTIVES :
                            <span class="text-red-500">*</span></label
                        >
                        <TinyEditor v-model="localData.specific_objectives" />
                    </div>
                    <br />
                    <div>
                        <label class="block font-bold text-left"
                            >RATIONALE/SIGNIFICANCE (not exceed 300 words) :
                            <span class="text-red-500">*</span></label
                        >
                        <TinyEditor v-model="localData.rationale" />
                    </div>
                    <br />
                </div>
            </div>
            <br />

            <!-- (9) REVIEW OF LITERATURE -->
            <div v-if="isRDProject || isStartupProject">
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        REVIEW OF RELATED LITERATURE
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            :showImage="true"
                            :submission-id="submissionId"
                            v-model="localData.literature"
                        />
                    </div>
                </div>
            </div>
            <br />

            <!-- (10) METHODOLOGY -->
            <div class="border rounded shadow-lg bg-white">
                <div
                    class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                >
                    METHODOLOGY <span class="text-red-500">*</span>
                </div>
                <div class="p-6">
                    <TinyEditor
                        :showImage="true"
                        :submission-id="submissionId"
                        v-model="localData.methodology"
                    />
                </div>
            </div>
            <br />

            <!-- (11) POTENTIAL OUTCOMES & IMPACTS -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        POTENTIAL OUTCOMES & IMPACTS
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block font-bold text-left">
                                POTENTIAL OUTCOMES :
                                <span class="text-red-500">*</span></label
                            >
                            <TinyEditor v-model="localData.expected_outcome" />
                        </div>
                        <br />
                        <div>
                            <label class="block font-bold text-left">
                                SOCIAL IMPACT :
                                <span class="text-red-500">*</span></label
                            >
                            <TinyEditor v-model="localData.social_impact" />
                        </div>
                        <div>
                            <br />
                            <label class="block font-bold text-left">
                                ECONOMIC IMPACT :
                                <span class="text-red-500">*</span></label
                            >
                            <TinyEditor v-model="localData.economic_impact" />
                        </div>
                    </div>
                </div>
                <br />

                <!-- (12) EXPECTED OUTPUTS (6Ps) -->
                    <div class="border rounded shadow-lg bg-white">
                        <div
                            class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                        >
                            EXPECTED OUTPUTS (6Ps)
                            <span class="text-red-500">*</span>
                        </div>

                        <div class="p-6 space-y-6">
                            <!-- Publications -->
                            <div class="border rounded p-4">
                                <div class="font-bold mb-2">Publications</div>

                                <!-- Number of ISI/SCOPUS -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pub_isoscopus_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pub_isoscopus_enabled',
                                                    'pub_isoscopus',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Number of ISI- and/or SCOPUS-
                                            indexed publications</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pub_isoscopus"
                                        :disabled="
                                            !localData.six_ps
                                                .pub_isoscopus_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pub_isoscopus_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <!-- High impact factor -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pub_highimpact_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pub_highimpact_enabled',
                                                    'pub_highimpact'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >High impact factor journal
                                            publication</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps.pub_highimpact
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .pub_highimpact_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pub_highimpact_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>

                                <!-- Industry Article Citation Impact -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pub_industry_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pub_industry_enabled',
                                                    'pub_industry'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Industry Article Citation Impact
                                            (i.e., the influence and
                                            impact)</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="localData.six_ps.pub_industry"
                                        :disabled="
                                            !localData.six_ps
                                                .pub_industry_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pub_industry_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>
                            </div>

                            <!-- Patents -->
                            <div class="border rounded p-4">
                                <div class="font-bold mb-2">Patents</div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_volume_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_volume_enabled',
                                                    'pat_volume',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Total Patent Volume (registered
                                            under WIPO/ IPOPHL)</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_volume"
                                        :disabled="
                                            !localData.six_ps.pat_volume_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_volume_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_success_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_success_enabled',
                                                    'pat_success',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Total Patent Success (i.e., the
                                            ratio of patent application to
                                            grants over the assessed
                                            timeframe)</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_success"
                                        :disabled="
                                            !localData.six_ps
                                                .pat_success_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_success_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_globalPat_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_globalPat_enabled',
                                                    'pat_globalPat',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of Global Patents (…US,
                                            European and Japanese patent
                                            offices)</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_globalPat"
                                        :disabled="
                                            !localData.six_ps
                                                .pat_globalPat_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_globalPat_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps.pat_um_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_um_enabled',
                                                    'pat_um',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Number of utility models (filed and
                                            granted by WIPO/IPOPHL)</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_um"
                                        :disabled="
                                            !localData.six_ps.pat_um_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps.pat_um_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_citations_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_citations_enabled',
                                                    'pat_citations',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Patent Citations (i.e., total
                                            number of times a patent has been
                                            cited by other patents)</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_citations"
                                        :disabled="
                                            !localData.six_ps
                                                .pat_citations_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_citations_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_percentCited_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_percentCited_enabled',
                                                    'pat_percentCited',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Percent of Patents Cited (…cited by
                                            other patents one or more
                                            times)</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="
                                            localData.six_ps.pat_percentCited
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .pat_percentCited_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_percentCited_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_umFiled_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_umFiled_enabled',
                                                    'pat_umFiled',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Number Utility Models filed</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_umFiled"
                                        :disabled="
                                            !localData.six_ps
                                                .pat_umFiled_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_umFiled_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_umGranted_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_umGranted_enabled',
                                                    'pat_umGranted',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Number of Utility Models
                                            granted</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_umGranted"
                                        :disabled="
                                            !localData.six_ps
                                                .pat_umGranted_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_umGranted_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_ipFiled_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_ipFiled_enabled',
                                                    'pat_ipFiled',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Number IP Patents filed</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_ipFiled"
                                        :disabled="
                                            !localData.six_ps
                                                .pat_ipFiled_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_ipFiled_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pat_granted_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pat_granted_enabled',
                                                    'pat_granted',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Number of Patents granted</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pat_granted"
                                        :disabled="
                                            !localData.six_ps
                                                .pat_granted_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pat_granted_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>
                            </div>

                            <!-- Products/Processes -->
                            <div class="border rounded p-4">
                                <div class="font-bold mb-2">
                                    Products/Processes
                                </div>

                                <!-- 1. R&D Ideation -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-4 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .prod_rdIdeation_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'prod_rdIdeation_enabled',
                                                    'prod_rdIdeation'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >R&D Ideation informed by industry,
                                            consumer, community, or market needs
                                            aligned with industry</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps.prod_rdIdeation
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .prod_rdIdeation_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .prod_rdIdeation_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>

                                <!-- 2. Technology Readiness -->
                                <div class="mb-4">
                                    <div
                                        class="mb-2 font-medium text-black-700"
                                    >
                                        Technology Readiness (select the
                                        category that best fits the proposed
                                        R&D)
                                    </div>

                                    <div class="space-y-4">
                                        <div
                                            v-for="n in 9"
                                            :key="n"
                                            class="grid grid-cols-12 gap-2 items-start"
                                        >
                                            <!-- Radio -->
                                            <div
                                                class="col-span-12 md:col-span-6 flex items-start space-x-2"
                                            >
                                                <input
                                                    type="radio"
                                                    :name="'trl_group'"
                                                    :value="n"
                                                    v-model="selectedTrl"
                                                    class="mt-1"
                                                />
                                                <label class="cursor-pointer">
                                                    <span class="font-semibold"
                                                        >TRL {{ n }}</span
                                                    >
                                                    <span
                                                        class="ml-1 italic text-gray-600"
                                                        v-if="trlLabels[n]"
                                                        >—
                                                        {{ trlLabels[n] }}</span
                                                    >
                                                </label>
                                            </div>

                                            <!-- Textarea for the selected TRL only -->
                                            <textarea
                                                :id="'prod_trl' + n"
                                                v-model="
                                                    localData.six_ps[
                                                        `prod_trl${n}`
                                                    ]
                                                "
                                                class="col-span-12 md:col-span-6 block rounded border p-2"
                                                :placeholder="`Describe TRL ${n} progress…`"
                                                :disabled="selectedTrl !== n"
                                                :class="
                                                    selectedTrl !== n &&
                                                    'bg-gray-100 opacity-60 cursor-not-allowed'
                                                "
                                            ></textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. Investment and Market Readiness -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-4 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .prod_investment_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'prod_investment_enabled',
                                                    'prod_investment'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Investment and Market Readiness
                                            Level</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps.prod_investment
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .prod_investment_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .prod_investment_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>

                                <!-- 4. R&D Tech Transfer -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-4 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .prod_rdTechtransfer_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'prod_rdTechtransfer_enabled',
                                                    'prod_rdTechtransfer'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >R&D leading to any of the following
                                            Tech Transfer to Commercialization
                                            Modalities:</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps.prod_rdTechtransfer
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .prod_rdTechtransfer_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .prod_rdTechtransfer_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>

                                <!-- 5. R&D Extension -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-4 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .prod_rdExtension_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'prod_rdExtension_enabled',
                                                    'prod_rdExtension'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >R&D leading to Extension
                                            <i
                                                >(i.e., knowledge diffusion and
                                                skills transfer)</i
                                            ></span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps.prod_rdExtension
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .prod_rdExtension_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .prod_rdExtension_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>

                                <!-- 6. Integrated & used market info -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-4 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .prod_integrated_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'prod_integrated_enabled',
                                                    'prod_integrated'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Integrated and used market,
                                            customer/user, trade, system
                                            requirement info in the R&D</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps.prod_integrated
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .prod_integrated_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .prod_integrated_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>

                                <!-- 7. Business Canvas -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-4 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .prod_canvasDev_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'prod_canvasDev_enabled',
                                                    'prod_canvasDev'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >Business canvas developed</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps.prod_canvasDev
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .prod_canvasDev_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .prod_canvasDev_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>

                                <!-- 8. Product Commercialized -->
                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-start"
                                >
                                    <div class="col-span-12 md:col-span-6">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .prod_rdCommercialized_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'prod_rdCommercialized_enabled',
                                                    'prod_rdCommercialized'
                                                )
                                            "
                                        />
                                        <span class="ml-2"
                                            >R&D product is commercialized</span
                                        >
                                    </div>
                                    <textarea
                                        v-model="
                                            localData.six_ps
                                                .prod_rdCommercialized
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .prod_rdCommercialized_enabled
                                        "
                                        class="col-span-12 md:col-span-6 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .prod_rdCommercialized_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                    ></textarea>
                                </div>
                            </div>

                            <!-- People Services -->
                            <div class="border rounded p-4">
                                <div class="font-bold mb-2">
                                    People Services
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .ppl_gradStudies_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'ppl_gradStudies_enabled',
                                                    'ppl_gradStudies',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of faculty provided support
                                            for graduate studies (MS/PhD)</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="
                                            localData.six_ps.ppl_gradStudies
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .ppl_gradStudies_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .ppl_gradStudies_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .ppl_profDev_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'ppl_profDev_enabled',
                                                    'ppl_profDev',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of faculty/ research staff
                                            provided support for continuing
                                            professional development</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.ppl_profDev"
                                        :disabled="
                                            !localData.six_ps
                                                .ppl_profDev_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .ppl_profDev_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .ppl_policies_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'ppl_policies_enabled',
                                                    'ppl_policies',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of policies, policy
                                            recommendations, local and national
                                            legislative bills developed, filed,
                                            and passed</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.ppl_policies"
                                        :disabled="
                                            !localData.six_ps
                                                .ppl_policies_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .ppl_policies_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .ppl_stMsmes_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'ppl_stMsmes_enabled',
                                                    'ppl_stMsmes',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of S&T MSMEs assisted through
                                            skills transfer + Peso Value of S&T
                                            SMEs</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.ppl_stMsmes"
                                        :disabled="
                                            !localData.six_ps
                                                .ppl_stMsmes_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .ppl_stMsmes_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .ppl_stiJobs_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'ppl_stiJobs_enabled',
                                                    'ppl_stiJobs',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of STI jobs created</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.ppl_stiJobs"
                                        :disabled="
                                            !localData.six_ps
                                                .ppl_stiJobs_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .ppl_stiJobs_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .ppl_stStartups_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'ppl_stStartups_enabled',
                                                    'ppl_stStartups',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of S&T startups or
                                            enterprises created</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="
                                            localData.six_ps.ppl_stStartups
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .ppl_stStartups_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .ppl_stStartups_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .ppl_extension_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'ppl_extension_enabled',
                                                    'ppl_extension',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of extension beneficiaries
                                            trained, and extension materials
                                            produced</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.ppl_extension"
                                        :disabled="
                                            !localData.six_ps
                                                .ppl_extension_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .ppl_extension_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>
                            </div>

                            <!-- Places/Partnerships -->
                            <div class="border rounded p-4">
                                <div class="font-bold mb-2">
                                    Places/Partnerships
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_projects_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_projects_enabled',
                                                    'pp_projects',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of projects conducted jointly
                                            with industry</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pp_projects"
                                        :disabled="
                                            !localData.six_ps
                                                .pp_projects_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_projects_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_incubatees_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_incubatees_enabled',
                                                    'pp_incubatees',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of incubatees assisted by
                                            Technology Business Incubators</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pp_incubatees"
                                        :disabled="
                                            !localData.six_ps
                                                .pp_incubatees_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_incubatees_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_investment_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_investment_enabled',
                                                    'pp_investment',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Total investments or grants received
                                            by the startups under the Technology
                                            Business incubators</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pp_investment"
                                        :disabled="
                                            !localData.six_ps
                                                .pp_investment_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_investment_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_pesoValue_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_pesoValue_enabled',
                                                    'pp_pesoValue',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Total Peso Value of
                                            industry-sponsored research
                                            expenditures</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pp_pesoValue"
                                        :disabled="
                                            !localData.six_ps
                                                .pp_pesoValue_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_pesoValue_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_privateS_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_privateS_enabled',
                                                    'pp_privateS',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of individual private sector
                                            entities funding research grants and
                                            contracts</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pp_privateS"
                                        :disabled="
                                            !localData.six_ps
                                                .pp_privateS_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_privateS_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_industryCollab_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_industryCollab_enabled',
                                                    'pp_industryCollab',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of industry
                                            collaborators</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="
                                            localData.six_ps.pp_industryCollab
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .pp_industryCollab_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_industryCollab_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_commCollab_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_commCollab_enabled',
                                                    'pp_commCollab',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of community-based
                                            collaborators</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pp_commCollab"
                                        :disabled="
                                            !localData.six_ps
                                                .pp_commCollab_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_commCollab_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_grants_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_grants_enabled',
                                                    'pp_grants',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of grants, contracts and
                                            sub-agreements from private sector
                                            entities</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pp_grants"
                                        :disabled="
                                            !localData.six_ps.pp_grants_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_grants_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pp_umCommercialized_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pp_umCommercialized_enabled',
                                                    'pp_umCommercialized',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of utility models
                                            commercialized/adopted by
                                            communities, LGUs, independent
                                            enterprises</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="
                                            localData.six_ps.pp_umCommercialized
                                        "
                                        :disabled="
                                            !localData.six_ps
                                                .pp_umCommercialized_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pp_umCommercialized_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>
                            </div>

                            <!-- Policies -->
                            <div class="border rounded p-4">
                                <div class="font-bold mb-2">Policies</div>

                                <div
                                    class="grid grid-cols-12 gap-2 mb-2 items-center"
                                >
                                    <div class="col-span-12 md:col-span-8">
                                        <input
                                            type="checkbox"
                                            v-model="
                                                localData.six_ps
                                                    .pol_policies_enabled
                                            "
                                            @change="
                                                toggleSixPs(
                                                    'pol_policies_enabled',
                                                    'pol_policies',
                                                    'number'
                                                )
                                            "
                                        />
                                        <span class="ml-2">
                                            Number of policies, policy
                                            recommendations, local and national
                                            legislative bills developed, filed,
                                            and passed</span
                                        >
                                    </div>
                                    <input
                                        type="number"
                                        v-model="localData.six_ps.pol_policies"
                                        :disabled="
                                            !localData.six_ps
                                                .pol_policies_enabled
                                        "
                                        class="col-span-12 md:col-span-4 block rounded border p-2"
                                        :class="
                                            !localData.six_ps
                                                .pol_policies_enabled &&
                                            'bg-gray-100 opacity-60 cursor-not-allowed'
                                        "
                                        min="0"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                
                <br />

                <!-- (13) TARGET BENEFICIARIES -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        TARGET BENEFICIARIES <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor v-model="localData.beneficiaries" />
                    </div>
                </div>
                <br />

                <!-- (14) SUSTAINABILITY PLAN -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        SUSTAINABILITY PLAN (if applicable)
                    </div>
                    <div class="p-6">
                        <TinyEditor v-model="localData.sustainability" />
                    </div>
                </div>
            
            <br />

            <!-- (15) GENDER AND DEVELOPMENT (GAD) SCORE -->
            <div class="border rounded shadow-lg bg-white">
                <div
                    class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                >
                    GENDER AND DEVELOPMENT (GAD) SCORE
                    <span class="text-red-500">*</span>
                </div>
                <div class="p-6 space-y-4">
                    <AlertBox type="warning" margin="mb-2">
                        <h2 class="text-lg font-semibold">Note:</h2>
                        <p>
                            To get GAD Score, please
                            <a
                                href="https://dpmis.dost.gov.ph/images/gad_score.xlsx"
                                target="_blank"
                                class="underline text-blue-800 hover:text-blue-600"
                                >CLICK HERE</a
                            >
                            to download the file and then upload in Step 6.
                        </p>
                    </AlertBox>
                    <input
                        type="number"
                        v-model="localData.gad_score"
                        step="any"
                        class="w-full border p-2 rounded"
                        required
                    />
                </div>
            </div>
            <br />

            <div v-if="isRDProject || isStartupProject">
                <!-- (16) LIMITATIONS OF THE PROJECT -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        LIMITATIONS OF THE PROJECT
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor v-model="localData.limitations" />
                    </div>
                </div>
                <br />

                <!-- (17) LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        LIST OF RISKS AND ASSUMPTIONS
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor v-model="localData.risks_assumptions" />
                    </div>
                </div>

                <!-- (18) LITERATURE CITED -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        LITERATURE CITED/REFERENCES
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor v-model="localData.literature_cited" />
                    </div>
                </div>
            </div>
            <br />

            <!-- (19) MARKETING -->
            <div v-if="isStartupProject">
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        MARKETING AND COMMERCIAL VIABILITY
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.marketing_commercial_viability"
                        />
                    </div>
                </div>
            </div>
            <br />

            <!-- (20) Project Management -->
            <div v-if="checkIsNonRDProject">
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        PROJECT MANAGEMENT (not to exceed one page)
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor v-model="localData.project_management" />
                    </div>
                </div>
            </div>
            <br />

            <!-- DISCUSSION  -->
            <div v-if="checkIsProgram(proposalType.value)">
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        DISCUSSION ON THE RESULTS OF RELATED FOST-GIA FUNDED
                        PROGRAMS/PROJECTS PREVIOUSLY HANDLED BY THE SAME PROGRAM
                        LEADER (if any)
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.marketing_commercial_viability"
                        />
                    </div>
                </div>
            </div>
            <br />

            <!-- Actions -->
            <div
                class="flex items-center justify-between pt-2"
                v-if="activeTab === 'details'"
            >
                <!-- <button 
          @click="goBackToStep3" 
          type="button" 
          class="px-4 py-2 rounded bg-red-600 text-white hover:bg-red-700">
          ← Back to Step 2 Main Page
        </button> -->

                <a
                    href="/dashboard"
                    class="px-4 py-2 border rounded bg-white hover:bg-gray-50"
                >
                    Cancel
                </a>

                <!-- Save & Next (Details → LIB) -->
                <button
                    type="button"
                    @click="handleNext"
                    class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700"
                >
                    Next →
                </button>
            </div>
        </form>
        <div v-if="isLoadingLib" class="flex items-center justify-center py-8">
            <svg
                class="animate-spin h-6 w-6 text-blue-500 mr-2"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
            >
                <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                ></circle>
                <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8v8z"
                ></path>
            </svg>
            <span class="text-gray-600">Loading Line-Item Budget...</span>
        </div>
        <div v-else>
            <CounterpartTable
                :key="libKey"
                v-if="activeTab === 'lib'"
                :projectId="props.projectId"
                :submissionId="finalSubmissionId"
                :is-loading-lib="isLoadingLib"
                @update:isBelowThreshold="isBelowThreshold"
            />
        </div>
        <!-- LIB Actions -->
        <div v-if="activeTab === 'lib'" class="flex justify-center pt-4">
            <!-- <button 
        class="px-4 py-2 rounded bg-red-600 text-white hover:bg-red-700"  
        @click="goBackToStep3">
        ← Back to Step 2 Main Page
      </button> -->

            <!-- Save & Close (emits back to parent) -->
            <!-- <button
                type="button"
                class="px-6 py-2 rounded bg-green-600 text-white hover:bg-green-700"
                @click="$emit('component-saved', localData)"
            >
                Save & Close
            </button> -->
        </div>
    </div>
</template>
