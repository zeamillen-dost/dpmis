  <script setup>
  import { ref, computed } from 'vue';
  import { usePage, Link } from '@inertiajs/vue3';
  import ForwardProposalButton from '@/Components/ForwardProposalButton.vue';
  import Exportbutton from '@/Components/ExportButton.vue';
  import html2pdf from 'html2pdf.js';

  const isExporting = ref(false)

  function exportToPDF() {
    isExporting.value = true

    const element = document.getElementById('printable-concept')
    const opt = {
      margin: 0.5,
      filename: `ConceptProposal-${concept.proposal_code || 'export'}.pdf`,
      image: { type: 'jpeg', quality: 0.98 },
      html2canvas: { scale: 2, useCORS: true },
      jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' },
    }

    html2pdf()
      .set(opt)
      .from(element)
      .save()
      .then(() => {
        isExporting.value = false
      })
  }

  const page = usePage();
  const estimatedBudgetary = computed(() => page.props.estimatedBudgetary || []);

  const totalEstimatedBudget = computed(() =>
    estimatedBudgetary.value.reduce((sum, item) => sum + parseFloat(item.eb_amount || 0), 0)
  );
  const concept = computed(() => page.props.concept);
  const userInfo = computed(() => page.props.userInfo);
  const componentProjects = computed(() => page.props.componentProjects);

  // masterlists
  const countries = computed(() => page.props.countries);
  const regions = computed(() => page.props.regions);
  const provinces = computed(() => page.props.provinces);
  const municipalities = computed(() => page.props.municipalities);
  const barangays = computed(() => page.props.barangays);

  // location helpers
  const getCountryName = (id) =>
    countries.value.find(c => c.country_id === id)?.title || `ID ${id}`;
  const getRegionName = (id) =>
    regions.value.find(r => r.region_id === id)?.title || `ID ${id}`;
  const getProvinceName = (id) =>
    provinces.value.find(p => p.province_id === id)?.title || `ID ${id}`;
  const getMunicipalityName = (id) =>
    municipalities.value.find(m => m.municipality_id === id)?.title || `ID ${id}`;
  const getBarangayName = (id) =>
    barangays.value.find(b => b.barangay_id === id)?.title || `ID ${id}`;

  const user = computed(() => concept.value.user);
  const userRoleIds = computed(() => user.value?.roles?.map(r => r.role_id) || []);
  const canForwardToCouncil = computed(() =>
    userRoleIds.value.some(id => [1, 3, 5, 8].includes(id))
  );

  const totalComponentBudget = computed(() => {
    return componentProjects.value.reduce((sum, proj) => {
      return sum + parseFloat(proj.amount || 0);
    }, 0);
  });

    // console.log("concept" , concept);
    // console.log("Estimated Budgetary:", estimatedBudgetary.value);
  const currentUserRoleId = 2 
  </script>



