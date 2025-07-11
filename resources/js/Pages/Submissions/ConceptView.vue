<script setup>
import { computed } from 'vue'
import { usePage, Link } from '@inertiajs/vue3'
import ForwardProposalButton from '@/Components/ForwardProposalButton.vue'

const page = usePage();

const concept = computed(() => page.props.concept);
const userInfo = computed(() => page.props.userInfo);
const componentProjects = computed(() => page.props.componentProjects);
</script>


<template>
    <div v-if="[2, 4, 6, 7].includes(concept.proposal_type)">
        <div class="max-w-6xl mx-auto mt-10 p-8 border rounded shadow text-sm text-black space-y-10">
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
                <td class="p-2">
                    {{ Number(concept.estimated_budgetary).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}
                </td>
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
                        <tr
                            v-for="(proj, index) in userInfo.userProjects"
                            :key="index"
                        >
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
                        <td class="p-2">
                            {{ concept.cooperating_agency?.title }}<br />
                            <small class="italic text-gray-600">({{ concept.user_role_responsibility }})</small>
                        </td>
                    </tr>
                    <tr class="border border-black">
                        <td class="font-bold border-r border-black p-2">2. Site(s) of Implementation</td>
                        <td class="p-2">
                            Base Station: {{ concept.site_of_implementation_id }}<br />
                            Other implementation sites: —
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
                        :key="type"
                    >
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
                <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('health')" /> Human Wellbeing</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('wealth')" /> Wealth Creation</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('protection')" /> Wealth Protection</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pillars_id?.includes('sustainability')" /> Sustainability</label></li>
            </ul>
            </div>

            <!-- DOST Thematic Areas -->
            <div>
            <h3 class="font-bold mb-1">5. DOST Thematic Areas Covered <span class="italic text-xs">(Check all that apply)</span></h3>
            <ul>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Learning')" /> Learning, Education, and Culture</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Health')" /> Health and Wellbeing</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Food')" /> Food and Agriculture</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Industrial')" /> Industrial Solutions and Competitiveness Development</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Transport')" /> Transport and Mobility</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Energy')" /> Energy and Utilities System</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Environment')" /> Environment & Natural Resources</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Climate')" /> Climate, Disaster Resilience, and Human Security</label></li>
                <li><label><input type="checkbox" disabled :checked="concept.pareas_id?.includes('Governance')" /> Governance</label></li>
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



            <div class="bg-yellow-100 px-6 py-4 flex justify-end gap-3 border-t">
            <!-- <button class="bg-green-500 hover:bg-green-600 text-white text-sm font-semibold py-2 px-5 rounded shadow flex items-center gap-2">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                <path d="M2 10a8 8 0 1116 0 8 8 0 01-16 0zm4-1h8v2H6V9z" />
                </svg>
                UPDATE
            </button> -->
            <ForwardProposalButton @click="forwardSelectedProposals">Forward to Council </ForwardProposalButton>
            </div>
        </div>
    </div>
     <div v-if="[1, 3, 5].includes(concept.proposal_type)" class="text-sm text-black space-y-10 max-w-6xl mx-auto mt-10 p-8 border rounded shadow">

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
            {{ Number(concept.estimated_budgetary).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' }) }}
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
    </div>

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
                <td colspan="3" class="border border-black p-2 text-center text-gray-500 italic">No component projects available.</td>
            </tr>
        </tbody>
      </table>

      <!-- Program Summary -->
      <div class="mt-6 border border-black">
        <div class="font-bold p-2 border-b border-black">4. PROGRAM SUMMARY</div>
        <div class="p-4 text-justify leading-relaxed" v-html="concept.overall_summary"></div>
      </div>
    </div>
  </div>
</template>
