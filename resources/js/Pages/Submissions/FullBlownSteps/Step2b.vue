<script setup>
import { ref, computed, onMounted, watch, watchEffect } from "vue";
import { storeToRefs } from "pinia";
import axios from "axios";
import TinyEditor from "@/Components/TinyEditor.vue";
import AlertBox from "@/Components/AlertBox.vue";
import Multiselect from "vue-multiselect";
import "vue-multiselect/dist/vue-multiselect.css";
import AddnewButton from "@/Components/AddnewButton.vue";
import { useProposalFormStore } from "@/stores/proposalFormStore";
import Swal from "sweetalert2";

const proposalFormStore = useProposalFormStore();
const { libraries, selectedConcept } = storeToRefs(proposalFormStore);
// ✅ read revision_id from URL query
const revisionIdParam = new URLSearchParams(window.location.search).get("revision_id");
const revisionId = revisionIdParam ? Number(revisionIdParam) : null;

const props = defineProps({
    submissionId: {
        type: [Number, String],
        required: true,
    },
    revisionId: [Number, String],
    isRevisionMode: Boolean,
    onPrev: Function,
    onNext: Function,
});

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

const localData = computed({
    get: () => proposalFormStore.formData.step2b,
    set: (val) => proposalFormStore.updateStep("step2b", val),
});