<template>
    <!-- Summary Panel Display (Normal view only) -->
  <div v-if="!isExporting" class="max-w-6xl mx-auto mt-6 p-6 border rounded bg-blue-50 shadow text-sm leading-snug">
    <h2 class="text-lg font-bold mb-4 text-blue-800 border-b pb-2">SUBMISSION DETAILS</h2>
    <div class="grid grid-cols-2 gap-y-2">
      <div class="font-semibold">PROJECT TITLE</div>
      <div>{{ concept.public_title || '—' }}</div>

      <div class="font-semibold">PROGRAM TITLE</div>
      <div>{{ concept.program?.public_title || '-None-' }}</div>

      <div class="font-semibold">PROPOSAL CODE</div>
      <div>{{ concept.proposal_code || '—' }}</div>

      <div class="font-semibold">IMPLEMENTING AGENCY</div>
      <div>{{ concept.user?.user_data?.institution?.title || '—' }}</div>

      <div class="font-semibold">CALL FOR PROPOSAL REFERENCE</div>
      <div>{{ concept.call_proposal?.title || '—' }}</div>

      <div class="font-semibold">PROJECT LEADER</div>
      <div>
        {{ concept.user?.user_data?.last_name }}, {{ concept.user?.user_data?.first_name }}
      </div>

      <div class="font-semibold">PROJECT MANAGER</div>
      <div>
        <span v-if="concept.project_manager_email">
          <a :href="`mailto:${concept.project_manager_email}`" class="text-blue-600 hover:underline">
            <font-awesome-icon icon="envelope" class="mr-1" />
          </a>
        </span>
        <span v-else>—</span>
      </div>

      <div class="font-semibold">DATE SUBMITTED</div>
      <div>{{ concept.date_submitted || '—' }}</div>

      <div class="font-semibold">LAST UPDATE</div>
      <div>{{ concept.updated_at || '—' }}</div>

      <div class="font-semibold">CURRENT STATUS</div>
      <div>
        <span
          :class="{
            'bg-red-200 text-red-800': concept.status?.title === 'Disapproved',
            'bg-green-200 text-green-800': concept.status?.title === 'Approved',
            'bg-yellow-100 text-yellow-800': concept.status?.title === 'Received',
          }"
          class="px-2 py-1 rounded text-xs"
        >
          {{ concept.status?.title || '—' }}<span v-if="concept.status_updated_at">, since {{ concept.status_updated_at }}</span>
        </span>
      </div>

      <div class="font-semibold">REMARKS</div>
      <div>{{ concept.remarks || '—' }}</div>
    </div>
  </div><br /><br />
    <div class="max-w-6xl mx-auto -mt-6 mb-10 px-84 flex justify-end gap-4">
      <Exportbutton @click="exportToPDF">Export PDF</Exportbutton>
      <ForwardProposalButton v-if="canForwardToCouncil" @click="forwardSelectedProposals">Forward to Council</ForwardProposalButton>
    </div>
