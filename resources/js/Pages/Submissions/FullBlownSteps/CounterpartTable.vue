<script setup>
import { ref, computed, watch } from "vue";
import { useProposalFormStore } from "@/stores/proposalFormStore";
import { storeToRefs } from "pinia";
import Multiselect from "vue-multiselect";
import "vue-multiselect/dist/vue-multiselect.css";
import axios from "axios";
import Swal from "sweetalert2";
import AddnewButton from "@/Components/AddnewButton.vue";

// ---------- store / libs ----------
const proposalFormStore = useProposalFormStore();
const { libraries } = storeToRefs(proposalFormStore);

// ---------- ID → Title indexes ----------
const psIndex = computed(() => {
  const list = libraries.value.psPositions || [];
  const map = {};
  list.forEach(p => { map[+p.ps_item_id] = p; });
  return map;
});

const mooeIndexes = computed(() => {
  const mooe = libraries.value.mooe || [];
  const subs = libraries.value.mooeSubcategories || [];
  const items = libraries.value.mooeItems || [];
  const m = {}, s = {}, i = {};
  mooe.forEach(x => { m[+x.mooe_id] = x; });
  subs.forEach(x => { s[+x.mooe_subcat_id] = x; });
  items.forEach(x => { i[+x.mooe_item_id] = x; });
  return { m, s, i };
});

function decorateRows(rows) {
  const list = Array.isArray(rows) ? rows : Object.values(rows || {});
  return list.map(row => {
    const items = (row.items || []).map(li => {
      const out = { ...li };
      const cat = Number(out.item);
     if (cat === 1) {
        const psId = +out.ps_item_id;
        const ps = psIndex.value[psId];

        if (!ps && psId) {
            console.warn(`🟡 Missing PS Match for ps_item_id=${psId}`, psIndex.value);
        }

        if (ps) {
            out.ps_item = ps;
            if (!out.ps_item.personal_service) {
            out.ps_item.personal_service = {
                title:
                ps.personal_service?.title ||
                ps.service_title ||
                ps.title ||
                ""
            };
            }
        }
        } else if (cat === 2) {
        // MOOE
        out.mooe        = mooeIndexes.value.m[+out.mooe_id]        || null;
        out.mooe_subcat = mooeIndexes.value.s[+out.mooe_subcat_id] || null;
        out.mooe_item   = mooeIndexes.value.i[+out.mooe_item_id]   || null;
      }
      return out;
    });
    return { ...row, items };
  });
}


const props = defineProps({
    submissionId: {
        type: Number,
        default: null,
    },
    revisionId: [Number, String],
    isRevisionMode: Boolean,
    isLoadingLib: { type: Boolean, default: false },
});


const effectiveSubmissionId = computed(
    () =>
        props.submissionId ||
        proposalFormStore.componentSubmissionId ||
        proposalFormStore.formData.component?.submission_id ||
        proposalFormStore.submissionId
);

const agencies = computed(() => libraries.value.agencies || []);
const items = computed({
  // Always return enriched rows for display
  get: () => decorateRows(proposalFormStore.formData.step3),
  // Store raw rows back to the store
  set: (val) => proposalFormStore.updateStep("step3", val),
});
const implementingAgencies = proposalFormStore.implementingAgencies;
const urlParams = new URLSearchParams(window.location.search);
const isRevisionMode = window.location.pathname.includes("/submissions/revise");
const revisionId = urlParams.get("revision_id");


// ---------- table state ----------
const openDropdowns = ref(new Set());
const isOpen = (id) => openDropdowns.value.has(id);
const toggleDropdown = (id) => {
    isOpen(id) ? openDropdowns.value.delete(id) : openDropdowns.value.add(id);
};


// constants: 1=PS, 2=MOOE, 3=CO
const CAT_META = {
    1: { name: "ps", label: "Personnel Services" },
    2: { name: "mooe", label: "Maintenance and Other Operating Expenses" },
    3: { name: "co", label: "Capital Outlay" },
};

function groupedLibItemsByCost(libItems = []) {
    const byCat = [1, 2, 3].map((code) => {
        const items = libItems.filter((i) => Number(i.item) === code);

        const direct = items.filter((i) => Number(i.cost_type) === 0);
        const indirect = items.filter((i) => Number(i.cost_type) === 1);

        // For PS, split Salary/Honoraria inside each cost section
        const splitPS = (arr) => [
            {
                key: "salary",
                label: "Salary",
                items: arr.filter((i) => Number(i.ps_type) === 0),
            },
            {
                key: "honoraria",
                label: "Honoraria",
                items: arr.filter((i) => Number(i.ps_type) === 1),
            },
        ];

        const sections =
            code === 1
                ? [
                      {
                          key: "direct",
                          label: "Direct Cost",
                          sub: splitPS(direct),
                      },
                      {
                          key: "indirect",
                          label: "Indirect Cost",
                          sub: splitPS(indirect),
                      },
                  ]
                : [
                      { key: "direct", label: "Direct Cost", items: direct },
                      {
                          key: "indirect",
                          label: "Indirect Cost",
                          items: indirect,
                      },
                  ];

        return { code, ...CAT_META[code], sections };
    });

    return byCat;
}

const hasPSSubs = (sec, group) => group.code === 1 && Array.isArray(sec.sub);

const sectionColspan = (item) =>
    (item.counter_part_funds?.length || 1) +
    (proposalFormStore.implementingAgencies?.length || 0) +
    2;

const sumAmount = (rows, pred = () => true) =>
    rows.filter(pred).reduce((s, l) => {
        const isCounterpart = l.counterpart_agency_id > 0;
        const amt = isCounterpart
            ? parseFloat(l.counterpart_amount ?? l.amount ?? 0) //  manual input wins
            : parseFloat(l.amount ?? 0); //  DOST stays automatic
        return s + amt;
    }, 0);

// Use this to get the rows for a section
function getSectionItems(sec, group) {
    if (!sec) return [];
    // PS (code=1) has sub-sections (salary/honoraria)
    if (group.code === 1 && Array.isArray(sec.sub)) {
        const a = sec.sub[0]?.items ?? [];
        const b = sec.sub[1]?.items ?? [];
        return [...a, ...b];
    }
    // MOOE/CO
    return sec.items ?? [];
}

// Pick the right text for the first column
// Pick the right text for the first column
function formatItemText(lib, code) {
    const isIndirect = Number(lib.cost_type) === 1;
    const agencyId = lib.agency_id;
    const agencyLabel = (() => {
        if (!isIndirect) return "";

        // special case for Monitoring Agency
        if (agencyId === 0) {
            return `<br><span class='text-blue-700 italic'>Monitoring Agency</span>`;
        }

        // otherwise resolve normal agency name
        const found = proposalFormStore.implementingAgencies?.find(
            (a) => a.agency_id === agencyId
        );
        return found
            ? `<br><span class='text-blue-700 italic'>${found.title}${found.code ? ` (${found.code})` : ""}</span>`
            : `<br><span class='text-blue-700 italic'>Agency ID ${agencyId}</span>`;
    })();

    if (code === 1) {
        // 👷 Personnel Services
        const title =
            lib.ps_item?.personal_service?.title || "[Unknown Position]";
        const quantity = lib.ps_quantity
            ? `<strong>(${lib.ps_quantity}) - </strong>`
            : "";
        const responsibilities = lib.responsibilities || "-";

        return `${quantity} ${title}<br><span class="text-gray-600">– ${responsibilities}</span>${agencyLabel}`;
    }

    if (code === 2) {
        // MOOE
        const mooe = lib.mooe?.title || "";
        const subcat = lib.mooe_subcat?.title || "";
        const item = lib.mooe_item?.title || "";
        const spec = lib.mooe_specification || "";
        return `${mooe} → ${subcat} → ${item}<br>(${spec})${agencyLabel}`;
    }

    if (code === 3) {
        // CO
        const desc = lib.co_description || "";
        return `${desc}${agencyLabel}`;
    }

    return "[Unknown Item]";
}

// ---------- counterpart modal (unchanged) ----------
const showCounterpartModal = ref(false);
const cpModalForm = ref({
    submission_id: effectiveSubmissionId.value,
    lib_id: 0,
    agency_id: 0,
    counterpart_fund_id: 0,
    agency: {},
});
const openCpModal = (libId, counterpartFundId = 0) => {
    const list = Object.values(items.value || {});
    const libItem = list.find((item) => item.lib_id === libId);
    const counterpart = libItem?.counter_part_funds.find(
        (cp) => cp.counterpart_fund_id === counterpartFundId
    );
    cpModalForm.value.lib_id = libId;
    cpModalForm.value.counterpart_fund_id =
        counterpart?.counterpart_fund_id || 0;
    cpModalForm.value.agency = counterpart?.agency || null;
    showCounterpartModal.value = true;
};
const closeCpModal = () => {
    cpModalForm.value = {
        submission_id: effectiveSubmissionId.value,
        lib_id: 0,
        agency_id: 0,
        counterpart_fund_id: 0,
        agency: null,
    };
    showCounterpartModal.value = false;
};
async function submitCpModal() {
    if (!cpModalForm.value.agency || !cpModalForm.value.agency.agency_id) {
        alert("Please select a funding agency.");
        return;
    }

    try {
        cpModalForm.value.agency_id = cpModalForm.value.agency?.agency_id;

        Swal.fire({
            title: "Saving...",
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
        });

        let res;
        if (isRevisionMode) {
            // ✅ Save counterpart change into audit trail revision
            res = await axios.post(`/api/submissions/revise/lib/update`, {
                submission_id: effectiveSubmissionId.value,
                revision_id: revisionId,
                lib: proposalFormStore.formData.step3,
            });
        } else {
            if (cpModalForm.value.counterpart_fund_id) {
                res = await axios.put(
                    `/lib/${cpModalForm.value.lib_id}/counterpartAgency/${cpModalForm.value.counterpart_fund_id}`,
                    cpModalForm.value
                );
            } else {
                res = await axios.post(
                    `/lib/${cpModalForm.value.lib_id}/counterpartAgency`,
                    cpModalForm.value
                );
            }
        }

        const updatedLibs = proposalFormStore.normalizeLibRows(
            res.data.lib || proposalFormStore.formData.step3
        );
        proposalFormStore.updateStep("step3", updatedLibs);

        Swal.fire({
            icon: "success",
            title: "Counterpart saved successfully!",
            confirmButtonColor: "#3085d6",
        }).then(() => closeCpModal());
    } catch (err) {
        console.error("Error creating submission", err.response?.data || err.message);
        Swal.fire("Error", "Something went wrong while saving.", "error");
        throw err;
    }
}