const researchTypeList = ref([
    { id: null, label: "-- Select Research Type --" },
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
        proposalFormStore.updateStep("step2b", {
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
        proposalFormStore.updateStep("step2b", {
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
        proposalFormStore.updateStep("step2b", { cooperating_agencies: csv });
    },
});
const selectedResearchType = computed({
    get: () =>
        researchTypeList.value.find(
            (i) => i.id === localData.value.research_type
        ) || null,
    set: (s) =>
        proposalFormStore.updateStep("step2b", {
            research_type: s?.id ?? null,
        }),
});

const selectedHnrda = computed({
    get: () =>
        hnrda.value.find((i) => i.hnrda_id === localData.value.hnrda_id) ||
        null,
    set: (s) =>
        proposalFormStore.updateStep("step2b", {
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
        proposalFormStore.updateStep("step2b", {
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
        proposalFormStore.updateStep("step2b", { sdg_ids: csv });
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
        proposalFormStore.updateStep("step2b", { socioE_ids: csv });
    },
});
const selectedPortfolio = computed({
    get() {
        const id = Number(
            localData.value.portfolio_ids?.replace(/"/g, "").trim()
        );
        return (
            (libraries.value.portfolio || []).find(
                (i) => Number(i.portfolio_id) === id
            ) || null
        );
    },
    set(s) {
        proposalFormStore.updateStep("step2b", {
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
        proposalFormStore.updateStep("step2b", {
            pillars_id: s?.pillars_id ?? null,
        }),
});
const selectedPriorityAreas = computed({
    get: () =>
        priorityAreas.value.find(
            (i) => Number(i.pareas_id) === Number(localData.value.pareas_id)
        ) || null,
    set: (s) =>
        proposalFormStore.updateStep("step2b", {
            pareas_id: s?.pareas_id ?? null,
        }),
});

/* ===== Sites of Implementation ===== */
const countries = ref([]);
const sitesOfImplementation = ref([
    {
        site_id: null,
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
    // reset local selections
    site.region = site.province = site.municipality = site.barangay = "";

    // reset option lists
    site.regions = [];
    site.provinces = [];
    site.municipalities = [];
    site.barangays = [];

    if (Number(site.country) === 177) {
        await ensurePhilippinesOptions(site); // ✅ loads regions immediately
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
async function addSite() {
    const newSite = {
        site_id: null,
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
    };

    sitesOfImplementation.value.push(newSite);

    await ensurePhilippinesOptions(newSite);
}

async function removeSite(index, site) {
    const result = await Swal.fire({
        icon: "warning",
        title: "Remove Site of Implementation?",
        text: "This will delete the selected site directly from the database.",
        showCancelButton: true,
        confirmButtonText: "Yes, remove it",
        cancelButtonText: "Cancel",
        reverseButtons: true,
        confirmButtonColor: "#dc2626",
    });

    if (!result.isConfirmed) return;

    try {
        // If site is already saved in DB, delete it from database
        if (site?.site_id) {
            await axios.delete(`/submission-implementation-sites/${site.site_id}`, {
                params: {
                    submission_id: props.submissionId ?? proposalFormStore.submissionId,
                },
            });
        }

        // Remove from frontend array
        sitesOfImplementation.value.splice(index, 1);

        Swal.fire({
            icon: "success",
            title: "Removed",
            text: "Site of Implementation has been removed.",
            timer: 1500,
            showConfirmButton: false,
        });
    } catch (error) {
        console.error("Failed to remove site:", error);

        Swal.fire({
            icon: "error",
            title: "Remove Failed",
            text:
                error?.response?.data?.message ||
                "Unable to remove the selected site.",
        });
    }
}

async function hydrateSitesFromPayload(c) {
    const rows = c?.site_of_implementations || [];
    if (!rows.length) return;

    const hydratedSites = [];

    for (const r of rows) {
        const site = {
            site_id: r.site_id ?? r.id ?? null,
            country: Number(r.country_id ?? 177),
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

       if (Number(site.country) === 177) {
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

async function prefillFromConcept() {
    const c = selectedConcept.value?.concept;
    if (!c) return;

    const current = localData.value || {};

    proposalFormStore.updateStep("step2b", {
        public_title: hasReal(current.public_title)
            ? current.public_title
            : c.public_title || "",

        target_start_date: hasReal(current.target_start_date)
            ? fmtDate(current.target_start_date)
            : fmtDate(c.target_start_date),

        target_completion_date: hasReal(current.target_completion_date)
            ? fmtDate(current.target_completion_date)
            : fmtDate(c.target_completion_date),

        implementing_agency_id: hasReal(current.implementing_agency_id)
            ? current.implementing_agency_id
            : c.implementing_agency_id ?? null,

        co_implementing_agency_ids: hasReal(current.co_implementing_agency_ids)
            ? current.co_implementing_agency_ids
            : c.co_implementing_agency_ids ?? "",

        cooperating_agencies: hasReal(current.cooperating_agencies)
            ? current.cooperating_agencies
            : c.cooperating_agency_id
            ? `"${c.cooperating_agency_id}"`
            : "",

        research_type: hasReal(current.research_type)
            ? current.research_type
            : c.research_type ?? null,

        hnrda_id: hasReal(current.hnrda_id)
            ? current.hnrda_id
            : c.hnrda_id ?? null,

        hnrda_item_id: hasReal(current.hnrda_item_id)
            ? current.hnrda_item_id
            : c.hnrda_item_id ?? null,

        sdg_ids: hasReal(current.sdg_ids)
            ? current.sdg_ids
            : c.sdg_ids ?? "",

        socioE_ids: hasReal(current.socioE_ids)
            ? current.socioE_ids
            : c.socioE_ids ?? "",

        portfolio_ids: hasReal(current.portfolio_ids)
            ? current.portfolio_ids
            : c.portfolio_ids ?? "",

        pillars_id: hasReal(current.pillars_id)
            ? Number(current.pillars_id)
            : hasReal(c.pillars_id)
            ? Number(c.pillars_id)
            : null,

        pareas_id: hasReal(current.pareas_id)
            ? Number(current.pareas_id)
            : hasReal(c.pareas_id)
            ? Number(c.pareas_id)
            : null,

        executive_summary: hasReal(current.executive_summary)
            ? current.executive_summary
            : c.executive_summary || "",

        introduction: hasReal(current.introduction)
            ? current.introduction
            : c.introduction || "",

        rationale: hasReal(current.rationale)
            ? current.rationale
            : c.rationale || "",

        scientific_framework: hasReal(current.scientific_framework)
            ? current.scientific_framework
            : c.scientific_framework || "",

        objectives: hasReal(current.objectives)
            ? current.objectives
            : c.objectives || "",

        specific_objectives: hasReal(current.specific_objectives)
            ? current.specific_objectives
            : c.specific_objectives || "",

        literature: hasReal(current.literature)
            ? current.literature
            : c.literature || "",

        methodology: hasReal(current.methodology)
            ? current.methodology
            : c.methodology || "",

        expected_outcome: hasReal(current.expected_outcome)
            ? current.expected_outcome
            : c.expected_outcome || "",

        social_impact: hasReal(current.social_impact)
            ? current.social_impact
            : c.social_impact || "",

        economic_impact: hasReal(current.economic_impact)
            ? current.economic_impact
            : c.economic_impact || "",

        beneficiaries: hasReal(current.beneficiaries)
            ? current.beneficiaries
            : c.beneficiaries || "",

        sustainability: hasReal(current.sustainability)
            ? current.sustainability
            : c.sustainability || "",

        limitations: hasReal(current.limitations)
            ? current.limitations
            : c.limitations || "",

        risks_assumptions: hasReal(current.risks_assumptions)
            ? current.risks_assumptions
            : c.risks_assumptions || "",

        literature_cited: hasReal(current.literature_cited)
            ? current.literature_cited
            : c.literature_cited || "",

        project_management: hasReal(current.project_management)
            ? current.project_management
            : c.project_management || "",

        startup_background: hasReal(current.startup_background)
            ? current.startup_background
            : c.startup_background || "",

        marketing_commercial_viability: hasReal(current.marketing_commercial_viability)
            ? current.marketing_commercial_viability
            : c.marketing_commercial_viability || "",

        results_rd_conducted: hasReal(current.results_rd_conducted)
            ? current.results_rd_conducted
            : c.results_rd_conducted || "",

        gad_score: hasReal(current.gad_score)
            ? current.gad_score
            : c.gad_score || "",
    });

    // ✅ only hydrate concept sites if saved sites are still empty
    const hasSavedSites =
        Array.isArray(sitesOfImplementation.value) &&
        sitesOfImplementation.value.length > 0 &&
        sitesOfImplementation.value.some((site) => hasReal(site.country));

    if (!hasSavedSites && Array.isArray(c.site_of_implementations) && c.site_of_implementations.length) {
        await hydrateSitesFromPayload(c);
    }
}

async function loadSavedStep2bIfAny() {
    if (!proposalFormStore.submissionId) return false;

    try {
        const { data } = await axios.get(
            `/submissions/${proposalFormStore.submissionId}/step2b`
        );

        if (hasAnyStep2bData(data)) {
            proposalFormStore.updateStep("step2b", {
                ...proposalFormStore.formData.step2b,
                ...data,
                target_start_date: fmtDate(data.target_start_date),
                target_completion_date: fmtDate(data.target_completion_date),
                program_equipments: Array.isArray(data.program_equipments)
                    ? data.program_equipments
                    : [],
            });

            if (Array.isArray(data.submission?.implementation_sites)) {
                await hydrateSitesFromPayload({
                    site_of_implementations: data.submission.implementation_sites,
                });
            }

            return true;
        }
    } catch (e) {
        console.warn("No saved step2b yet:", e);
    }

    return false;
}

onMounted(async () => {
    try {
        const { data } = await axios.get("/api/locations/countries");
        countries.value = data;
    } catch {}

    // ✅ call both
    await loadSavedStep2bIfAny();
    await prefillFromConcept();

    // ✅ make Region visible immediately for PH-default sites
    for (const site of sitesOfImplementation.value) {
        await ensurePhilippinesOptions(site);
    }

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

// If the user changes concept after coming back from step1
watch(selectedConcept, async (v) => {
    if (!v) return;
    await prefillFromConcept();
});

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
    if (!localData.value.specific_objectives)errors.push("Specific Objectives");
    const rationaleText = htmlToText(localData.value.rationale);
    const wc = countWords(rationaleText);

    if (!rationaleText) {
    errors.push("Rationale / Significance");
    } else if (wc > 300) {
    errors.push(`Rationale / Significance must not exceed 300 words (currently ${wc}).`);
    }
    if (!localData.value.gad_score) errors.push("GAD Score");
    if (!localData.value.methodology) errors.push("Methodology");

    // Shared (Program + Project)
    if (!selectedSdg.value || selectedSdg.value.length === 0)
        errors.push("SDG Addressed");
    if (!selectedsocioE.value || selectedsocioE.value.length === 0)
        errors.push("8-Point Socio-Economic Agenda");
    if (!localData.value.portfolio_ids) errors.push("DOST Portfolio");

    // Conditional per type
    if (checkIsProgram(type)) {
        if (!localData.value.program_equipments.length)
            errors.push("Summary of Equipment Relevant to the Program");
    }

    if (checkIsTechnicomProject(type)) {
        if (!localData.value.results_rd_conducted.length)
            errors.push("Results of Previous R&D Conducted");
    }
    if (checkIsRDProject(type) || checkIsNonRDProject(type) || checkIsStartupProject(type)) {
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
         if (!localData.value.literature_cited) errors.push("Literature Cited");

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

    }

    if (checkIsStartupProject(type)) {
        if (!localData.value.marketing_commercial_viability)
            errors.push("Marketing and Commercial Viability");
        if (!localData.value.startup_background)
            errors.push("Startup Background");

    }

    if (checkIsNonRDProject(type)) {
        if (!localData.value.project_management)
            errors.push("Project Management");
    }

    return errors;
}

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

    // Continue saving as before
    if (!formRef.value.checkValidity()) return formRef.value.reportValidity();

    if (selectedConcept.value?.concept?.concept_id) {
        localData.value.concept_id = selectedConcept.value.concept.concept_id;
    }

    window.sitesOfImplementation = sitesOfImplementation.value;

    if (proposalFormStore.submissionId) {
        await proposalFormStore.saveStep(2, "step2b");
        emit("next");
    }
}

function handlePrev() {
    emit("prev");
}

/* Pillar → Areas filter */
const pillarToAreasMap = { 1: [1, 2], 2: [3, 4, 5], 3: [6, 7], 4: [8], 5: [9] };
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
        if (!ok) proposalFormStore.updateStep("step2b", { pareas_id: null });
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

function checkIsRDProject(type) {
    return type === 2;
}

function checkIsNonRDProject(type) {
    return type === 4;
}

function checkIsStartupProject(type) {
    return type === 6;
}

function checkIsTechnicomProject(type) {
    return type === 7;
}
const { formData } = storeToRefs(proposalFormStore);

const proposalType = computed(() => {
  // 1) From Step 2b payload (what you showed in your log)
  const fromStep2b = localData.value?.proposal_type;

  // 2) From an earlier step (if you store it there)
  const fromStep1 = formData.value.step1?.proposal_type;
  const fromStep2a = formData.value.step2a?.proposal_type;

  // 3) From the linked concept (if any)
  const fromConcept = selectedConcept.value?.concept?.proposal_type;

  // Priority: explicit form data → concept → fallback 0
  return Number(
    fromStep2b ??
      fromStep2a ??
      fromStep1 ??
      fromConcept ??
      0
  );
});



const isRDOrNonRDProposal = computed(
    () => proposalType.value === 1 || proposalType.value === 2
);

const rdPortfolioOption = computed(() => {
    return (portfolio.value || []).find(
        (item) => Number(item.portfolio_id) === 1
    ) || null;
});

const filteredPortfolioOptions = computed(() => {
    if (isRDOrNonRDProposal.value) {
        return rdPortfolioOption.value ? [rdPortfolioOption.value] : [];
    }

    return (portfolio.value || []).filter(
        (item) => Number(item.portfolio_id) !== 1
    );
});

watchEffect(() => {
    const isRd = isRDOrNonRDProposal.value;
    const current = String(localData.value.portfolio_ids || "")
        .replace(/"/g, "")
        .trim();

    if (isRd && current !== "1") {
        proposalFormStore.updateStep("step2b", {
            portfolio_ids: `"1"`,
        });
    }

    if (!isRd && current === "1") {
        proposalFormStore.updateStep("step2b", {
            portfolio_ids: null,
        });
    }
});

// Clears the paired value when the *_enabled checkbox is turned OFF
const toggleSixPs = (enabledKey, valueKey, type = "text") => {
    const s = localData.value.six_ps;
    if (!s[enabledKey]) {
        s[valueKey] = type === "number" ? null : "";
    }
};

const showEquipmentModal = ref(false);
const equipmentForm = ref({
    equipment_name: "",
    num_existing_equipment: "",
    num_existing_equipment_collaborating: "",
    num_to_purchased: "",
    justification: "",
});


function addEquipment() {
    localData.value.program_equipments.push({ ...equipmentForm.value });
    showEquipmentModal.value = false;
    equipmentForm.value = {
        equipment_name: "",
        num_existing_equipment: "",
        num_existing_equipment_collaborating: "",
        num_to_purchased: "",
        justification: "",
    };
}

function removeEquipment(index) {
    localData.value.program_equipments.splice(index, 1);
}

const isSubmitted = ref(false);

function scrollToFirstError() {
    const errorElement = document.querySelector(
        '.multiselect[aria-invalid="true"], .border-red-500'
    );
    if (errorElement) {
        errorElement.scrollIntoView({ behavior: "smooth", block: "center" });
    } else {
        window.scrollTo({ top: 0, behavior: "smooth" });
    }
}
onMounted(() => {
    if (!props.submissionId) {
       // console.warn("[Step2b] ❌ Missing submissionId prop!");
    } else {
       //("[Step2b] ✅ Received submissionId:", props.submissionId);
    }
});

const updateLoading = ref(false);

async function updateRevision() {
  if (updateLoading.value) return;
  updateLoading.value = true;

  try {
    const payload = {
      submission_id: props.submissionId,
      revision_id: Number(revisionId), // ✅ ensure numeric
      step2b: formData.value.step2b,   // your data
    };

    const { data } = await axios.post(`/api/submissions/revise/update`, payload);

    Swal.fire({
      icon: "success",
      title: "Revision Saved",
      text: "Your changes have been saved.",
      timer: 2000,
      showConfirmButton: false,
    });
  } catch (error) {
    console.error(error);
    Swal.fire({
      icon: "error",
      title: "Update Failed",
      text: "An error occurred while saving your revision.",
    });
  } finally {
    updateLoading.value = false;
  }
}

function DoneRevision() {
  const id = props.submissionId ?? proposalFormStore.submissionId;
  if (id) {
    window.location.href = `/submissions/${id}/view`;
  } else {
    Swal.fire({
      icon: "error",
      title: "Missing Submission ID",
      text: "Cannot redirect without a valid submission ID.",
    });
  }
}


watch(
  () => localData.value.target_start_date,
  (newStart) => {
    if (
      localData.value.target_completion_date &&
      localData.value.target_completion_date < newStart
    ) {
      localData.value.target_completion_date = newStart;
    }
  }
);

async function ensurePhilippinesOptions(site) {
    if (Number(site.country) !== 177) return;

    // Load Regions if empty
    if (!Array.isArray(site.regions) || site.regions.length === 0) {
        const { data } = await axios.get(`/api/locations/regions/177`);
        site.regions = data;
    }

    // If region already selected, load provinces (useful for hydration)
    if (site.region && (!Array.isArray(site.provinces) || site.provinces.length === 0)) {
        const { data } = await axios.get(`/api/locations/provinces/${site.region}`);
        site.provinces = data;
    }

    // If province already selected, load municipalities
    if (site.province && (!Array.isArray(site.municipalities) || site.municipalities.length === 0)) {
        const { data } = await axios.get(`/api/locations/municipalities/${site.province}`);
        site.municipalities = data;
    }

    // If municipality already selected, load barangays
    if (site.municipality && (!Array.isArray(site.barangays) || site.barangays.length === 0)) {
        const { data } = await axios.get(`/api/locations/barangays/${site.municipality}`);
        site.barangays = data;
    }
}
const htmlToText = (html) => {
  if (!html) return "";
  const el = document.createElement("div");
  el.innerHTML = html;

  // convert &nbsp; to space and trim
  return (el.textContent || el.innerText || "")
    .replace(/\u00A0/g, " ")
    .replace(/\s+/g, " ")
    .trim();
};

const countWords = (text) => {
  if (!text) return 0;
  return text.trim().split(/\s+/).filter(Boolean).length;
};

const rationalePlainText = computed(() => htmlToText(localData.value.rationale));
const rationaleWordCount = computed(() => countWords(rationalePlainText.value));
const targetStartDateRef = ref(null);
const targetEndDateRef = ref(null);

const openPicker = (inputRef) => {
    inputRef?.showPicker?.();
};

const blockTyping = (e) => {
    e.preventDefault();
};
</script>

<template>
    <div class="container mx-auto p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-2">
            Step 2: Basic Information
        </h2>
        <hr class="border-gray-300 mb-6" />

        <form ref="formRef" @submit.prevent="handleNext" class="space-y-6">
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
                            <span>
                                {{
                                    checkIsProgram(proposalType)
                                        ? "Program Title"
                                        : "Project Title"
                                }}
                                <span class="text-red-500">*</span></span
                            >
                        </label>
                        <textarea
                            v-model="localData.public_title"
                            class="w-full border p-3 rounded"
                            required
                        ></textarea>
                    </div>

                    <!-- Project Duration -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Start Target Date -->
                        <div>
                            <label class="font-bold text-left">
                                Start Date:
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="w-full mt-2">
                                <div class="relative">
                                    <input
                                        ref="targetStartDateRef"
                                        type="date"
                                        v-model="localData.target_start_date"
                                        @keydown="blockTyping"
                                        @keypress="blockTyping"
                                        @beforeinput="blockTyping"
                                        @paste.prevent
                                        @drop.prevent
                                        class="w-full border p-2 pr-10 rounded cursor-pointer"
                                        required
                                    />

                                    <button
                                        type="button"
                                        @click="openPicker(targetStartDateRef)"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                                    >
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- End Target Date -->
                        <div>
                            <label class="font-bold text-left">
                                End Date:
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="w-full mt-2">
                                <div class="relative">
                                    <input
                                        ref="targetEndDateRef"
                                        type="date"
                                        v-model="localData.target_completion_date"
                                        :min="localData.target_start_date"
                                        @keydown="blockTyping"
                                        @keypress="blockTyping"
                                        @beforeinput="blockTyping"
                                        @paste.prevent
                                        @drop.prevent
                                        class="w-full border p-2 pr-10 rounded cursor-pointer"
                                        required
                                    />

                                    <button
                                        type="button"
                                        @click="openPicker(targetEndDateRef)"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-600 hover:text-black"
                                    >
                                    </button>
                                </div>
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
                    COOPERATING AGENCY/IES <span class="text-red-500">*</span>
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
            <div
                v-if="
                    checkIsRDProject(proposalType) ||
                    checkIsNonRDProject(proposalType) ||
                    checkIsStartupProject(proposalType)
                "
            >
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200 flex items-center justify-between"
                    >
                        <span
                            >Site(s) of Implementation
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
                            :key="site.site_id || index"
                            class="border rounded p-4 relative"
                        >
                        <div class="flex justify-end mb-3">
                            <button
                                type="button"
                                @click="removeSite(index, site)"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded bg-red-600 text-white text-sm hover:bg-red-700"
                            >
                                <font-awesome-icon icon="fa-solid fa-trash" />
                                Remove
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
                                            :disabled="site.country !== 177"
                                            :class="{
                                                'bg-gray-100 cursor-not-allowed text-gray-500':
                                                    site.country !== 177,
                                            }"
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
                                            :disabled="site.country !== 177"
                                            :class="{
                                                'bg-gray-100 cursor-not-allowed text-gray-500':
                                                    site.country !== 177,
                                            }"
                                        >
                                            <option value="">
                                                Select Province
                                            </option>
                                            <option
                                                v-for="province in site.provinces"
                                                :key="province.province_id"
                                                :value="province.province_id"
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
                                            @change="onMunicipalityChange(site)"
                                            class="w-full border rounded p-2"
                                            :disabled="site.country !== 177"
                                            :class="{
                                                'bg-gray-100 cursor-not-allowed text-gray-500':
                                                    site.country !== 177,
                                            }"
                                        >
                                            <option value="">
                                                Select Municipality
                                            </option>
                                            <option
                                                v-for="muni in site.municipalities"
                                                :key="muni.municipality_id"
                                                :value="muni.municipality_id"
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
                                            :disabled="site.country !== 177"
                                            :class="{
                                                'bg-gray-100 cursor-not-allowed text-gray-500':
                                                    site.country !== 177,
                                            }"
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
                    {{
                        isRDOrNonRDProposal
                            ? "R&D PROGRAM / PROPOSAL CLASSIFICATION"
                            : "PROPOSAL CLASSIFICATION"
                    }}
                </div>
                <div class="p-6 space-y-4">
                    <template v-if="isRDOrNonRDProposal">
                        <!-- Type of Research -->
                        <div>
                            <label class="font-bold text-left"
                                >Type of Research:
                                <span class="text-red-500">*</span></label
                            >
                            <div class="w-full mt-2">
                                <Multiselect
                                    v-model="selectedResearchType"
                                    :options="researchTypeList"
                                    :multiple="false"
                                    placeholder="Select Research Type"
                                    track-by="id"
                                    label="label"
                                    :class="[
                                        'border rounded',
                                        isSubmitted && !selectedResearchType
                                            ? 'border-red-500'
                                            : 'border-gray-500',
                                    ]"
                                />
                                <p
                                    v-if="isSubmitted && !selectedResearchType"
                                    class="text-red-500 text-sm mt-1"
                                >
                                    This field is required.
                                </p>
                            </div>
                        </div>

                        <!-- R&D Priority Area and Program (HNRDA) -->
                        <label class="block font-bold text-left"
                            >R&D Priority Area and Program</label
                        >

                    </template>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- HNRDA -->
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
                                        :class="[
                                            'border rounded',
                                            isSubmitted && !selectedHnrda
                                                ? 'border-red-500'
                                                : 'border-gray-500',
                                        ]"
                                    />
                                    <p
                                        v-if="isSubmitted && !selectedHnrda"
                                        class="text-red-500 text-sm mt-1"
                                    >
                                        This field is required.
                                    </p>
                                </div>
                            </div>

                            <!-- HNRDA Item -->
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
                                        :class="[
                                            'border rounded',
                                            isSubmitted && !selectedHnrdaItem
                                                ? 'border-red-500'
                                                : 'border-gray-500',
                                        ]"
                                    />
                                    <p
                                        v-if="isSubmitted && !selectedHnrdaItem"
                                        class="text-red-500 text-sm mt-1"
                                    >
                                        This field is required.
                                    </p>
                                </div>
                            </div>
                        </div>
                    <!-- SDG -->
                    <div>
                        <label class="font-bold text-left"
                            >Sustainable Development Goal (SDG) Addressed:
                            <span class="text-red-500">*</span></label
                        >
                        <div class="w-full mt-2">
                            <Multiselect
                                v-model="selectedSdg"
                                :options="sdg"
                                :multiple="true"
                                placeholder="Select SDG"
                                track-by="sdg_id"
                                label="title"
                                :class="[
                                    'border rounded',
                                    isSubmitted &&
                                    (!selectedSdg || selectedSdg.length === 0)
                                        ? 'border-red-500'
                                        : 'border-gray-500',
                                ]"
                            />
                            <p
                                v-if="
                                    isSubmitted &&
                                    (!selectedSdg || selectedSdg.length === 0)
                                "
                                class="text-red-500 text-sm mt-1"
                            >
                                This field is required.
                            </p>
                        </div>
                    </div>

                    <!-- Socio-Economic Agenda -->
                    <div>
                        <label class="font-bold text-left"
                            >8-Point Socio-Economic Agenda:
                            <span class="text-red-500">*</span></label
                        >
                        <div class="w-full mt-2">
                            <Multiselect
                                v-model="selectedsocioE"
                                :options="socioeconomic"
                                :multiple="true"
                                placeholder="Select 8-Point Socio-Economic Agenda"
                                track-by="socioE_id"
                                label="title"
                                :class="[
                                    'border rounded',
                                    isSubmitted &&
                                    (!selectedsocioE ||
                                        selectedsocioE.length === 0)
                                        ? 'border-red-500'
                                        : 'border-gray-500',
                                ]"
                            />
                            <p
                                v-if="
                                    isSubmitted &&
                                    (!selectedsocioE ||
                                        selectedsocioE.length === 0)
                                "
                                class="text-red-500 text-sm mt-1"
                            >
                                This field is required.
                            </p>
                        </div>
                    </div>

                    <!-- DOST Portfolio -->
                    <div>
                        <label class="font-bold text-left">
                            DOST Portfolio:
                            <span class="text-red-500">*</span>
                        </label>

                        <div class="w-full mt-2">
                            <template v-if="isRDOrNonRDProposal">
                                <input
                                    type="text"
                                    value="Research and Development"
                                    readonly
                                    class="w-full border rounded px-3 py-2 bg-gray-100 text-black border-gray-500"
                                />
                            </template>

                            <template v-else>
                                <Multiselect
                                    v-model="selectedPortfolio"
                                    :options="filteredPortfolioOptions"
                                    :multiple="false"
                                    :can-clear="true"
                                    :searchable="true"
                                    :close-on-select="true"
                                    placeholder="Select DOST Portfolio"
                                    track-by="portfolio_id"
                                    label="title"
                                    :class="[
                                        'border rounded',
                                        isSubmitted && !localData.portfolio_ids
                                            ? 'border-red-500'
                                            : 'border-gray-500'
                                    ]"
                                />
                            </template>

                            <p
                                v-if="isSubmitted && !localData.portfolio_ids"
                                class="text-red-500 text-sm mt-1"
                            >
                                This field is required.
                            </p>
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
                    EXECUTIVE SUMMARY <span class="text-red-500">*</span>
                </div>
                <div class="p-6">
                    <TinyEditor
                        v-model="localData.executive_summary"
                        :submission-id="submissionId"
                        class="border border-gray-300"
                        required
                    />
                </div>
            </div>

            
            <div v-if=" checkIsStartupProject(proposalType)">
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        STARTUP BACKGROUND <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.startup_background"
                            :submission-id="submissionId"
                            class="border border-gray-300"
                            required
                        />
                    </div>
                </div>
            </div>


            <!-- (8) INTRODUCTION -->
            <div class="border rounded shadow-lg bg-white">
                <div class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200">
                    INTRODUCTION
                </div>
                <div class="p-6 space-y-4">
                <div v-if="checkIsRDProject(proposalType) || checkIsNonRDProject(proposalType) || checkIsStartupProject(proposalType) || checkIsTechnicomProject(proposalType)"
                     class="space-y-2">
                  <div>
                    <label class="block font-bold text-left">
                      INTRODUCTION : <span class="text-red-500">*</span>
                    </label>
                
                    <!-- remove/override any default bottom margin from TinyEditor -->
                    <TinyEditor
                      class="!mb-1"
                      v-model="localData.introduction"
                      :submission-id="submissionId"
                      required
                    />
                  </div>
                </div>
                <div v-if="checkIsRDProject(proposalType) || checkIsStartupProject(proposalType) || checkIsTechnicomProject(proposalType)">       
                  <div>
                    <label class="block font-bold text-left">
                      SCIENTIFIC BASIS / THEORETICAL FRAMEWORK : <span class="text-red-500">*</span>
                    </label>
                
                    <TinyEditor
                      class="!mb-0"
                      v-model="localData.scientific_framework"
                      :submission-id="submissionId"
                      required
                    />
                  </div>
                </div>

                    <div>
                        <label class="block font-bold text-left"
                            >GENERAL OBJECTIVES :
                            <span class="text-red-500">*</span></label
                        >
                        <TinyEditor
                            v-model="localData.objectives"
                            :submission-id="submissionId"
                            required
                        />
                    </div>
                    <div>
                        <label class="block font-bold text-left"
                            >SPECIFIC OBJECTIVES :
                            <span class="text-red-500">*</span></label
                        >
                        <TinyEditor
                            v-model="localData.specific_objectives"
                            :submission-id="submissionId"
                            required
                        />
                    </div>
                    <div>
                      <label class="block font-bold text-left">
                        RATIONALE / SIGNIFICANCE (not to exceed 300 words) :
                        <span class="text-red-500">*</span>
                      </label>
                  
                      <TinyEditor
                        v-model="localData.rationale"
                        :submission-id="submissionId"
                        required
                      />
                  
                      <!-- word counter -->
                      <div class="mt-1 flex justify-end text-xs">
                        <span :class="rationaleWordCount > 300 ? 'text-red-600 font-semibold' : 'text-gray-500'">
                          {{ rationaleWordCount }}/300 words
                        </span>
                      </div>
                  
                      <p v-if="rationaleWordCount > 300" class="text-sm text-red-600">
                        Maximum 300 words only.
                      </p>
                    </div>
                </div>
            </div>

            <div v-if="checkIsTechnicomProject(proposalType)">
                <div>
                    <label class="block font-bold text-left"
                        >RESULTS OF PREVIOUSR&D CONDUCTED:
                        <span class="text-red-500">*</span></label
                    >
                    <TinyEditor
                        v-model="localData.results_rd_conducted"
                        :submission-id="submissionId"
                        required
                    />
                </div>
            </div>

            <!-- REVIEW OF LITERATURE -->
            <div
                v-if=" checkIsRDProject(proposalType) ||checkIsStartupProject(proposalType) ||  checkIsTechnicomProject(proposalType)"
            >
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        REVIEW OF RELATED LITERATURE <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.literature"
                            :showImage="true"
                            :submission-id="submissionId"
                            required
                        />
                    </div>
                </div>
            </div>

            <!-- METHODOLOGY -->
            <div class="border rounded shadow-lg bg-white">
                <div
                    class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                >
                    METHODOLOGY <span class="text-red-500">*</span>
                </div>
                <div class="p-6">
                    <TinyEditor
                        v-model="localData.methodology"
                        :showImage="true"
                        :submission-id="submissionId"
                        required
                    />
                </div>
            </div>

            <!-- (11) POTENTIAL OUTCOMES & IMPACTS -->
            <div v-if="checkIsRDProject(proposalType) || checkIsNonRDProject(proposalType) || checkIsStartupProject(proposalType) ||  checkIsTechnicomProject(proposalType)">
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
                            <TinyEditor
                                v-model="localData.expected_outcome"
                                :submission-id="submissionId"
                                required
                            />
                        </div>
                        <div>
                            <label class="block font-bold text-left">
                                SOCIAL IMPACT :
                                <span class="text-red-500">*</span></label
                            >
                            <TinyEditor
                                v-model="localData.social_impact"
                                :submission-id="submissionId"
                                required
                            />
                        </div>
                        <div>
                            <label class="block font-bold text-left">
                                ECONOMIC IMPACT :
                                <span class="text-red-500">*</span></label
                            >
                            <TinyEditor
                                v-model="localData.economic_impact"
                                :submission-id="submissionId"
                                required
                            />
                        </div>
                    </div>
                </div>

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
                                        >Number of ISI- and/or SCOPUS- indexed
                                        publications</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pub_isoscopus"
                                    :disabled="
                                        !localData.six_ps.pub_isoscopus_enabled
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
                                    v-model="localData.six_ps.pub_highimpact"
                                    :disabled="
                                        !localData.six_ps.pub_highimpact_enabled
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
                                        >Industry Article Citation Impact (i.e.,
                                        the influence and impact)</span
                                    >
                                </div>
                                <textarea
                                    v-model="localData.six_ps.pub_industry"
                                    :disabled="
                                        !localData.six_ps.pub_industry_enabled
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
                                            localData.six_ps.pat_volume_enabled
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
                                        >Total Patent Volume (registered under
                                        WIPO/ IPOPHL)</span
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
                                        !localData.six_ps.pat_volume_enabled &&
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
                                            localData.six_ps.pat_success_enabled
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
                                        Total Patent Success (i.e., the ratio of
                                        patent application to grants over the
                                        assessed timeframe)</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pat_success"
                                    :disabled="
                                        !localData.six_ps.pat_success_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.pat_success_enabled &&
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
                                        Number of Global Patents (…US, European
                                        and Japanese patent offices)</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pat_globalPat"
                                    :disabled="
                                        !localData.six_ps.pat_globalPat_enabled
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
                                    :disabled="!localData.six_ps.pat_um_enabled"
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
                                        >Patent Citations (i.e., total number of
                                        times a patent has been cited by other
                                        patents)</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pat_citations"
                                    :disabled="
                                        !localData.six_ps.pat_citations_enabled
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
                                        other patents one or more times)</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pat_percentCited"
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
                                            localData.six_ps.pat_umFiled_enabled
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
                                        !localData.six_ps.pat_umFiled_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.pat_umFiled_enabled &&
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
                                        >Number of Utility Models granted</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pat_umGranted"
                                    :disabled="
                                        !localData.six_ps.pat_umGranted_enabled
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
                                            localData.six_ps.pat_ipFiled_enabled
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
                                        !localData.six_ps.pat_ipFiled_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.pat_ipFiled_enabled &&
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
                                            localData.six_ps.pat_granted_enabled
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
                                        !localData.six_ps.pat_granted_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.pat_granted_enabled &&
                                        'bg-gray-100 opacity-60 cursor-not-allowed'
                                    "
                                    min="0"
                                />
                            </div>
                        </div>

                        <!-- Products/Processes -->
                        <div class="border rounded p-4">
                            <div class="font-bold mb-2">Products/Processes</div>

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
                                    v-model="localData.six_ps.prod_rdIdeation"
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
                                <div class="mb-2 font-medium text-black-700">
                                    Technology Readiness (select the category
                                    that best fits the proposed R&D)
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
                                                    >— {{ trlLabels[n] }}</span
                                                >
                                            </label>
                                        </div>

                                        <!-- Textarea for the selected TRL only -->
                                        <textarea
                                            :id="'prod_trl' + n"
                                            v-model="
                                                localData.six_ps[`prod_trl${n}`]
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
                                    v-model="localData.six_ps.prod_investment"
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
                                    v-model="localData.six_ps.prod_rdExtension"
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
                                        customer/user, trade, system requirement
                                        info in the R&D</span
                                    >
                                </div>
                                <textarea
                                    v-model="localData.six_ps.prod_integrated"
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
                                    v-model="localData.six_ps.prod_canvasDev"
                                    :disabled="
                                        !localData.six_ps.prod_canvasDev_enabled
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
                                        localData.six_ps.prod_rdCommercialized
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
                            <div class="font-bold mb-2">People Services</div>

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
                                        Number of faculty provided support for
                                        graduate studies (MS/PhD)</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.ppl_gradStudies"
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
                                            localData.six_ps.ppl_profDev_enabled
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
                                        !localData.six_ps.ppl_profDev_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.ppl_profDev_enabled &&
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
                                        legislative bills developed, filed, and
                                        passed</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.ppl_policies"
                                    :disabled="
                                        !localData.six_ps.ppl_policies_enabled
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
                                            localData.six_ps.ppl_stMsmes_enabled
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
                                        !localData.six_ps.ppl_stMsmes_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.ppl_stMsmes_enabled &&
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
                                            localData.six_ps.ppl_stiJobs_enabled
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
                                        !localData.six_ps.ppl_stiJobs_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.ppl_stiJobs_enabled &&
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
                                        Number of S&T startups or enterprises
                                        created</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.ppl_stStartups"
                                    :disabled="
                                        !localData.six_ps.ppl_stStartups_enabled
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
                                        !localData.six_ps.ppl_extension_enabled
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
                                            localData.six_ps.pp_projects_enabled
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
                                        !localData.six_ps.pp_projects_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.pp_projects_enabled &&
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
                                        !localData.six_ps.pp_incubatees_enabled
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
                                        Total investments or grants received by
                                        the startups under the Technology
                                        Business incubators</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pp_investment"
                                    :disabled="
                                        !localData.six_ps.pp_investment_enabled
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
                                        Total Peso Value of industry-sponsored
                                        research expenditures</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pp_pesoValue"
                                    :disabled="
                                        !localData.six_ps.pp_pesoValue_enabled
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
                                            localData.six_ps.pp_privateS_enabled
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
                                        !localData.six_ps.pp_privateS_enabled
                                    "
                                    class="col-span-12 md:col-span-4 block rounded border p-2"
                                    :class="
                                        !localData.six_ps.pp_privateS_enabled &&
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
                                        Number of industry collaborators</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pp_industryCollab"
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
                                        !localData.six_ps.pp_commCollab_enabled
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
                                            localData.six_ps.pp_grants_enabled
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
                                        !localData.six_ps.pp_grants_enabled &&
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
                                        commercialized/adopted by communities,
                                        LGUs, independent enterprises</span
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
                                        legislative bills developed, filed, and
                                        passed</span
                                    >
                                </div>
                                <input
                                    type="number"
                                    v-model="localData.six_ps.pol_policies"
                                    :disabled="
                                        !localData.six_ps.pol_policies_enabled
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

                <!-- (13) TARGET BENEFICIARIES -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        TARGET BENEFICIARIES <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.beneficiaries"
                            :submission-id="submissionId"
                        />
                    </div>
                </div>

                <!-- (14) SUSTAINABILITY PLAN -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        SUSTAINABILITY PLAN <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.sustainability"
                            :submission-id="submissionId"
                        />
                    </div>
                </div>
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
            </div>


            <div v-if=" checkIsNonRDProject(proposalType)">
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                       PROJECT MANAGEMENT (not to exceed one page)
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.project_management"
                            :submission-id="submissionId"
                        />
                    </div>
                </div>

            </div>

            <div v-if=" checkIsRDProject(proposalType) || checkIsStartupProject(proposalType) ||  checkIsTechnicomProject(proposalType)"
            >
                <!-- (16) LIMITATIONS OF THE PROJECT -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        LIMITATIONS OF THE PROJECT
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.limitations"
                            :submission-id="submissionId"
                        />
                    </div>
                </div>

                <!-- (17) LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        LIST OF RISKS AND ASSUMPTIONS RISK MANAGEMENT PLAN
                        <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.risks_assumptions"
                            :submission-id="submissionId"
                        />
                    </div>
                </div>
            </div>

            <div v-if=" checkIsRDProject(proposalType)|| checkIsStartupProject(proposalType) ||  checkIsTechnicomProject(proposalType) || checkIsNonRDProject(proposalType)">
                <!-- (18) LITERATURE CITED -->
                <div class="border rounded shadow-lg bg-white">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200"
                    >
                        LITERATURE CITED <span class="text-red-500">*</span>
                    </div>
                    <div class="p-6">
                        <TinyEditor
                            v-model="localData.literature_cited"
                            :submission-id="submissionId"
                        />
                    </div>
                </div>
            </div>

            <!-- (19) MARKETING -->
            <div v-if="checkIsStartupProject(proposalType) ||  checkIsTechnicomProject(proposalType)">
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
                            :submission-id="submissionId"
                        />
                    </div>
                </div>
            </div>

            <!-- DISCUSSION  -->
            <div v-if="checkIsProgram(proposalType) || checkIsNonRDProject(proposalType)">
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
                            v-model="localData.discussion"
                            :submission-id="submissionId"
                        />
                    </div>
                </div>
            </div>
             <div v-if="checkIsProgram(proposalType) ">
                <!-- SUMMARY OF EQUIPMENT -->
                <div class="border rounded shadow-lg bg-white mt-6">
                    <div
                        class="w-full px-6 py-3 bg-blue-200 font-semibold text-black-900 border-b border-blue-200 flex items-center justify-between"
                    >
                        <span>
                            SUMMARY OF EQUIPMENT RELEVANT TO THE PROGRAM
                            <span class="text-red-500">*</span>
                        </span>
                        <AddnewButton @click="showEquipmentModal = true">
                            New</AddnewButton
                        >
                    </div>

                    <div class="p-6">
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm table-auto border">
                                <thead
                                    class="bg-gray-100 text-gray-800 font-semibold"
                                >
                                    <tr>
                                        <th
                                            class="border px-4 py-2 text-center"
                                        >
                                            Name
                                        </th>
                                        <th
                                            class="border px-4 py-2 text-center"
                                        >
                                            Existing (Agency)
                                        </th>
                                        <th
                                            class="border px-4 py-2 text-center"
                                        >
                                            Existing (Collaborators)
                                        </th>
                                        <th
                                            class="border px-4 py-2 text-center"
                                        >
                                            To Be Purchased
                                        </th>
                                        <th class="border px-4 py-2">
                                            Justification
                                        </th>
                                        <th
                                            class="border px-4 py-2 text-center"
                                        >
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(
                                            item, index
                                        ) in localData.program_equipments"
                                        :key="index"
                                    >
                                        <td class="border px-4 py-2">
                                            {{ item.equipment_name }}
                                        </td>
                                        <td
                                            class="border px-4 py-2 text-center"
                                        >
                                            {{ item.num_existing_equipment }}
                                        </td>
                                        <td
                                            class="border px-4 py-2 text-center"
                                        >
                                            {{
                                                item.num_existing_equipment_collaborating
                                            }}
                                        </td>
                                        <td
                                            class="border px-4 py-2 text-center"
                                        >
                                            {{ item.num_to_purchased }}
                                        </td>
                                        <td class="border px-4 py-2">
                                            {{ item.justification }}
                                        </td>
                                        <td class="border px-4 py-2 text-center">
                                            <button
                                                type="button"
                                                class="text-red-600 hover:text-red-800"
                                                @click="removeEquipment(index)"
                                            >
                                                <font-awesome-icon icon="fa-solid fa-trash" />
                                            </button>
                                        </td>
                                    </tr>
                                    <tr
                                        v-if="
                                            !localData.program_equipments.length
                                        "
                                    >
                                        <td
                                            colspan="6"
                                            class="text-center py-3 text-gray-400 italic"
                                        >
                                            No equipment added yet.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Equipment Modal -->
            <div
                v-if="showEquipmentModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50"
            >
                <div class="bg-white w-full max-w-lg rounded-lg shadow-lg">
                    <!-- Header -->
                    <div
                        class="px-6 py-4 border-b border-gray-200 flex justify-between items-center"
                    >
                        <h2 class="text-lg font-semibold text-gray-800">
                            Add Equipment
                        </h2>
                        <button
                            @click="showEquipmentModal = false"
                            class="text-gray-500 hover:text-gray-700 text-2xl leading-none"
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Form -->
                    <div class="p-6 space-y-4">
                        <input
                            v-model="equipmentForm.equipment_name"
                            type="text"
                            placeholder="Name of Equipment *"
                            class="w-full border rounded px-4 py-2"
                        />
                        <input
                            v-model="equipmentForm.num_existing_equipment"
                            type="number"
                            placeholder="Existing Equipment in the Agency (number) *"
                            class="w-full border rounded px-4 py-2"
                        />
                        <input
                            v-model="
                                equipmentForm.num_existing_equipment_collaborating
                            "
                            type="number"
                            placeholder="Existing Equipment from Other Collaborating Agency/ies (Local and Abroad) (number) *"
                            class="w-full border rounded px-4 py-2"
                        />
                        <input
                            v-model="equipmentForm.num_to_purchased"
                            type="number"
                            placeholder="To Be Purchased (number) *"
                            class="w-full border rounded px-4 py-2"
                        />
                        <textarea
                            v-model="equipmentForm.justification"
                            rows="3"
                            placeholder="Justification for the Purchase *"
                            class="w-full border rounded px-4 py-2"
                        ></textarea>
                    </div>

                    <!-- Footer Buttons -->
                    <div
                        class="px-6 py-4 border-t border-gray-200 flex justify-end space-x-2"
                    >
                        <button
                            @click="showEquipmentModal = false"
                            class="bg-gray-300 text-gray-800 px-4 py-2 rounded hover:bg-gray-400"
                        >
                            Cancel
                        </button>
                        <button
                            @click="addEquipment"
                            class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
                        >
                            Add
                        </button>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-between pt-2">
                <button v-if="!isRevisionMode"
                    @click="handlePrev"
                    type="button"
                    class="px-4 py-2 rounded bg-red-600 text-white hover:bg-red-700"
                >
                    ← Back
                </button>
                <button
                    v-if="isRevisionMode"
                    @click="DoneRevision"
                    class="px-4 py-2 rounded bg-red-600 text-white hover:bg-red-700"
                >
                    Close Revision
                </button>
                <a
                    href="/dashboard"
                    class="px-4 py-2 border rounded bg-white hover:bg-gray-50"
                    >Cancel</a
                >
                <button
                    v-if="!isRevisionMode"  
                    type="submit"
                    class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700"
                >
                    Next →
                </button>

                <button
                    v-if="isRevisionMode"
                    @click="updateRevision"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded"
                >
                    Update Revision
                </button>


            </div>
        </form>
    </div>
</template>