<!-- Navigation Tiles -->
  <div v-if="!isExporting" :class="['mt-6 grid border border-black divide-x text-center text-blue-700 font-semibold text-sm', currentUserRoleId === 2 ? 'grid-cols-2' : 'grid-cols-3']">   
   <div v-if="currentUserRoleId !== 2" class="py-2 hover:bg-gray-100 cursor-pointer"  @click="!isExporting && $el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
      <font-awesome-icon icon="thumbtack" class="mr-1 text-xs" />ACTIONS
    </div>

    <div class="py-2 hover:bg-gray-100 cursor-pointer" @click="document.getElementById('printable-concept')?.scrollIntoView({ behavior: 'smooth' })">
      <font-awesome-icon icon="file-alt" class="mr-1 text-xs" /> DETAILS
    </div>

    <div class="py-2 hover:bg-gray-100 cursor-pointer" @click="document.getElementById('budget-section')?.scrollIntoView({ behavior: 'smooth' })">
      <font-awesome-icon icon="th-list" class="mr-1 text-xs" />LINE-ITEM BUDGET
    </div>
  </div>


  <div v-if="isExporting">
    <!-- PROGRAM TYPE (2, 4, 6, 7) -->
    <div id="printable-concept" v-if="[2, 4, 6, 7].includes(concept.proposal_type)">
      <div class="text-md text-black space-y-10" :class="{ 'max-w-6xl mx-auto mt-10 p-8 border rounded shadow': !isExporting }">
        <!-- Export-only message -->
        <div v-if="isExporting" class="mb-6 text-sm leading-relaxed text-justify px-6">
          <br /><br />
          <h2 class="text-center font-bold text-lg uppercase">PROJECT CONCEPT PROPOSAL</h2>
          <p class="italic text-center mb-4">(To be accomplished by the researcher)</p>
          <p><br />Dear Proponent:<br /><br />
            Thank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form...<br /><br />
            Sincerely,<br /><strong>DOST</strong></p>
        </div>
              <!-- I. Concept Proposal Summary -->
          <div>
            <h2 class="font-bold text-lg mb-2">I. CONCEPT PROJECT PROPOSAL SUMMARY INFORMATION</h2>
            <table class="table-auto w-full border border-black">
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2 w-1/3">1. Project Title</td>
                <td class="p-2">{{ concept.public_title }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">2. Project Duration <span class="italic">(in months)</span></td>
                <td class="p-2">{{ concept.target_start_date.slice(0, 10) }} to {{ concept.target_completion_date.slice(0, 10) }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">3. Estimated Budgetary Requirement</td>
                <td class="p-2"> {{ totalEstimatedBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">
                      4. Principal Research Question to be Addressed <span class="italic">(maximum of 100 words)</span>
                </td>
                <td class="p-2" v-html="concept.descriptive_summary"></td>
              </tr>
            </table>
          </div>
              <!-- II. Project Leader Profile -->
          <div>
            <h2 class="font-bold text-lg mb-2">II. PROJECT LEADER PROFILE</h2>
            <table class="table-auto w-full border border-black">
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2 w-1/5">1) Name</td>
                <td class="p-2">{{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">2) Position</td>
                <td class="p-2">{{ concept.user?.user_data?.designation }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">3) Organization</td>
                <td class="p-2">{{ concept.user?.user_data?.institution?.title }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">4) Department / Division</td>
                <td class="p-2">{{ concept.user_department }}</td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">5) Contact Details</td>
                <td class="p-2">{{ concept.user?.email }}</td>
              </tr>
            </table>
              <!-- Ongoing Projects -->
            <div class="mt-8">
                <div class="font-bold text-[16px] mb-2">
                    6) Other Ongoing Projects Being Handled by the Project Leader:
                    <span class="font-normal">{{ userInfo.userProjects.length }} Projects </span>
                </div>

                <table class="table-auto w-full border border-black text-sm">
                    <thead class="bg-gray-100">
                    <tr>
                        <th class="border border-black p-2 text-left">Title of the Project</th>
                        <th class="border border-black p-2 text-left">Funding Agency</th>
                        <th class="border border-black p-2 text-left">Involvement in the Project</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-if="userInfo.userProjects.length === 0">
                        <td colspan="3" class="border border-black p-2 text-center">No ongoing projects found</td>
                    </tr>
                    <tr v-for="(proj, index) in userInfo.userProjects" :key="index">
                        <td class="border border-black p-2">{{ proj.title }}</td>
                        <td class="border border-black p-2">{{ proj.funding_agency?.title ?? '—' }}</td>
                        <td class="border border-black p-2">{{ proj.proponent_role?.title ?? '—' }}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
          </div>
              <!-- III. Project Profile -->
          <div>
            <h2 class="font-bold text-lg mb-2">III. PROJECT PROFILE</h2>
            <table class="table-auto w-full border border-black">
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2 w-1/3">1. Cooperating Agency/ies (indicate role/responsibility of cooperating agency)</td>
                <td class="p-2">{{ concept.cooperating_agency?.title }}<br />
                    <small class="italic text-gray-600">Role: ({{ concept.user_role_responsibility }})</small>
                </td>
              </tr>
              <tr class="border border-black">
                <td class="font-bold border-r border-black p-2">2. Site(s) of Implementation</td>
                <td class="p-2">
                  <span v-if="concept.site_of_implementations && concept.site_of_implementations.length">
                    <strong>Base Station:</strong>
                    {{
                      [
                        getBarangayName(concept.site_of_implementations[0].barangay_id),
                        getMunicipalityName(concept.site_of_implementations[0].municipality_id),
                        getProvinceName(concept.site_of_implementations[0].province_id),
                        getRegionName(concept.site_of_implementations[0].region_id),
                        getCountryName(concept.site_of_implementations[0].country_id)
                      ].filter(Boolean).join(', ')
                    }}
                    <br />
                    <strong>Other implementation site(s):</strong>
                    <ul v-if="concept.site_of_implementations.length > 1" class="list-disc ml-6">
                      <li
                        v-for="(site, index) in concept.site_of_implementations.slice(1)"
                        :key="site.site_id"
                      >
                        {{
                          [
                            getBarangayName(site.barangay_id),
                            getMunicipalityName(site.municipality_id),
                            getProvinceName(site.province_id),
                            getRegionName(site.region_id),
                            getCountryName(site.country_id)
                          ].filter(Boolean).join(', ')
                        }}
                      </li>
                    </ul>
                    <span v-else>None</span>
                  </span>
                  <span v-else>Base Station: —<br />Other implementation site(s): —</span>
                </td>
              </tr>
              <tr>
                <td class="font-bold border border-black p-2" rowspan="5">3. R&D Program</td>
                <td class="border border-black text-center font-bold p-2"> </td>    
                <th class="border border-black text-center p-2">Basic</th>
                <th class="border border-black text-center p-2">Applied</th>
              </tr>

                      <!-- Subtopic rows -->
              <tr v-for="(label, type) in {
                    1: 'a) Agriculture, Aquatic and Natural Resources',
                    2: 'b) Health',
                    3: 'c) Industry, Energy and Emerging Technology',
                    4: 'd) Disaster Risk Reduction and Climate Change Adaptation'
                }"
                :key="type">
                <td class="border border-black p-2">{{ label }}</td>
                <td class="border border-black text-center">
                    <input type="checkbox" disabled :checked="+concept.program_type === +type && +concept.program_id === 1"/>
                </td>
                <td class="border border-black text-center">
                    <input type="checkbox" disabled :checked="+concept.program_type === +type && +concept.program_id === 2"/>
                </td>
              </tr>
                  </table>
                  <!-- DOST Pillars & Thematic Areas -->
            <div class="grid grid-cols-2 gap-6 mt-4 text-sm">
                <!-- DOST Pillars Pursued -->
                <div>
                <h3 class="font-bold mb-1">4. DOST Pillars Pursued <span class="italic text-xs">(Check all that apply)</span></h3>
                <ul>
                    <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('1')" /> Human Wellbeing</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('2')" /> Wealth Creation</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('3')" /> Wealth Protection</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('sust4ainability')" /> Sustainability</label></li>
                </ul>
                </div>

                <!-- DOST Thematic Areas -->
                <div>
                <h3 class="font-bold mb-1">5. DOST Thematic Areas Covered <span class="italic text-xs">(Check all that apply)</span></h3>
                <ul>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('1')" /> Learning, Education, and Culture</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('2')" /> Health and Wellbeing</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('3')" /> Food and Agriculture</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('4')" /> Industrial Solutions and Competitiveness Development</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('5')" /> Transport and Mobility</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('6')" /> Energy and Utilities System</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('7')" /> Environment & Natural Resources</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('8')" /> Climate, Disaster Resilience, and Human Security</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('9')" /> Governance</label></li>
                    <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Others')" /> Others (please specify)</label></li>
                </ul>
                </div>
            </div>

            <!-- Project Summary -->
            <div class="mt-4">
                <h3 class="font-bold text-sm mb-1">(6) Project Summary</h3>
                <p class="italic text-xs mb-2">
                (Please briefly describe your proposed research project... max of 1,500 words.)
                </p>
                <div class="border border-gray-400 p-4 text-sm" v-html="concept.overall_summary"></div>
            </div>
          </div>
                  <!-- Submitted By (Only in Export) -->
          <div v-if="isExporting" class="mt-8">
            <h3 class="font-bold text-sm mb-1">(7) SUBMITTED BY (Project Leader)</h3>
            <table class="table-auto w-full border border-black text-sm">
              <tr class="border border-black">
                <td class="border border-black p-2 w-1/4">Signature</td>
                <td class="border border-black p-2 h-16"></td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Printed Name</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Designation/Title</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.designation }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Date</td>
                <td class="border border-black p-2">{{ new Date().toLocaleDateString('en-PH') }}</td>
              </tr>
            </table>
            <p class="italic text-xs mt-2">
              <strong>Note:</strong> If the project is part of a program... Use A4 size paper, Arial typeface 10 points.
            </p>
          </div>
      </div>
    </div><br /><br />
    <div id="printable-concept">
      <div class="text-md text-black space-y-10" :class="{ 'max-w-6xl mx-auto mt-10 p-8 border rounded shadow': !isExporting }">
        <!-- Export-only message -->
        <div v-if="isExporting" class="mb-6 text-sm leading-relaxed text-justify px-6">
          <br /><br />
            <p class="font-semibold text-center mb-1">DOST Form __</p>
            <h2 class="text-center font-bold text-lg uppercase leading-tight">PROGRAM CONCEPT PROPOSAL</h2>
            <p class="text-center text-sm leading-tight">(For the Whole Program)</p>
            <p class="text-center text-sm leading-tight">(To be accomplished by the researcher)</p>

          <p>
            <br />
            Dear Proponent:<br /><br />
            Thank you for applying to the DOST-GIA Program. We value your proposal and your time for accomplishing the form and answering the following questions which will possibly take you at least half an hour. Approved projects are the government's investments on you and your institution. Your answers are very important to us as they may indicate your potential contributions to these public investments in research and development. We wish you all the best.
            <br /><br />
            Sincerely,<br />
            <strong>DOST</strong>
          </p>
        </div>

        <!-- I. CONCEPT PROGRAM PROPOSAL SUMMARY INFORMATION -->
        <div>
          <h2 class="font-bold text-lg mb-2">I. CONCEPT PROGRAM PROPOSAL SUMMARY INFORMATION</h2>
          <table class="table-auto w-full border border-black">
            <tr class="border border-black">
              <td class="font-bold border border-black p-2 w-1/3">1. Full Program Title</td>
              <td class="border border-black p-2">{{ concept.public_title }}</td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">2. Program Duration <span class="italic">(in months)</span></td>
              <td class="border border-black p-2">
                {{ concept.target_start_date.slice(0, 10) }} to {{ concept.target_completion_date.slice(0, 10) }}
              </td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">3. Estimated Program Amount to be Requested</td>
              <td class="border border-black p-2">
                {{ totalComponentBudget.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}
              </td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">
                4. Principal Research Question to be Addressed by the Program
                <span class="italic">(100 words only)</span>
              </td>
              <td class="border border-black p-2" v-html="concept.prqa_byProgram"></td>
            </tr>
            <tr class="border border-black">
              <td class="font-bold border border-black p-2">5. Program Leader</td>
              <td class="border border-black p-2">
                {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
              </td>
            </tr>
          </table>
        </div> <br /><br /><br /><br />
        <!-- II. PROGRAM PROPOSAL -->
        <div>
          <h2 class="font-bold text-lg mb-2">II. PROGRAM PROPOSAL</h2>
          <table class="table-auto w-full border border-black text-sm">
            <thead>
              <tr class="bg-gray-100">
                <th class="border border-black p-2 w-1/2 text-left">1. Title of Component Projects</th>
                <th class="border border-black p-2 text-left">2. Project Leader / Designation and Institutions</th>
                <th class="border border-black p-2 text-left">3. Estimated Amount to be Requested</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(proj, index) in componentProjects" :key="index">
                <td class="border p-2 italic">
                  Project {{ index + 1 }}:
                  <Link :href="`/concept/view/${proj.concept_id}`" class="text-blue-600 hover:underline">
                    {{ proj.title }}
                  </Link>
                </td>
                <td class="border p-2">
                  {{ proj.leader }}<br />
                  {{ proj.designation }}<br />
                  {{ proj.institution }}
                </td>
                <td class="border p-2 text-right">₱{{ Number(proj.amount).toLocaleString() }}</td>
              </tr>
              <tr v-if="componentProjects?.length === 0">
                <td colspan="3" class="border border-black p-2 text-center text-gray-500 italic">
                  No component projects available.
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Program Summary -->
          <div class="mt-6 border border-black">
            <div class="font-bold p-2 border-b border-black">4. PROGRAM SUMMARY</div>
            <div class="p-4 text-justify leading-relaxed" v-html="concept.overall_summary"></div>
          </div>

          <div v-if="isExporting" class="mt-8">
            <h3 class="font-bold text-sm mb-1">(7) SUBMITTED BY (Program Leader)</h3>
            <table class="table-auto w-full border border-black text-sm">
              <tr class="border border-black">
                <td class="border border-black p-2 w-1/4">Signature</td>
                <td class="border border-black p-2 h-16"></td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Printed Name</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.first_name }} {{ concept.user?.user_data?.last_name }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Designation/Title</td>
                <td class="border border-black p-2">
                  {{ concept.user?.user_data?.designation }}
                </td>
              </tr>
              <tr class="border border-black">
                <td class="border border-black p-2">Date</td>
                <td class="border border-black p-2">{{ new Date().toLocaleDateString('en-PH') }}</td>
              </tr>
            </table>
            <p class="italic text-xs mt-2">
              <strong>Note:</strong> Use A4 size paper, Arial typeface 10 points.
            </p>
          </div>

        </div>
      </div>
    </div><br /><br />
  </div>
  </template>