const deleteCounterpartAgency = async (libRow, counterpart) => {
    const counterpartFundId = counterpart?.counterpart_fund_id;
    const counterpartAgencyId = counterpart?.agency?.agency_id;

    if (!libRow?.lib_id || !counterpartFundId) {
        Swal.fire("Error", "Invalid counterpart agency record.", "error");
        return;
    }

    const confirm = await Swal.fire({
        title: "Are you sure?",
        text: "This will permanently delete the counterpart agency.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, delete it!",
        cancelButtonText: "Cancel",
        confirmButtonColor: "#d33",
    });

    if (!confirm.isConfirmed) return;

    try {
        Swal.fire({
            title: "Deleting...",
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        if (isRevisionMode) {
            // ✅ Revision mode: remove only from local store, then save audit trail copy
            const libRows = Array.isArray(proposalFormStore.formData.step3)
                ? [...proposalFormStore.formData.step3]
                : Object.values(proposalFormStore.formData.step3 || {});

            const updatedLibRows = libRows.map((row) => {
                if (Number(row.lib_id) !== Number(libRow.lib_id)) return row;

                return {
                    ...row,
                    counter_part_funds: (row.counter_part_funds || []).filter(
                        (cp) =>
                            Number(cp.counterpart_fund_id) !== Number(counterpartFundId)
                    ),
                };
            });

            proposalFormStore.updateStep("step3", updatedLibRows);

            await axios.post('/api/submissions/revise/lib/update', {
                submission_id: effectiveSubmissionId.value,
                revision_id: revisionId,
                lib: updatedLibRows,
            });
        } else {
            const { data } = await axios.delete(
                `/lib/${libRow.lib_id}/counterpartAgency/${counterpartFundId}`
            );

            const updatedLibs = proposalFormStore.normalizeLibRows(
                data.lib || proposalFormStore.formData.step3
            );

            proposalFormStore.updateStep("step3", updatedLibs);
        }

        Swal.fire({
            icon: "success",
            title: "Deleted!",
            text: "Counterpart agency has been removed successfully.",
            confirmButtonColor: "#3085d6",
        });
    } catch (err) {
        console.error(
            "Failed to delete counterpart agency:",
            err.response?.data || err.message
        );

        Swal.fire({
            icon: "error",
            title: "Error",
            text:
                err.response?.data?.message ||
                "Failed to delete counterpart agency.",
        });
    }
};

// ---------- sums / util ----------
const counterpartAndDostTotals = computed(() => {
    const list = Object.values(items.value || {});
    let counterpartTotal = 0;
    let dostTotal = 0;
    list.forEach((item) => {
        const libItems = Array.isArray(item.items) ? item.items : [];
        libItems.forEach((libItem) => {
            const amount = parseFloat(libItem.amount || 0);
            if (libItem.counterpart_agency_id > 0) counterpartTotal += amount;
            else dostTotal += amount;
        });
    });
    return {
        counterpart: counterpartTotal,
        dost: dostTotal,
        total: counterpartTotal + dostTotal,
    };
});

const isBelowRequiredCounterpart = computed(() => {
    const { counterpart, dost } = counterpartAndDostTotals.value;
    if (dost === 0) return false; // don’t block if no DOST fund yet
    return counterpart < 0.15 * dost;
});

const formatMoney = (value) => {
    const number = parseFloat(value || 0);
    return number.toLocaleString("en-PH", {
        style: "currency",
        currency: "PHP",
    });
};

const yearTotal = (row) => {
  const arr = Array.isArray(row?.items) ? row.items : [];
  const total = arr.reduce((s, i) => {
    const isCp = Number(i.counterpart_agency_id) > 0;
    const amt = isCp
      ? parseFloat(i.counterpart_amount ?? i.amount ?? 0)
      : parseFloat(i.amount ?? 0);
    return s + (isNaN(amt) ? 0 : amt);
  }, 0);

  // avoid float noise
  return Math.abs(total) < 0.000001 ? 0 : total;
};

const getYearLabel = (row) => {
  if (row?.projectYear != null) {
    return `Year ${row.projectYear}`;
  }

  if (typeof row?.cyear === "number") {
    const firstYear = Math.min(...items.value.map(r => r.cyear).filter(n => typeof n === "number"));
    return `Year ${row.cyear - firstYear + 1}`;
  }

  return row?.cyear || `LIB #${row.lib_id}`;
};
const missingYears = computed(() => {
  const list = Array.isArray(items.value) ? items.value : Object.values(items.value || {});
  return list
    .filter((row) => yearTotal(row) === 0)
    .map((row) => getYearLabel(row));
});

const hasZeroYearTotal = computed(() => missingYears.value.length > 0);
const emit = defineEmits([
  "edit",
  "delete",
  "update:isBelowThreshold",
  "update:hasZeroYearTotal",
  "update:missingYears",
]);
// emit to parent (so parent can disable Next)
watch(
  hasZeroYearTotal,
  (val) => emit("update:hasZeroYearTotal", val),
  { immediate: true }
);

watch(
  missingYears,
  (yrs) => emit("update:missingYears", yrs),
  { immediate: true }
);


// ---------- NEW: tri-modal state ----------
const COST_TYPES = [
    { id: 0, label: "Direct" },
    { id: 1, label: "Indirect" },
];
const PS_TYPES = [
    { id: 0, label: "Salary" },
    { id: 1, label: "Honoraria" },
];

const modalCategory = ref(""); // 'ps' | 'mooe' | 'co'
const modalLibId = ref(null);
const modalLibRow = ref(null);
const showModal = ref(false);

const dostImplementingAgencies = computed(
    () => proposalFormStore.implementingAgencies || []
);
const counterpartAgencies = computed(
    () => modalLibRow.value?.counter_part_funds || []
);

// PS libraries (ensure you pass these into libraries in your parent)
const psPositions = computed(() => libraries.value.psPositions || []);

// filter by selected ps_type (0 salary / 1 honoraria)
const filteredPositions = computed(() => {
  const t = psForm.value.ps_type;

  // 1️⃣ Filter by selected PS type (Salary/Honoraria)
  let list = t === "" || t === null
    ? psPositions.value
    : psPositions.value.filter((p) => Number(p.ps_type) === Number(t));

  // 2️⃣ Sort by salary_grade ascending (SG 1 → SG 30)
  return [...list].sort((a, b) => {
    const sgA = Number(a.salary_grade) || 0;
    const sgB = Number(b.salary_grade) || 0;
    return sgA - sgB;
  });
});


// forms for each category
const psForm = ref({
    cost_type: 0,
    agency_id: 0,
    ps_type: 0,
    ps_item_id: 0,
    ps_quantity: 1,
    ps_num_duration: 1,
    counterpart_agency_id: 0,
    amount: 0,
    counterpart_dost: 0,
    percent_devoted: 0,
    responsibilities: "",
});

const mooeForm = ref({
    cost_type: 0,
    agency_id: 0,
    mooe_id: 0,
    mooe_subcat_id: 0,
    mooe_item_id: 0,
    mooe_specification: "",
    amount: 0,
    counterpart_agency_id: 0,
    counterpart_dost: 0,
});
const coForm = ref({
    cost_type: 0,
    agency_id: 0,
    co_quantity: 1,
    co_description: "",
    co_amount: 0,
    counterpart_agency_id: 0,
    counterpart_dost: 0,
});

// open modal (accept row or id)
const openModal = (category, libRowOrId) => {
    editingItemId.value = null;
    modalCategory.value = category;

    let row = libRowOrId;
    if (!row || typeof row !== "object") {
        const id = Number(libRowOrId);
        row = (items.value || []).find((r) => Number(r.lib_id) === id);
    }
    if (!row) {
        console.error("openModal: LIB row not found for", libRowOrId);
        return;
    }

    modalLibRow.value = row;
    modalLibId.value = row.lib_id;

    const defaultDost = dostImplementingAgencies.value[0]?.agency_id ?? 0;
    const defaultCp = counterpartAgencies.value[0]?.agency?.agency_id ?? 0;

    Object.assign(psForm.value, {
        cost_type: 0,
        agency_id: defaultDost,
        ps_type: 0,
        ps_item_id: psPositions.value[0]?.ps_item_id ?? 0,
        ps_quantity: 1,
        ps_num_duration: 1,
        counterpart_agency_id: defaultCp,
        amount: 0,
        counterpart_dost: defaultDost,
        percent_devoted: 0,
        responsibilities: "",
    });
    Object.assign(mooeForm.value, {
        cost_type: 0,
        agency_id: defaultDost,
        mooe_id: 0,
        mooe_subcat_id: 0,
        mooe_item_id: 0,
        mooe_specification: "",
        amount: 0,
        counterpart_agency_id: defaultCp,
        counterpart_dost: defaultDost,
    });
    Object.assign(coForm.value, {
        cost_type: 0,
        agency_id: defaultDost,
        co_quantity: 1,
        co_description: "",
        co_amount: 0,
        counterpart_agency_id: defaultCp,
        counterpart_dost: defaultDost,
    });

    showModal.value = true;
};

function getSelectedRate() {
    const item = psPositions.value.find(
        (p) => +p.ps_item_id === +psForm.value.ps_item_id
    );
    return parseFloat(item?.salary || 0);
}
watch(
    () => [
        psForm.value.ps_item_id,
        psForm.value.ps_quantity,
        psForm.value.ps_num_duration,
    ],
    () => {
        const rate = getSelectedRate();
        const qty = Number(psForm.value.ps_quantity) || 0;
        const months = Number(psForm.value.ps_num_duration) || 0;
        psForm.value.amount = rate * qty * months;
    },
    { immediate: true }
);

const closeModal = () => {
    showModal.value = false;
};

const isSaving = ref(false);
async function submitModal() {
    try {
        isSaving.value = true;
        Swal.fire({
            title: "Saving...",
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        let payload;
        if (modalCategory.value === "ps") {
            payload = {
                lib_id: modalLibId.value,
                category: "ps",
                ...psForm.value,
                amount:
                    psForm.value.counterpart_agency_id === 0
                        ? psForm.value.amount
                        : psForm.value.counterpart_amount ||
                          psForm.value.amount,
            };
        } else if (modalCategory.value === "mooe") {
            payload = {
                lib_id: modalLibId.value,
                category: "mooe",
                ...mooeForm.value,
                amount:
                    mooeForm.value.counterpart_agency_id === 0
                        ? mooeForm.value.amount
                        : mooeForm.value.counterpart_amount ||
                          mooeForm.value.amount,
            };
        } else {
            payload = {
                lib_id: modalLibId.value,
                category: "co",
                ...coForm.value,
                amount:
                    coForm.value.counterpart_agency_id === 0
                        ? coForm.value.co_quantity * coForm.value.co_amount
                        : coForm.value.counterpart_amount ||
                          coForm.value.co_quantity * coForm.value.co_amount,
            };
        }

         let data;
        if (isRevisionMode) {
            // ✅ Save all LIB rows to revision audit trail instead of /lib
            const revisionPayload = {
                submission_id: effectiveSubmissionId.value,
                revision_id: revisionId,
                lib: proposalFormStore.formData.step3,
            };
            ({ data } = await axios.post("/api/submissions/revise/lib/update", revisionPayload));
        } else {
            if (editingItemId.value) {
                ({ data } = await axios.put(`/lib/${modalLibId.value}/updateItem/${editingItemId.value}`, payload));
            } else {
                ({ data } = await axios.post(`/lib/${modalLibId.value}/createItem`, payload));
            }
        }

        if (Array.isArray(data?.lib)) {
            proposalFormStore.updateStep("step3", data.lib);
        }

        Swal.fire({
            icon: "success",
            title: "LIB saved successfully!",
            confirmButtonColor: "#3085d6",
            confirmButtonText: "OK",
        }).then(() => closeModal());
    } catch (e) {
        console.error("Saving LIB item failed:", e?.response?.data ?? e);
        Swal.fire({
            icon: "error",
            title: "Error",
            text: "Saving failed. Please try again.",
        });
    } finally {
        isSaving.value = false;
    }
}

const toArray = (raw) => {
    if (!raw) return [];
    if (Array.isArray(raw)) return raw;
    if (raw.data && Array.isArray(raw.data)) return raw.data;
    return Object.values(raw);
};

const mooeList = computed(() => toArray(libraries.value.mooe));
const mooeSubs = computed(() => toArray(libraries.value.mooeSubcategories));
const mooeItems = computed(() => toArray(libraries.value.mooeItems));

const filteredMooeSubcats = computed(() => {
    const id = mooeForm.value.mooe_id;
    return id ? mooeSubs.value.filter((s) => +s.mooe_id === +id) : [];
});

const filteredMooeItems = computed(() => {
    const mid = mooeForm.value.mooe_id;
    const sc = mooeForm.value.mooe_subcat_id;
    return mooeItems.value.filter(
        (it) =>
            (!mid || +it.mooe_id === +mid) &&
            (!sc || +it.mooe_subcat_id === +sc)
    );
});

// keep child selects in sync
watch(
    () => mooeForm.value.mooe_id,
    () => {
        mooeForm.value.mooe_subcat_id = 0;
        mooeForm.value.mooe_item_id = 0;
    }
);
watch(
    () => mooeForm.value.mooe_subcat_id,
    () => {
        mooeForm.value.mooe_item_id = 0;
    }
);

watch(
    () => [coForm.value.co_quantity, coForm.value.co_amount],
    () => {
        const qty = Number(coForm.value.co_quantity || 0);
        const unit = Number(coForm.value.co_amount || 0);
        coForm.value.amount = qty * unit;
    },
    { immediate: true }
);

const editingItemId = ref(null);

const openEditModal = (lib, group = null) => {
    editingItemId.value = lib.lib_item_id;
    // 1) Find the parent LIB row (needed for counterpart list / default agencies)
    const row = Object.values(items.value || {}).find(
        (r) => +r.lib_id === +lib.lib_id
    );
    if (!row) {
        console.warn("openEditModal: parent LIB row not found for", lib);
        return;
    }

    // 2) Decide category robustly (coerce to number; fall back to group.code or row.item)
    const itemCode = Number(lib.item ?? group?.code ?? row.item);
    modalCategory.value =
        itemCode === 1 ? "ps" : itemCode === 2 ? "mooe" : "co";

    // 3) Set modal context (like openModal would do)
    modalLibRow.value = row;
    modalLibId.value = row.lib_id;
    const defaultDost = dostImplementingAgencies.value[0]?.agency_id ?? 0;
    const defaultCp = row.counter_part_funds?.[0]?.agency?.agency_id ?? 0;

    // 4) Seed defaults per form (so selects have something even if fields are missing)
    Object.assign(psForm.value, {
        cost_type: 0,
        agency_id: defaultDost,
        ps_type: 0,
        ps_item_id: 0,
        ps_quantity: 1,
        ps_num_duration: 1,
        counterpart_agency_id: defaultCp,
        amount: 0,
        counterpart_dost: defaultDost,
        percent_devoted: 0,
        responsibilities: "",
    });
    Object.assign(mooeForm.value, {
        cost_type: 0,
        agency_id: defaultDost,
        mooe_id: 0,
        mooe_subcat_id: 0,
        mooe_item_id: 0,
        mooe_specification: "",
        amount: 0,
        counterpart_agency_id: defaultCp,
        counterpart_dost: defaultDost,
    });
    Object.assign(coForm.value, {
        cost_type: 0,
        agency_id: defaultDost,
        co_quantity: 1,
        co_description: "",
        co_amount: 0,
        counterpart_agency_id: defaultCp,
        counterpart_dost: defaultDost,
    });

    // 5) Patch the form with the EXISTING lib item values
    if (modalCategory.value === "ps") {
        Object.assign(psForm.value, {
            cost_type: lib.cost_type ?? psForm.value.cost_type,
            agency_id: lib.agency_id ?? psForm.value.agency_id,
            ps_type: lib.ps_type ?? psForm.value.ps_type,
            ps_item_id: lib.ps_item_id ?? psForm.value.ps_item_id,
            ps_quantity: lib.ps_quantity ?? psForm.value.ps_quantity,
            ps_num_duration:
                lib.ps_num_duration ?? psForm.value.ps_num_duration,
            counterpart_agency_id:
                lib.counterpart_agency_id ?? psForm.value.counterpart_agency_id,
            amount: lib.amount ?? psForm.value.amount,
            counterpart_dost:
                lib.counterpart_dost ?? psForm.value.counterpart_dost,
            percent_devoted:
                lib.percent_devoted ?? psForm.value.percent_devoted,
            responsibilities:
                lib.responsibilities ?? psForm.value.responsibilities,
        });
    } else if (modalCategory.value === "mooe") {
        Object.assign(mooeForm.value, {
            cost_type: lib.cost_type ?? mooeForm.value.cost_type,
            agency_id: lib.agency_id ?? mooeForm.value.agency_id,
            mooe_id: lib.mooe_id ?? mooeForm.value.mooe_id,
            mooe_subcat_id: lib.mooe_subcat_id ?? mooeForm.value.mooe_subcat_id,
            mooe_item_id: lib.mooe_item_id ?? mooeForm.value.mooe_item_id,
            mooe_specification:
                lib.mooe_specification ?? mooeForm.value.mooe_specification,
            amount: lib.amount ?? mooeForm.value.amount,
            counterpart_agency_id:
                lib.counterpart_agency_id ??
                mooeForm.value.counterpart_agency_id,
            counterpart_dost:
                lib.counterpart_dost ?? mooeForm.value.counterpart_dost,
        });
    } else {
        Object.assign(coForm.value, {
            cost_type: lib.cost_type ?? coForm.value.cost_type,
            agency_id: lib.agency_id ?? coForm.value.agency_id,
            co_quantity: lib.co_quantity ?? coForm.value.co_quantity,
            co_description: lib.co_description ?? coForm.value.co_description,
            co_amount: lib.co_amount ?? coForm.value.co_amount,
            amount:
                (lib.co_quantity ?? coForm.value.co_quantity) *
                (lib.co_amount ?? coForm.value.co_amount),
            counterpart_agency_id:
                lib.counterpart_agency_id ?? coForm.value.counterpart_agency_id,
            counterpart_dost:
                lib.counterpart_dost ?? coForm.value.counterpart_dost,
        });
    }

    showModal.value = true;
};

const deleteLibItem = async (lib) => {
    const confirm = await Swal.fire({
        title: "Are you sure?",
        text: "This will permanently delete the item.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, delete it!",
        cancelButtonText: "Cancel",
    });

    if (!confirm.isConfirmed) return;

    try {
        await axios.delete(`/lib-items/${lib.lib_item_id}`);

        const itemArray = Object.values(items.value);
        const updatedItems = itemArray
            .map((row) => {
                if (!Array.isArray(row.items)) return row;
                return {
                    ...row,
                    items: row.items.filter(
                        (i) => i.lib_item_id !== lib.lib_item_id
                    ),
                };
            })
            .filter((row) => row.items && row.items.length > 0);
        items.value = Object.assign({}, updatedItems);

        console.log("Updated items after delete:", items.value);

        await Swal.fire({
            icon: "success",
            title: "Deleted!",
            text: "The item has been successfully removed.",
            timer: 1500,
            showConfirmButton: false,
        });
    } catch (err) {
        console.error(err);
        Swal.fire("Error", "Failed to delete item.", "error");
    }
};



watch(
    isBelowRequiredCounterpart,
    (val) => {
        emit("update:isBelowThreshold", val);
    },
    { immediate: true }
);

const updateLoading = ref(false);

const updateRevisionLib = async () => {
  if (updateLoading.value) return;
  updateLoading.value = true;

  try {
    // 🔁 Patch modal changes into store
    const libRows = Array.isArray(proposalFormStore.formData.step3)
    ? proposalFormStore.formData.step3
    : Object.values(proposalFormStore.formData.step3 || {});
    const libRow = libRows.find(row => +row.lib_id === +modalLibId.value);
    const item = libRow?.items.find(i => +i.lib_item_id === +editingItemId.value);

    if (item) {
      if (modalCategory.value === 'co') {
        item.co_quantity = coForm.value.co_quantity;
        item.co_description = coForm.value.co_description;
        item.co_amount = coForm.value.co_amount;
        item.amount = coForm.value.co_quantity * coForm.value.co_amount;
        item.agency_id = coForm.value.agency_id;
        item.counterpart_agency_id = coForm.value.counterpart_agency_id;
        item.counterpart_dost = coForm.value.counterpart_dost;
      }
      else if (modalCategory.value === 'mooe') {
        item.cost_type = mooeForm.value.cost_type;
        item.agency_id = mooeForm.value.agency_id;
        item.mooe_id = mooeForm.value.mooe_id;
        item.mooe_subcat_id = mooeForm.value.mooe_subcat_id;
        item.mooe_item_id = mooeForm.value.mooe_item_id;
        item.mooe_specification = mooeForm.value.mooe_specification;
        item.amount = mooeForm.value.amount;
        item.counterpart_agency_id = mooeForm.value.counterpart_agency_id;
        item.counterpart_dost = mooeForm.value.counterpart_dost;
      }
      else if (modalCategory.value === 'ps') {
        item.cost_type = psForm.value.cost_type;
        item.agency_id = psForm.value.agency_id;
        item.ps_type = psForm.value.ps_type;
        item.ps_item_id = psForm.value.ps_item_id;
        item.ps_quantity = psForm.value.ps_quantity;
        item.ps_num_duration = psForm.value.ps_num_duration;
        item.percent_devoted = psForm.value.percent_devoted;
        item.responsibilities = psForm.value.responsibilities;
        item.amount = psForm.value.amount;
        item.counterpart_agency_id = psForm.value.counterpart_agency_id;
        item.counterpart_dost = psForm.value.counterpart_dost;
      }
    }

    // ✅ Send revised store data
    const payload = {
        lib_id: libRow?.lib_id,
        lib_item_id: item?.lib_item_id,
        category: modalCategory.value,
        ...item, // optional: send the entire item fields
    };


    const { data } = await axios.post('/api/submissions/revise/lib/update', payload);

    Swal.fire({
      icon: 'success',
      title: 'LIB Revision Saved',
      text: 'LIB changes have been saved to the audit trail.',
      timer: 2000,
      showConfirmButton: false,
    });
   
  } catch (error) {
    console.error('❌ Failed to save LIB revision', error);
    Swal.fire({
      icon: 'error',
      title: 'Save Failed',
      text: 'An error occurred while saving your LIB revision.',
    });
  } finally {
    updateLoading.value = false;
  }
};

async function reloadCurrentComponentLib() {
    const sid =
        props.submissionId ||
        proposalFormStore.componentSubmissionId ||
        proposalFormStore.formData.component?.submission_id ||
        null;

    if (!sid) {
        console.warn("[reloadCurrentComponentLib] No submission id found");
        return;
    }

    const { data } = await axios.get(`/lib/by-submission/${sid}`);
    const normalized = proposalFormStore.normalizeLibRows(data);

    proposalFormStore.updateStep("step3", normalized);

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
}

function sanitizeLibItemForCopy(item, targetLibId) {
    const {
        lib_item_id,
        id,
        created_at,
        updated_at,
        deleted_at,
        ps_item,
        mooe,
        mooe_subcat,
        mooe_item,
        personal_service,
        ...clean
    } = item;

    return {
        ...clean,
        lib_id: targetLibId,
        lib_item_id: null,
        category:
            Number(item.item) === 1
                ? "ps"
                : Number(item.item) === 2
                ? "mooe"
                : "co",
    };
}

async function copyYearLib(sourceLibId, targetLibId) {
    const rows = Array.isArray(proposalFormStore.formData.step3)
        ? proposalFormStore.formData.step3
        : Object.values(proposalFormStore.formData.step3 || {});

    const source = rows.find((r) => +r.lib_id === +sourceLibId);
    if (!source) return;

    const confirm = await Swal.fire({
        title: "Copy LIB?",
        text: "This will copy all budget items to the selected year.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes",
        cancelButtonText: "Cancel",
    });

    if (!confirm.isConfirmed) return;

    try {
        Swal.fire({
            title: "Copying...",
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        for (const item of source.items || []) {
            const payload = sanitizeLibItemForCopy(item, targetLibId);
            await axios.post(`/lib/${targetLibId}/createItem`, payload);
        }

        await reloadCurrentComponentLib();

        Swal.fire({
            icon: "success",
            title: "Year copied successfully!",
        });
    } catch (err) {
        console.error("[copyYearLib] failed:", err);
        Swal.fire("Error", "Failed to copy LIB items.", "error");
    }
}
</script>

<template>
    <div class="border border-gray-200 rounded-lg shadow-md bg-white">
        <!-- YEAR SUMMARY TABLE -->
        <div
            v-if="props.isLoadingLib"
            class="text-center py-6 text-blue-600 text-sm"
        >
            <div class="flex justify-center items-center space-x-2">
                <svg
                    class="animate-spin h-5 w-5 text-blue-500"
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
                    />
                    <path
                        class="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8v8H4z"
                    />
                </svg>
                <span>Loading Line-Item Budget rows...</span>
            </div>
        </div>
        <div class="border border-gray-200 rounded-lg shadow-md bg-white">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-blue-200 text-blue-900 font-semibold">
                        <th class="p-3 text-left w-10 border border-blue-300">
                            #
                        </th>
                        <th class="p-3 text-left border border-blue-300">
                            YEAR
                        </th>
                        <th class="p-3 text-left border border-blue-300">
                            COUNTERPART FUND
                        </th>
                        <th class="p-3 text-left border border-blue-300">
                            DOST FUND
                        </th>
                        <th class="p-3 text-center border border-blue-300">
                            TOTAL
                        </th>
                        <th class="p-3 text-center border border-blue-300">
                            ACTION
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <tr v-if="items.length === 0">
                        <td colspan="6" class="text-center p-4 border-t">
                            None
                        </td>
                    </tr>

                    <template v-for="item in items" :key="item.lib_id">
                        <!-- MAIN YEAR ROW -->
                        <tr class="text-white bg-blue-700">
                            <td
                                class="p-3 border border-blue-800 cursor-pointer"
                                @click="toggleDropdown(item.lib_id)"
                            >
                                <span class="text-base leading-none">
                                    {{ isOpen(item.lib_id) ? "▲" : "▼" }}
                                </span>
                            </td>
                            <td
                                class="p-3 border border-blue-800 font-semibold"
                            >
                                {{ getYearLabel(item) }}
                            </td>

                            <!-- COUNTERPART TOTAL -->
                            <td class="p-3 border border-blue-800">
                                {{
                                    (item.items || [])
                                        .filter(
                                            (i) => i.counterpart_agency_id > 0
                                        )
                                        .reduce(
                                            (s, i) =>
                                                s +
                                                parseFloat(
                                                    i.counterpart_amount ??
                                                        i.amount ??
                                                        0
                                                ),
                                            0
                                        )
                                        .toLocaleString(undefined, {
                                            minimumFractionDigits: 2,
                                        })
                                }}
                            </td>

                            <!-- DOST TOTAL -->
                            <td class="p-3 border border-blue-800">
                                {{
                                    (item.items || [])
                                        .filter(
                                            (i) => i.counterpart_agency_id === 0
                                        )
                                        .reduce(
                                            (s, i) =>
                                                s + parseFloat(i.amount ?? 0),
                                            0
                                        )
                                        .toLocaleString(undefined, {
                                            minimumFractionDigits: 2,
                                        })
                                }}
                            </td>

                            <!-- GRAND TOTAL -->
                            <td
                                class="p-3 border border-blue-800 text-center font-semibold"
                            >
                                {{
                                    (item.items || [])
                                        .reduce((s, i) => {
                                            return (
                                                s +
                                                (i.counterpart_agency_id > 0
                                                    ? parseFloat(
                                                          i.counterpart_amount ??
                                                              i.amount ??
                                                              0
                                                      )
                                                    : parseFloat(i.amount ?? 0))
                                            );
                                        }, 0)
                                        .toLocaleString(undefined, {
                                            minimumFractionDigits: 2,
                                        })
                                }}
                            </td>

                            <!-- ACTION -->
                            <td class="p-3 border border-blue-800">
                                <div class="flex gap-2 justify-center">
                                    <!-- <button @click="$emit('edit', item)"
                          class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600">
                    <font-awesome-icon icon="pencil" />
                  </button> -->
                                    <!-- <button @click="$emit('delete', item.id)"
                          class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700">
                    <font-awesome-icon icon="trash" />
                  </button> -->

                        <button
                        v-if="getYearLabel(item) !== 'Year 1'"
                        @click="copyYearLib(items.find(i => getYearLabel(i) === 'Year 1')?.lib_id, item.lib_id)"
                        class="bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700"
                        >
                        Copy From Year 1
                        </button>
                                </div>
                            </td>
                        </tr>

                        <!-- DROPDOWN CONTENT -->
                        <tr v-if="isOpen(item.lib_id)">
                            <td
                                colspan="6"
                                class="p-0 border-t-4 border-blue-700"
                            >
                                <!-- COUNTERPART AGENCY CARD -->
                                <div class="bg-white">
                                    <div
                                        class="px-4 py-2 bg-blue-100 text-blue-900 font-semibold flex items-center justify-between"
                                    >
                                        <span>Counterpart Agency</span>
                                        <AddnewButton
                                            @click="openCpModal(item.lib_id, 0)"
                                            >Add Counterpart</AddnewButton
                                        >
                                    </div>

                                    <div class="p-4">
                                        <table
                                            class="w-full text-sm border border-blue-200"
                                        >
                                            <thead>
                                                <tr
                                                    class="bg-blue-200 text-blue-900"
                                                >
                                                    <th
                                                        class="border border-blue-300 p-2 text-left"
                                                    >
                                                        Agency
                                                    </th>
                                                    <th
                                                        class="border border-blue-300 p-2 text-left"
                                                    >
                                                        Action
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr
                                                    v-for="counterpart in item.counter_part_funds"
                                                    :key="
                                                        counterpart.counterpart_fund_id
                                                    "
                                                >
                                                    <td
                                                        class="border border-blue-200 p-2"
                                                    >
                                                        {{
                                                            counterpart.agency
                                                                ?.title
                                                        }}
                                                    </td>
                                                    <td
                                                        class="border border-blue-200 p-2"
                                                    >
                                                        <div class="flex gap-2">
                                                            <button
                                                                @click="
                                                                    openCpModal(
                                                                        item.lib_id,
                                                                        counterpart.counterpart_fund_id
                                                                    )
                                                                "
                                                                class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600"
                                                            >
                                                                <font-awesome-icon
                                                                    icon="pencil"
                                                                />
                                                            </button>
                                                                <button
                                                                    @click="deleteCounterpartAgency(item, counterpart)"
                                                                    class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700"
                                                                >
                                                                    <font-awesome-icon icon="trash" />
                                                                </button>
                                                        </div>
                                                    </td>
                                                </tr>

                                                <tr
                                                    v-if="
                                                        item.counter_part_funds
                                                            .length === 0
                                                    "
                                                >
                                                    <td
                                                        colspan="2"
                                                        class="text-center p-3 text-gray-500"
                                                    >
                                                        No Counterpart funds Yet
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- GROUPED TABLES (PS / MOOE / CO) -->
                                <div
                                    v-for="group in groupedLibItemsByCost(
                                        item.items
                                    )"
                                    :key="group.name"
                                    class="mt-4 rounded overflow-hidden border border-blue-200 bg-white"
                                >
                                    <!-- GROUP HEADER -->
                                    <div
                                        class="px-4 py-2 bg-blue-100 text-blue-900 font-semibold flex items-center justify-between"
                                    >
                                        <span>{{ group.label }}</span>
                                        <AddnewButton
                                            @click="openModal(group.name, item)"
                                            >Add {{ group.label }}</AddnewButton
                                        >
                                    </div>

                                    <!-- GROUP TABLE -->
                                    <div class="p-4">
                                        <table
                                            class="w-full text-sm border border-blue-200"
                                        >
                                            <thead>
                                                <tr
                                                    class="bg-blue-200 text-blue-900 border border-blue-300"
                                                >
                                                    <th
                                                        class="border border-blue-300 p-2"
                                                        rowspan="2"
                                                    >
                                                        ITEMS
                                                    </th>

                                                    <template
                                                        v-if="
                                                            item.counter_part_funds &&
                                                            item
                                                                .counter_part_funds
                                                                .length
                                                        "
                                                    >
                                                        <th
                                                            class="border border-blue-300 p-2"
                                                            :colspan="
                                                                item
                                                                    .counter_part_funds
                                                                    .length
                                                            "
                                                        >
                                                            COUNTERPART FUND
                                                        </th>
                                                    </template>
                                                    <template v-else>
                                                        <th
                                                            class="border border-blue-300 p-2"
                                                        >
                                                            COUNTERPART FUND
                                                        </th>
                                                    </template>

                                                    <th
                                                        class="border border-blue-300 p-2"
                                                        :colspan="
                                                            proposalFormStore
                                                                .implementingAgencies
                                                                .length
                                                        "
                                                    >
                                                        DOST FUND
                                                    </th>
                                                    <th
                                                        class="border border-blue-300 p-2"
                                                        rowspan="2"
                                                    >
                                                        ACTION
                                                    </th>
                                                </tr>

                                                <tr
                                                    class="bg-blue-200 text-blue-900"
                                                >
                                                    <template
                                                        v-if="
                                                            item.counter_part_funds &&
                                                            item
                                                                .counter_part_funds
                                                                .length
                                                        "
                                                    >
                                                        <th
                                                            v-for="counterpart in item.counter_part_funds"
                                                            :key="
                                                                counterpart.id
                                                            "
                                                            class="border border-blue-300 p-2"
                                                        >
                                                            {{
                                                                counterpart
                                                                    .agency
                                                                    .title
                                                            }}
                                                            ({{
                                                                counterpart
                                                                    .agency
                                                                    .code
                                                            }})
                                                        </th>
                                                    </template>
                                                    <template v-else>
                                                        <th
                                                            class="border border-blue-300 p-2"
                                                        >
                                                            -
                                                        </th>
                                                    </template>

                                                    <th
                                                        v-for="agency in proposalFormStore.implementingAgencies"
                                                        :key="
                                                            'dost-' +
                                                            agency.agency_id
                                                        "
                                                        class="border border-blue-300 p-2"
                                                    >
                                                        {{ agency.title }} ({{
                                                            agency.code
                                                        }})
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template
                                                    v-for="sec in group.sections"
                                                    :key="sec.key"
                                                >
                                                    <!-- ========== PERSONNEL SERVICES: show Salary / Honoraria ========== -->
                                                    <template
                                                        v-if="
                                                            hasPSSubs(
                                                                sec,
                                                                group
                                                            )
                                                        "
                                                    >
                                                        <template
                                                            v-for="sub in sec.sub ||
                                                            []"
                                                            :key="sub.key"
                                                        >
                                                            <!-- sub header (e.g., Direct Cost — Salary) -->
                                                            <tr
                                                                v-if="
                                                                    (
                                                                        sub.items ||
                                                                        []
                                                                    ).length
                                                                "
                                                            >
                                                                <td
                                                                    class="py-2 px-2 font-semibold bg-gray-50"
                                                                    :colspan="
                                                                        sectionColspan(
                                                                            item
                                                                        )
                                                                    "
                                                                >
                                                                    {{
                                                                        sec.label
                                                                    }}
                                                                    —
                                                                    {{
                                                                        sub.label
                                                                    }}
                                                                </td>
                                                            </tr>

                                                            <!-- rows -->
                                                            <tr
                                                                v-for="lib in sub.items ||
                                                                []"
                                                                :key="
                                                                    lib.lib_item_id
                                                                "
                                                            >
                                                                <td
                                                                    class="border border-blue-200 p-2"
                                                                    v-html="
                                                                        formatItemText(
                                                                            lib,
                                                                            group.code
                                                                        )
                                                                    "
                                                                ></td>

                                                                <!-- counterpart funds columns -->
                                                                <template
                                                                    v-if="
                                                                        item
                                                                            .counter_part_funds
                                                                            ?.length
                                                                    "
                                                                >
                                                                    <td
                                                                        class="border border-blue-200 p-2 text-right"
                                                                        v-for="cp in item.counter_part_funds ||
                                                                        []"
                                                                        :key="
                                                                            'cf-' +
                                                                            (cp
                                                                                .agency
                                                                                ?.agency_id ??
                                                                                cp.counterpart_fund_id)
                                                                        "
                                                                    >
                                                                        {{
                                                                            cp
                                                                                .agency
                                                                                ?.agency_id ===
                                                                            lib.counterpart_agency_id
                                                                                ? formatMoney(
                                                                                      lib.counterpart_amount ??
                                                                                          lib.amount
                                                                                  )
                                                                                : "0.00"
                                                                        }}
                                                                    </td>
                                                                </template>
                                                                <template
                                                                    v-else
                                                                >
                                                                    <td
                                                                        class="border border-blue-200 p-2 text-right"
                                                                    >
                                                                        0.00
                                                                    </td>
                                                                </template>

                                                                <!-- DOST columns -->
                                                                <td
                                                                    class="border border-blue-200 p-2 text-right"
                                                                    v-for="agency in proposalFormStore.implementingAgencies ||
                                                                    []"
                                                                    :key="
                                                                        'dost-' +
                                                                        agency.agency_id
                                                                    "
                                                                >
                                                                    {{
                                                                        lib.counterpart_agency_id ===
                                                                            0 &&
                                                                        agency.agency_id ===
                                                                            lib.counterpart_dost
                                                                            ? formatMoney(
                                                                                  lib.amount
                                                                              )
                                                                            : "0.00"
                                                                    }}
                                                                </td>

                                                                <!-- actions -->
                                                                <td
                                                                    class="border border-blue-200 p-2 text-center"
                                                                >
                                                                    <div
                                                                        class="flex gap-2 justify-center"
                                                                    >
                                                                        <button
                                                                            type="button"
                                                                            @click.stop="
                                                                                openEditModal(
                                                                                    lib,
                                                                                    group
                                                                                )
                                                                            "
                                                                            class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600"
                                                                        >
                                                                            <font-awesome-icon
                                                                                icon="pencil"
                                                                            />
                                                                        </button>
                                                                        <button
                                                                            @click.stop="
                                                                                deleteLibItem(
                                                                                    lib
                                                                                )
                                                                            "
                                                                            class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700"
                                                                        >
                                                                            <font-awesome-icon
                                                                                icon="trash"
                                                                            />
                                                                        </button>
                                                                    </div>
                                                                </td>
                                                            </tr>

                                                            <!-- sub-subtotal (Salary or Honoraria) -->
                                                            <tr
                                                                v-if="
                                                                    (
                                                                        sub.items ||
                                                                        []
                                                                    ).length
                                                                "
                                                                class="font-bold"
                                                            >
                                                                <td
                                                                    class="border border-blue-300 p-2 bg-blue-50"
                                                                >
                                                                    Sub-total
                                                                    for
                                                                    {{
                                                                        sub.label
                                                                    }}
                                                                </td>

                                                                <template
                                                                    v-if="
                                                                        item
                                                                            .counter_part_funds
                                                                            ?.length
                                                                    "
                                                                >
                                                                    <td
                                                                        class="border border-blue-300 p-2 text-right bg-blue-50"
                                                                        v-for="cp in item.counter_part_funds ||
                                                                        []"
                                                                        :key="
                                                                            'cf-total-' +
                                                                            (cp
                                                                                .agency
                                                                                ?.agency_id ??
                                                                                cp.counterpart_fund_id)
                                                                        "
                                                                    >
                                                                        {{
                                                                            formatMoney(
                                                                                sumAmount(
                                                                                    sub.items,
                                                                                    (
                                                                                        l
                                                                                    ) =>
                                                                                        cp
                                                                                            .agency
                                                                                            ?.agency_id ===
                                                                                        l.counterpart_agency_id
                                                                                ).toFixed(
                                                                                    2
                                                                                )
                                                                            )
                                                                        }}
                                                                    </td>
                                                                </template>
                                                                <template
                                                                    v-else
                                                                >
                                                                    <td
                                                                        class="border border-blue-300 p-2 text-right bg-blue-50"
                                                                    >
                                                                        0.00
                                                                    </td>
                                                                </template>

                                                                <td
                                                                    class="border border-blue-300 p-2 text-right bg-blue-50"
                                                                    :colspan="
                                                                        proposalFormStore
                                                                            .implementingAgencies
                                                                            ?.length ||
                                                                        0
                                                                    "
                                                                >
                                                                    {{
                                                                        formatMoney(
                                                                            sumAmount(
                                                                                sub.items,
                                                                                (
                                                                                    l
                                                                                ) =>
                                                                                    l.counterpart_agency_id ===
                                                                                        0 &&
                                                                                    l.counterpart_dost // only DOST rows
                                                                            ).toFixed(
                                                                                2
                                                                            )
                                                                        )
                                                                    }}
                                                                </td>
                                                                <td
                                                                    class="border border-blue-300 p-2 bg-blue-50"
                                                                ></td>
                                                            </tr>
                                                        </template>

                                                        <!-- (optional) overall Direct/Indirect subtotal across Salary+Honoraria
                                  If you want to keep, uncomment this block.
                              <tr v-if="(sec.sub?.flatMap(s => s.items) || []).length" class="font-bold">
                                <td class="border border-blue-300 p-2 bg-blue-100">
                                  Sub-total for {{ sec.label }}
                                </td>
                                <template v-if="item.counter_part_funds?.length">
                                  <td class="border border-blue-300 p-2 text-right bg-blue-100"
                                      v-for="cp in (item.counter_part_funds || [])"
                                      :key="'cf-sectotal-' + (cp.agency?.agency_id ?? cp.counterpart_fund_id)">
                                    {{ formatMoney(
                                        sumAmount(sec.sub.flatMap(s => s.items), l => (cp.agency?.agency_id === l.counterpart_agency_id)).toFixed(2)
                                      ) }}
                                  </td>
                                </template>
                                <template v-else>
                                  <td class="border border-blue-300 p-2 text-right bg-blue-100">0.00</td>
                                </template>
                                <td class="border border-blue-300 p-2 text-right bg-blue-100"
                                    :colspan="(proposalFormStore.implementingAgencies?.length || 0)">
                                  {{ formatMoney(
                                      sumAmount(sec.sub.flatMap(s => s.items), l => l.counterpart_dost).toFixed(2)
                                    ) }}
                                </td>
                                <td class="border border-blue-300 p-2 bg-blue-100"></td>
                              </tr>
                              -->
                                                    </template>

                                                    <!-- ========== MOOE / CO ========== -->
                                                    <template v-else>
                                                        <tr
                                                            v-if="
                                                                getSectionItems(
                                                                    sec,
                                                                    group
                                                                ).length
                                                            "
                                                        >
                                                            <td
                                                                class="py-2 px-2 font-semibold bg-gray-50"
                                                                :colspan="
                                                                    sectionColspan(
                                                                        item
                                                                    )
                                                                "
                                                            >
                                                                {{ sec.label }}
                                                            </td>
                                                        </tr>

                                                        <tr
                                                            v-for="lib in getSectionItems(
                                                                sec,
                                                                group
                                                            )"
                                                            :key="
                                                                lib.lib_item_id
                                                            "
                                                        >
                                                            <td
                                                                class="border border-blue-200 p-2"
                                                                v-html="
                                                                    formatItemText(
                                                                        lib,
                                                                        group.code
                                                                    )
                                                                "
                                                            ></td>

                                                            <!-- Counterpart columns -->
                                                            <template
                                                                v-if="
                                                                    item
                                                                        .counter_part_funds
                                                                        ?.length
                                                                "
                                                            >
                                                                <td
                                                                    class="border border-blue-200 p-2 text-right"
                                                                    v-for="cp in item.counter_part_funds ||
                                                                    []"
                                                                    :key="
                                                                        'cf-' +
                                                                        (cp
                                                                            .agency
                                                                            ?.agency_id ??
                                                                            cp.counterpart_fund_id)
                                                                    "
                                                                >
                                                                    {{
                                                                        cp
                                                                            .agency
                                                                            ?.agency_id ===
                                                                        lib.counterpart_agency_id
                                                                            ? formatMoney(
                                                                                  lib.counterpart_amount ??
                                                                                      lib.amount
                                                                              )
                                                                            : "0.00"
                                                                    }}
                                                                </td>
                                                            </template>
                                                            <template v-else>
                                                                <td
                                                                    class="border border-blue-200 p-2 text-right"
                                                                >
                                                                    0.00
                                                                </td>
                                                            </template>

                                                            <!-- DOST columns -->
                                                            <td
                                                                class="border border-blue-200 p-2 text-right"
                                                                v-for="agency in proposalFormStore.implementingAgencies ||
                                                                []"
                                                                :key="
                                                                    'dost-' +
                                                                    agency.agency_id
                                                                "
                                                            >
                                                                {{
                                                                    lib.counterpart_agency_id ===
                                                                        0 &&
                                                                    agency.agency_id ===
                                                                        lib.counterpart_dost
                                                                        ? formatMoney(
                                                                              lib.amount
                                                                          )
                                                                        : "0.00"
                                                                }}
                                                            </td>

                                                            <!-- Actions -->
                                                            <td
                                                                class="border border-blue-200 p-2 text-center"
                                                            >
                                                                <div
                                                                    class="flex gap-2 justify-center"
                                                                >
                                                                    <button
                                                                        type="button"
                                                                        @click.stop="
                                                                            openEditModal(
                                                                                lib,
                                                                                group
                                                                            )
                                                                        "
                                                                        class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600"
                                                                    >
                                                                        <font-awesome-icon
                                                                            icon="pencil"
                                                                        />
                                                                    </button>
                                                                    <button
                                                                        @click.stop="
                                                                            deleteLibItem(
                                                                                lib
                                                                            )
                                                                        "
                                                                        class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700"
                                                                    >
                                                                        <font-awesome-icon
                                                                            icon="trash"
                                                                        />
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        </tr>

                                                        <!-- Subtotal -->
                                                        <tr
                                                            v-if="
                                                                getSectionItems(
                                                                    sec,
                                                                    group
                                                                ).length
                                                            "
                                                            class="font-bold"
                                                        >
                                                            <td
                                                                class="border border-blue-300 p-2 bg-blue-50"
                                                            >
                                                                Sub-total for
                                                                {{
                                                                    group.label
                                                                }}
                                                            </td>

                                                            <template
                                                                v-if="
                                                                    item
                                                                        .counter_part_funds
                                                                        ?.length
                                                                "
                                                            >
                                                                <td
                                                                    class="border border-blue-300 p-2 text-right bg-blue-50"
                                                                    v-for="cp in item.counter_part_funds ||
                                                                    []"
                                                                    :key="
                                                                        'cf-total-' +
                                                                        (cp
                                                                            .agency
                                                                            ?.agency_id ??
                                                                            cp.counterpart_fund_id)
                                                                    "
                                                                >
                                                                    {{
                                                                        formatMoney(
                                                                            getSectionItems(
                                                                                sec,
                                                                                group
                                                                            )
                                                                                .filter(
                                                                                    (
                                                                                        l
                                                                                    ) =>
                                                                                        cp
                                                                                            .agency
                                                                                            ?.agency_id ===
                                                                                        l.counterpart_agency_id
                                                                                )
                                                                                .reduce(
                                                                                    (
                                                                                        s,
                                                                                        l
                                                                                    ) =>
                                                                                        s +
                                                                                        (+l.amount ||
                                                                                            0),
                                                                                    0
                                                                                )
                                                                                .toFixed(
                                                                                    2
                                                                                )
                                                                        )
                                                                    }}
                                                                </td>
                                                            </template>
                                                            <template v-else>
                                                                <td
                                                                    class="border border-blue-300 p-2 text-right bg-blue-50"
                                                                >
                                                                    0.00
                                                                </td>
                                                            </template>

                                                            <!--  Only sum DOST rows -->
                                                            <td
                                                                class="border border-blue-300 p-2 text-right bg-blue-50"
                                                                :colspan="
                                                                    proposalFormStore
                                                                        .implementingAgencies
                                                                        ?.length ||
                                                                    0
                                                                "
                                                            >
                                                                {{
                                                                    formatMoney(
                                                                        getSectionItems(
                                                                            sec,
                                                                            group
                                                                        )
                                                                            .filter(
                                                                                (
                                                                                    l
                                                                                ) =>
                                                                                    l.counterpart_agency_id ===
                                                                                        0 &&
                                                                                    l.counterpart_dost
                                                                            )
                                                                            .reduce(
                                                                                (
                                                                                    s,
                                                                                    l
                                                                                ) =>
                                                                                    s +
                                                                                    (+l.amount ||
                                                                                        0),
                                                                                0
                                                                            )
                                                                            .toFixed(
                                                                                2
                                                                            )
                                                                    )
                                                                }}
                                                            </td>

                                                            <td
                                                                class="border border-blue-300 p-2 bg-blue-50"
                                                            ></td>
                                                        </tr>

                                                        <tr v-else>
                                                            <td
                                                                colspan="3"
                                                                class="text-center p-3 text-gray-500"
                                                            >
                                                                No items
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- TOTALS SUMMARY -->
        <div
            class="rounded border border-blue-200 bg-white p-4 text-right text-base"
        >
            <div class="font-bold">
                Proposed Budget:
                {{
                    counterpartAndDostTotals.total.toLocaleString(undefined, {
                        minimumFractionDigits: 2,
                    })
                }}
            </div>
            <div>
                Total Proposed Counterpart Fund:
                {{
                    counterpartAndDostTotals.counterpart.toLocaleString(
                        undefined,
                        { minimumFractionDigits: 2 }
                    )
                }}
            </div>
            <div>
                Total Proposed DOST Fund:
                {{
                    counterpartAndDostTotals.dost.toLocaleString(undefined, {
                        minimumFractionDigits: 2,
                    })
                }}
            </div>
            <div
                v-if="isBelowRequiredCounterpart"
                class="bg-red-100 border-l-4 border-red-500 text-black-800 p-4 mt-4 text-sm"
            >
                ⚠️ The total Counterpart Fund must be at least
                <strong>15%</strong> of the total DOST Fund. Please adjust the
                amounts before proceeding.
            </div>
            <div
              v-if="hasZeroYearTotal"
              class="bg-yellow-100 border-l-4 border-yellow-500 text-black p-4 mt-4 text-sm"
            >
              ⚠️ Please add at least one budget item for the following year(s) before proceeding:
              <ul class="list-disc ml-6 mt-2">
                <li v-for="y in missingYears" :key="y">{{ y }}</li>
              </ul>
            </div>
        </div>

        <!-- ---------- TRI-MODAL ---------- -->
        <div
            v-if="showModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div
                class="bg-white w-[1000px] max-w-[95vw] rounded shadow-lg p-6 max-h-[90vh] overflow-y-auto"
            >
                <div class="flex items-start justify-between mb-4">
                    <h3 class="text-lg font-bold">
                        Add/Edit
                        {{
                            modalCategory === "ps"
                                ? "Personnel Services"
                                : modalCategory === "mooe"
                                ? "MOOE"
                                : "Capital Outlay"
                        }}
                    </h3>
                    <button
                        class="text-gray-500 hover:text-gray-800"
                        @click="closeModal"
                    >
                        ✕
                    </button>
                </div>

                <!-- PERSONNEL SERVICES -->
                <template v-if="modalCategory === 'ps'">
                    <div class="grid grid-cols-12 gap-4">
                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Cost type *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="psForm.cost_type"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option
                                    v-for="c in COST_TYPES"
                                    :key="c.id"
                                    :value="c.id"
                                >
                                    {{ c.label }}
                                </option>
                            </select>
                        </div>

                        <template v-if="psForm.cost_type === 1">
                            <div
                                class="col-span-3 text-right pt-2 font-medium text-black-600"
                            >
                                Implementing/Monitoring Agency *
                            </div>
                            <div class="col-span-9">
                                <select
                                    v-model.number="psForm.agency_id"
                                    class="w-full border rounded px-2 py-1"
                                >
                                    <option value="" disabled>
                                        Select item
                                    </option>
                                    <option value="0">Monitoring Agency</option>
                                    <option
                                        v-for="a in dostImplementingAgencies"
                                        :key="a.agency_id"
                                        :value="a.agency_id"
                                    >
                                        {{ a.title }} ({{ a.code }})
                                    </option>
                                </select>
                            </div>
                        </template>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            PS type *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="psForm.ps_type"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option
                                    v-for="t in PS_TYPES"
                                    :key="t.id"
                                    :value="t.id"
                                >
                                    {{ t.label }}
                                </option>
                            </select>
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Position/Designation *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="psForm.ps_item_id"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option value="0" disabled>Select item</option>
                                <option
                                    v-for="p in filteredPositions"
                                    :key="p.ps_item_id"
                                    :value="p.ps_item_id"
                                >
                                    {{
                                        p.label ||
                                        [
                                            p.service_title || p.title,
                                            p.salary_grade
                                                ? `SG ${p.salary_grade}`
                                                : "",
                                        ]
                                            .filter(Boolean)
                                            .join(" – ")
                                    }}
                                </option>
                            </select>
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Number of Position/s *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model.number="psForm.ps_quantity"
                                type="number"
                                min="1"
                                class="w-full border rounded px-2 py-1"
                            />
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Period of Involvement *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model.number="psForm.ps_num_duration"
                                type="number"
                                min="1"
                                class="w-full border rounded px-2 py-1"
                                placeholder="e.g., months"
                            />
                        </div>

                        <!-- Funding agency -->
                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Funding agency *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="psForm.counterpart_agency_id"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option value="" disabled>
                                    Select Funding Agency
                                </option>
                                <option :value="0">DOST</option>
                                <option
                                    v-for="cf in counterpartAgencies"
                                    :key="cf.counterpart_fund_id"
                                    :value="cf.agency?.agency_id"
                                >
                                    {{ cf.agency?.title }} ({{
                                        cf.agency?.code
                                    }})
                                </option>
                            </select>
                        </div>

                        <!-- If DOST -->
                        <template v-if="psForm.counterpart_agency_id === 0">
                            <div
                                class="col-span-3 text-right pt-2 font-medium text-black-600"
                            >
                                Agency where DOST fund will be allocated *
                            </div>
                            <div class="col-span-9">
                                <select
                                    v-model.number="psForm.counterpart_dost"
                                    class="w-full border rounded px-2 py-1"
                                >
                                    <option value="" disabled>
                                        Select item
                                    </option>
                                    <option
                                        v-for="a in dostImplementingAgencies"
                                        :key="a.agency_id"
                                        :value="a.agency_id"
                                    >
                                        {{ a.title }} ({{ a.code }})
                                    </option>
                                </select>
                            </div>
                        </template>

                        <!-- If NOT DOST -->
                        <template
                            v-else-if="
                                psForm.counterpart_agency_id &&
                                psForm.counterpart_agency_id !== 0
                            "
                        >
                            <div
                                class="col-span-3 text-right pt-2 font-medium text-black-600"
                            >
                                Amount of counterpart fund *
                            </div>
                            <div class="col-span-9">
                                <input
                                    v-model.number="psForm.counterpart_amount"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    placeholder="Enter amount"
                                    class="w-full border rounded px-2 py-1"
                                />
                            </div>
                        </template>

                        <div class="col-span-3 text-right pt-2 font-medium">
                            Percent Time Devoted to the Project *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model.number="psForm.percent_devoted"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                class="w-full border rounded px-2 py-1"
                            />
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Responsibilities *
                        </div>
                        <div class="col-span-9">
                            <textarea
                                v-model="psForm.responsibilities"
                                rows="3"
                                class="w-full border rounded px-2 py-2"
                            ></textarea>
                        </div>
                    </div>
                </template>

                <!-- MOOE -->
                <template v-else-if="modalCategory === 'mooe'">
                    <div class="grid grid-cols-12 gap-4">
                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Cost type *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="mooeForm.cost_type"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option
                                    v-for="c in COST_TYPES"
                                    :key="c.id"
                                    :value="c.id"
                                >
                                    {{ c.label }}
                                </option>
                            </select>
                        </div>

                        <template v-if="mooeForm.cost_type === 1">
                            <div
                                class="col-span-3 text-right pt-2 font-medium text-black-600"
                            >
                                Implementing/Monitoring Agency *
                            </div>
                            <div class="col-span-9">
                                <select
                                    v-model.number="mooeForm.agency_id"
                                    class="w-full border rounded px-2 py-1"
                                >
                                    <option value="" disabled>
                                        Select item
                                    </option>
                                    <option value="0">Monitoring Agency</option>
                                    <option
                                        v-for="a in dostImplementingAgencies"
                                        :key="a.agency_id"
                                        :value="a.agency_id"
                                    >
                                        {{ a.title }} ({{ a.code }})
                                    </option>
                                </select>
                            </div>
                        </template>

                        <!-- MOOE -->
                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            MOOE *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="mooeForm.mooe_id"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option value="0" disabled>Select item</option>
                                <option
                                    v-for="m in mooeList"
                                    :key="m.mooe_id"
                                    :value="m.mooe_id"
                                >
                                    {{ m.title }}
                                </option>
                            </select>
                        </div>

                        <!-- Subcategories -->
                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            MOOE Subcategories *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="mooeForm.mooe_subcat_id"
                                class="w-full border rounded px-2 py-1"
                                :disabled="!mooeForm.mooe_id"
                            >
                                <option value="0" disabled>Select item</option>
                                <option
                                    v-for="s in filteredMooeSubcats"
                                    :key="s.mooe_subcat_id"
                                    :value="s.mooe_subcat_id"
                                >
                                    {{ s.title }}
                                </option>
                            </select>
                        </div>

                        <!-- Items -->
                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            MOOE Item *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="mooeForm.mooe_item_id"
                                class="w-full border rounded px-2 py-1"
                                :disabled="!mooeForm.mooe_subcat_id"
                            >
                                <option value="0" disabled>Select item</option>
                                <option
                                    v-for="it in filteredMooeItems"
                                    :key="it.mooe_item_id"
                                    :value="it.mooe_item_id"
                                >
                                    {{ it.title }}
                                </option>
                            </select>
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            MOOE Specification *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model="mooeForm.mooe_specification"
                                class="w-full border rounded px-2 py-1"
                            />
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Amount *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model.number="mooeForm.amount"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-full border rounded px-2 py-1"
                            />
                        </div>

                        <!-- Funding agency -->
                        <div class="col-span-3 text-right pt-2 font-medium">
                            Funding agency *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="mooeForm.counterpart_agency_id"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option value="" disabled>
                                    Select Funding Agency
                                </option>
                                <option :value="0">DOST</option>
                                <option
                                    v-for="cf in counterpartAgencies"
                                    :key="cf.counterpart_fund_id"
                                    :value="cf.agency?.agency_id"
                                >
                                    {{ cf.agency?.title }} ({{
                                        cf.agency?.code
                                    }})
                                </option>
                            </select>
                        </div>

                        <!-- If DOST -->
                        <template v-if="mooeForm.counterpart_agency_id === 0">
                            <div
                                class="col-span-3 text-right pt-2 font-medium text-black-600"
                            >
                                Agency where DOST fund will be allocated *
                            </div>
                            <div class="col-span-9">
                                <select
                                    v-model.number="mooeForm.counterpart_dost"
                                    class="w-full border rounded px-2 py-1"
                                >
                                    <option value="" disabled>
                                        Select item
                                    </option>
                                    <option
                                        v-for="a in dostImplementingAgencies"
                                        :key="a.agency_id"
                                        :value="a.agency_id"
                                    >
                                        {{ a.title }} ({{ a.code }})
                                    </option>
                                </select>
                            </div>
                        </template>

                        <!-- If NOT DOST
            <template v-else-if="mooeForm.counterpart_agency_id && mooeForm.counterpart_agency_id !== 0">
              <div class="col-span-3 text-right pt-2 font-medium text-black-600">Amount of counterpart fund *</div>
              <div class="col-span-9">
                <input v-model.number="mooeForm.counterpart_amount" type="number" min="0" step="0.01" placeholder="Enter amount" class="w-full border rounded px-2 py-1" />
              </div>
            </template> -->
                    </div>
                </template>

                <!-- CAPITAL OUTLAY -->
                <template v-else>
                    <div class="grid grid-cols-12 gap-4">
                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Cost type *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="coForm.cost_type"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option
                                    v-for="c in COST_TYPES"
                                    :key="c.id"
                                    :value="c.id"
                                >
                                    {{ c.label }}
                                </option>
                            </select>
                        </div>

                        <template v-if="coForm.cost_type === 1">
                            <div
                                class="col-span-3 text-right pt-2 font-medium text-black-600"
                            >
                                Implementing/Monitoring Agency *
                            </div>
                            <div class="col-span-9">
                                <select
                                    v-model.number="coForm.agency_id"
                                    class="w-full border rounded px-2 py-1"
                                >
                                    <option
                                        value=""
                                        selected="selected"
                                        disabled
                                    >
                                        Select Funding Agency
                                    </option>
                                    <option value="0">DOST</option>
                                    <option
                                        v-for="a in dostImplementingAgencies"
                                        :key="a.agency_id"
                                        :value="a.agency_id"
                                    >
                                        {{ a.title }} ({{ a.code }})
                                    </option>
                                </select>
                            </div>
                        </template>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Quantity *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model.number="coForm.co_quantity"
                                type="number"
                                min="1"
                                class="w-full border rounded px-2 py-1"
                            />
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Description *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model="coForm.co_description"
                                class="w-full border rounded px-2 py-1"
                            />
                        </div>

                        <div
                            class="col-span-3 text-right pt-2 font-medium text-black-600"
                        >
                            Amount *
                        </div>
                        <div class="col-span-9">
                            <input
                                v-model.number="coForm.co_amount"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-full border rounded px-2 py-1"
                            />
                            Total:
                            {{
                                formatMoney(
                                    coForm.co_quantity * coForm.co_amount
                                )
                            }}
                        </div>

                        <!-- Funding agency -->
                        <div class="col-span-3 text-right pt-2 font-medium">
                            Funding agency *
                        </div>
                        <div class="col-span-9">
                            <select
                                v-model.number="coForm.counterpart_agency_id"
                                class="w-full border rounded px-2 py-1"
                            >
                                <option value="" disabled>
                                    Select Funding Agency
                                </option>
                                <option :value="0">DOST</option>
                                <option
                                    v-for="cf in counterpartAgencies"
                                    :key="cf.counterpart_fund_id"
                                    :value="cf.agency?.agency_id"
                                >
                                    {{ cf.agency?.title }} ({{
                                        cf.agency?.code
                                    }})
                                </option>
                            </select>
                        </div>

                        <!-- If DOST -->
                        <template v-if="coForm.counterpart_agency_id === 0">
                            <div
                                class="col-span-3 text-right pt-2 font-medium text-black-600"
                            >
                                Agency where DOST fund will be allocated *
                            </div>
                            <div class="col-span-9">
                                <select
                                    v-model.number="coForm.counterpart_dost"
                                    class="w-full border rounded px-2 py-1"
                                >
                                    <option value="" disabled>
                                        Select item
                                    </option>
                                    <option
                                        v-for="a in dostImplementingAgencies"
                                        :key="a.agency_id"
                                        :value="a.agency_id"
                                    >
                                        {{ a.title }} ({{ a.code }})
                                    </option>
                                </select>
                            </div>
                        </template>

                        <!-- If NOT DOST -->
                        <!-- <template v-else-if="coForm.counterpart_agency_id && coForm.counterpart_agency_id !== 0">
              <div class="col-span-3 text-right pt-2 font-medium text-black-600">Amount of counterpart fund *</div>
              <div class="col-span-9">
                <input v-model.number="coForm.counterpart_amount" type="number" min="0" step="0.01" placeholder="Enter amount" class="w-full border rounded px-2 py-1" />
              </div>
            </template> -->
                    </div>
                </template>

                <div class="flex justify-end gap-2 mt-6">
                    <button
                        @click="closeModal"
                        class="bg-gray-300 px-4 py-2 rounded hover:bg-gray-400"
                    >
                        Cancel
                    </button>
                    <button  v-if="!isRevisionMode"
                        @click="submitModal"
                        class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
                    >
                        Save
                    </button>
                    <button
                        v-if="isRevisionMode"
                        @click="updateRevisionLib"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded"
                    >
                    Update Revision
                </button>
                </div>
            </div>
        </div>

        <!-- Counterpart Modal (unchanged) -->
        <div
            v-if="showCounterpartModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        >
            <div class="bg-white w-96 rounded shadow-lg p-4">
                <h3 class="text-lg font-bold mb-2">Add/Edit counterpart</h3>
                <div class="mb-4">
                    <label class="text-sm block mb-1">Funding Agency *</label>
                    <div class="w-full mb-2 items-center">
                        <Multiselect
                            v-model="cpModalForm.agency"
                            :options="agencies"
                            :multiple="false"
                            placeholder="Select Counterpart Funding Agency"
                            class="border border-gray-500 rounded"
                            label="title"
                            track-by="agency_id"
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button
                        @click="closeCpModal"
                        class="bg-gray-300 px-3 py-1 rounded hover:bg-gray-400"
                    >
                        Cancel
                    </button>
                    <button  v-if="!isRevisionMode"
                        @click="submitCpModal"
                        class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700"
                    >
                        Save
                    </button>
                    <button
                        v-if="isRevisionMode"
                        @click="updateRevisionLib"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded"
                    >
                    Update Revision
                </button>
                </div>
            </div>
        </div>
    </div>
</template>
