<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import ForwardProposalButton from '@/Components/ForwardProposalButton.vue';
import Swal from 'sweetalert2';


const page = usePage();
const initialProposals = page.props.proposals || [];
// console.log('🔍 Props from Laravel:', page.props)
//console.log('🔍 initialProposals from Laravel:', page.initialProposals)

const proposals = ref(page.props.proposals || []);

watch(
  () => page.props.proposals,
  (newVal) => {
    proposals.value = newVal || [];
  },
  { immediate: true }
);
const pagination = ref({}); // optional, if paginated from backend
const search = ref('');
const sortBy = ref('proposal_code');
const sortDir = ref('asc');
const limit = ref(10);
const currentPage = ref(1);
const isLoading = ref(false);

// Optional: if you plan to implement paginated API fetch later
const fetchProposals = async () => {
  isLoading.value = true;
  try {
    const response = await axios.get(route('concept.status', page.props.statusId), {
      params: {
        search: search.value,
        sortBy: sortBy.value,
        sortDir: sortDir.value,
        limit: limit.value,
        page: currentPage.value,
      }
    });

    proposals.value = response.data.data;
    pagination.value = {
      ...response.data,
      data: undefined,
    };
  } finally {
    isLoading.value = false;
  }
};

const toggleSort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = column;
    sortDir.value = 'asc';
  }
};

const sortedProposals = computed(() => {
  return [...proposals.value].filter(p => {
    const title = p.public_title ?? ''; // fallback to empty string
    return title.toLowerCase().includes(search.value.toLowerCase());
  }).sort((a, b) => {
    const aVal = a[sortBy.value] ?? '';
    const bVal = b[sortBy.value] ?? '';
    return sortDir.value === 'asc'
      ? String(aVal).localeCompare(bVal)
      : String(bVal).localeCompare(aVal);
  });
});


const selectedIds = ref([]);
const selectAll = ref(false);

function toggleSelectAll() {
  if (selectAll.value) {
    selectedIds.value = sortedProposals.value.map(p => p.concept_id);
  } else {
    selectedIds.value = [];
  }
}

const groupedProposals = computed(() => {
  // small helper
  const parseDate = (d) => new Date(d || '1970-01-01');

  // 1️⃣ First apply the same title search filter you use in sortedProposals
  const all = [...proposals.value].filter(p => {
    const title = p.public_title ?? '';
    return title.toLowerCase().includes(search.value.toLowerCase());
  });

  // 2️⃣ Identify main programs (types 1,3,5 with no reference_id)
  const programById = new Map();
  all.forEach(p => {
    if ([1, 3, 5].includes(p.proposal_type) && !p.reference_id) {
      programById.set(p.concept_id, p);
    }
  });

  // 3️⃣ Group components by program (reference_id)
  const componentsByProgram = new Map();
  all.forEach(p => {
    if (p.reference_id && programById.has(p.reference_id)) {
      if (!componentsByProgram.has(p.reference_id)) {
        componentsByProgram.set(p.reference_id, []);
      }
      componentsByProgram.get(p.reference_id).push(p);
    }
  });

  const usedConceptIds = new Set();
  const groups = [];

  // 4️⃣ Build groups for each program: [program, its components...]
  programById.forEach((program, programId) => {
    const components = (componentsByProgram.get(programId) || [])
      .slice()
      .sort((a, b) => parseDate(b.date_submitted) - parseDate(a.date_submitted));

    const rows = [
      { ...program, isComponent: false },
      ...components.map(c => ({
        ...c,
        isComponent: true,
        parentProgram: program,
      })),
    ];

    rows.forEach(r => usedConceptIds.add(r.concept_id));

    // Group date = latest date among program + its components
    const groupDate = rows.reduce((max, r) => {
      const d = parseDate(r.date_submitted);
      return d > max ? d : max;
    }, parseDate(program.date_submitted));

    groups.push({
      date: groupDate,
      rows,
    });
  });

  // 5️⃣ Add standalone projects + orphan components as their own groups
  all.forEach(p => {
    if (usedConceptIds.has(p.concept_id)) return; // already in a program group

    groups.push({
      date: parseDate(p.date_submitted),
      rows: [
        {
          ...p,
          isComponent: false,
          // no parentProgram for standalone/orphan
        },
      ],
    });

    usedConceptIds.add(p.concept_id);
  });

  // 6️⃣ Sort ALL groups by date (latest → oldest)
  groups.sort((a, b) => b.date - a.date);

  // 7️⃣ Flatten groups back into a simple array for the table
  const result = [];
  groups.forEach(g => {
    result.push(...g.rows);
  });

  return result;
});






const currentUserRoles = page.props.roleId; // This is an array
const isProponentOnly = computed(() => currentUserRoles.length === 1 && currentUserRoles[0] === 2);
const isStaff = computed(() => currentUserRoles.length == 3);

// console.log('Loaded Proposals:', proposals.value);
// console.log('currentUserRoles', currentUserRoles);

const showCouncilModal = ref(false)
const currentConceptId = ref(null) // rename for clarity
const loading = ref(false)

const openCouncilModal = () => {
  if (!selectedIds.value.length) {
    alert('Pick a proposal first.')
    return
  }
  currentConceptId.value = selectedIds.value[0] // use the first selected for now
  showCouncilModal.value = true
}

async function getCouncilToken(code) {
  const { data } = await axios.get(`/councils/${code}/oauth-token`)
  if (!data?.ok) throw new Error(data?.message || 'Token request failed.')
  return data
}

const selectCouncil = async (council) => {
  if (!currentConceptId.value || currentConceptId.value.length === 0) {
    alert('Pick a proposal first.');
    return;
  }

  showCouncilModal.value = false;
  loading.value = true;

  try {
    const tokenInfo = await getCouncilToken(council);
    console.log('TOKEN OK:', tokenInfo);

    // 🔥 LOOP THROUGH EVERY concept_id
    for (const conceptId of currentConceptId.value) {

      console.log(`➡️ Forwarding concept_id: ${conceptId}`);

      const payload = {
        council,
        concept_id: conceptId,
        remarks: '',
        debug: true,
      };

      console.log("📤 Sending payload:", payload);

      const { data } = await axios.post('/forward-proposal', payload);

      console.log(`✔️ Response for concept_id ${conceptId}:`, data);

      if (!data?.ok && !data?.debug) {
        console.error(`❌ Failed to forward concept_id ${conceptId}`, data);
      }
    }

    alert(`Successfully forwarded ${currentConceptId.value.length} proposals to ${council}.`);

  } catch (err) {
    console.error("❌ Error during forwarding:", err);
    alert(err.response?.data?.message || err.message || 'Request failed.');
  } finally {
    loading.value = false;
  }
};



// console.log('📦 page.props:', page.props);
// console.log('📄 proposals:', page.props.proposals);
</script>

<template>
  <Head :title="`Submissions: ${page.props.statusLabel}`" />

  <div class="container mx-auto p-6">
    <h2 class="text-2xl font-bold mb-4">Submissions: {{ page.props.statusLabel }}</h2>

    <div class="mb-4 flex flex-wrap justify-between items-center gap-4">
      <div class="flex flex-col gap-2 w-full max-w-md">
        <input v-model="search" type="text" placeholder="Search by Project Title..." class="border border-gray-300 rounded px-4 py-2"/>
        <ForwardProposalButton v-if="isStaff && selectedIds.length > 0" @click="openCouncilModal"> Forward to Council </ForwardProposalButton>
      </div>

      <select v-model="limit" class="border border-gray-300 rounded px-5 py-2">
        <option :value="10">10</option>
        <option :value="25">25</option>
        <option :value="50">50</option>
      </select>
    </div>


    <div v-if="isLoading" class="text-gray-500">Loading proposals...</div>

    <table class="min-w-full bg-white shadow rounded">
      <thead>
        <tr class="bg-blue-200 text-left text-sm uppercase text-black-600">
          <th class="px-4 py-3">
            <template v-if="!isProponentOnly">
              <input
                type="checkbox"
                v-model="selectAll"
                @change="toggleSelectAll"
                class="form-checkbox h-4 w-4 text-blue-600"
              />
            </template>
          </th>

          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('proposal_code')">
            Proposal Cosde
            <font-awesome-icon v-if="sortBy === 'proposal_code'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('public_title')">
            Project Title
            <font-awesome-icon v-if="sortBy === 'public_title'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3">Program Title</th>
          <th class="px-4 py-3">Proposal Leader</th>
          <th class="px-4 py-3">Implementing Agency</th>
          <th class="px-4 py-3">Call for Proposal</th>
          <th class="px-4 py-3 cursor-pointer" @click="toggleSort('date_submitted')">
            Date Submitted
            <font-awesome-icon v-if="sortBy === 'date_submitted'" :icon="sortDir === 'asc' ? 'arrow-up' : 'arrow-down'" class="ml-1 text-sm"/>
            <font-awesome-icon v-else icon="sort" />
          </th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="proposal in groupedProposals" :key="proposal.concept_id" class="border-t">

          <td class="px-4 py-2">
            <template v-if="!isProponentOnly">
              <input
                type="checkbox"
                v-model="selectedIds"
                :value="proposal.concept_id"
                class="form-checkbox h-4 w-4 text-blue-600"
              />
            </template>
          </td>

          <td class="px-4 py-2">
            <template v-if="proposal.isComponent && proposal.parentProgram">
              {{ proposal.parentProgram.proposal_code }}
            </template>
            <template v-else>
              {{ proposal.proposal_code }}
            </template>
          </td>

          <!-- PROJECT TITLE -->
          <td class="px-4 py-2 text-blue-600 hover:underline">
            <!-- show title if it's a project OR it's a component -->
            <Link
              v-if="proposal.isComponent || [2, 4, 6].includes(proposal.proposal_type)"
              :href="route('concept.view', proposal.concept_id)"
            >
              {{ proposal.public_title }}
            </Link>
            <span v-else>-</span>
          </td>

          <!-- PROGRAM TITLE -->
          <td class="px-4 py-2 text-blue-600 hover:underline">
            <!-- component rows should always show parent program here -->
            <Link
              v-if="proposal.isComponent && proposal.parentProgram"
              :href="route('concept.view', proposal.parentProgram.concept_id)"
            >
              {{ proposal.parentProgram.public_title }}
            </Link>

            <!-- only non-component program rows show their own title here -->
            <Link
              v-else-if="[1, 3, 5].includes(proposal.proposal_type)"
              :href="route('concept.view', proposal.concept_id)"
            >
              {{ proposal.public_title }}
            </Link>

            <span v-else>-</span>
          </td>

          <td class="px-4 py-2 leading-tight whitespace-normal">
            <!-- If program -->
            <template v-if="[1, 3, 5].includes(proposal.proposal_type)">
              <div>
                <strong>Program Leader:</strong>
                {{ proposal.user?.user_data
                  ? proposal.user.user_data.first_name + ' ' + proposal.user.user_data.last_name
                  : '-' }}
              </div>
            </template>

            <!-- If component project -->
            <template v-else-if="proposal.isComponent">
              <div>
                <strong>Program Leader:</strong>
                {{ proposal.parentProgram?.user?.user_data
                  ? proposal.parentProgram.user.user_data.first_name + ' ' + proposal.parentProgram.user.user_data.last_name
                  : '-' }}
              </div>
              <div>d
                <strong>Project Leader:</strong>
                {{ proposal.user?.user_data
                  ? proposal.user.user_data.first_name + ' ' + proposal.user.user_data.last_name
                  : '-' }}
              </div>
            </template>

            <!-- If standalone project -->
            <template v-else>
              <div>
                <strong>Project Leader:</strong>
                {{ proposal.user?.user_data
                  ? proposal.user.user_data.first_name + ' ' + proposal.user.user_data.last_name
                  : '-' }}
              </div>
            </template>
          </td>





          <td class="px-4 py-2">  {{ proposal.user?.user_data?.institution?.title ?? '—' }}</td>
          <td class="px-4 py-2">{{ proposal.call_proposal?.title ?? '-' }}</td>
          <td class="px-4 py-2">{{ proposal.date_submitted }}</td>
          <td class="px-4 py-2">{{ proposal.status?.title ?? '-' }}</td>
          <td class="px-4 py-2">
            <Link
              :href="
                proposal.current_status === 1
                  ? route('concept.edit', proposal.concept_id) + '?step=' + (proposal.last_step || 1)
                  : route('concept.view', proposal.concept_id)
              "
              class="text-blue-600 hover:underline"
            >
              {{ proposal.current_status === 1 ? 'Edit' : 'View' }}
            </Link>
          </td>
        </tr>
      </tbody>
    </table>


    <!-- Optional Pagination if you enable paginated API -->
    <div v-if="pagination.total" class="mt-4 flex justify-between items-center text-sm text-gray-600">
      <span>Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }}</span>
      <div class="flex gap-2">
        <button
          :disabled="currentPage <= 1"
          @click="currentPage--"
          class="px-3 py-1 border rounded hover:bg-gray-100"
        >
          Prev
        </button>
        <button
          :disabled="currentPage >= pagination.last_page"
          @click="currentPage++"
          class="px-3 py-1 border rounded hover:bg-gray-100"
        >
          Next
        </button>
      </div>
    </div>
  </div>
  <div v-if="showCouncilModal" class="fixed inset-0 bg-black bg-opacity-40 flex items-center justify-center z-50">
  <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
    <h3 class="text-lg font-semibold mb-4">Select Council to Forward</h3>
    <ul class="space-y-3">
      <li>
        <button @click="selectCouncil('NRCP')" class="w-full text-left px-4 py-2 border rounded hover:bg-blue-50">
          NRCP
        </button>
      </li>
      <li>
        <button @click="selectCouncil('PCAARRD')" class="w-full text-left px-4 py-2 border rounded hover:bg-blue-50">
          PCAARRD
        </button>
      </li>
      <li>
        <button @click="selectCouncil('PCIEERD')" class="w-full text-left px-4 py-2 border rounded hover:bg-blue-50">
          PCIEERD
        </button>
      </li>
      <li>
        <button @click="selectCouncil('PCHRD')" class="w-full text-left px-4 py-2 border rounded hover:bg-blue-50">
          PCHRD
        </button>
      </li>
    </ul>
    <div class="mt-6 text-right">
      <button @click="showCouncilModal = false" class="text-sm text-gray-600 hover:underline">Cancel</button>
    </div>
  </div>
</div>
</template>
