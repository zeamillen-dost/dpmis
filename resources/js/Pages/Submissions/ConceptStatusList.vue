<script setup>
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const proposals = page.props.proposals || [];
const statusLabel = page.props.statusLabel || 'Status';

console.log('Proposals:', proposals);

</script>

<template>
  <div class="container mx-auto p-6">
    <h3 class="text-2xl font-bold text-gray-700 mb-4">
      Submissions: {{ statusLabel.toUpperCase() }}
    </h3>

    <div v-if="proposals.length > 0" class="overflow-x-auto bg-white rounded shadow">
      <table class="min-w-full table-auto text-sm text-gray-700">
        <thead class="bg-blue-100">
          <tr>
            <th class="px-4 py-2 text-left">Proposal Code</th>
            <th class="px-4 py-2 text-left">Project Title</th>
            <th class="px-4 py-2 text-left">Program Title</th>
            <th class="px-4 py-2 text-left">Implementing Agency</th>
            <th class="px-4 py-2 text-left">Call for Proposal</th>
            <th class="px-4 py-2 text-left">Date Submitted</th>
            <th class="px-4 py-2 text-left">Status</th>
            <th class="px-4 py-2 text-left">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="proposal in proposals" :key="proposal.concept_id" class="hover:bg-gray-50">
            <td class="px-4 py-2">{{ proposal.proposal_code }}</td>
            <td class="px-4 py-2">{{ proposal.public_title }}</td>
            <td class="px-4 py-2">
              {{ proposal.reference_id ? proposal.program?.public_title ?? '-' : '-' }}
            </td>
            <td class="px-4 py-2">{{ proposal.cooperating_agency?.title ?? '-'}}</td>
            <td class="px-4 py-2">{{ proposal.call_proposal?.title ?? '-' }}</td>
            <td class="px-4 py-2">{{ proposal.date_submitted }}</td>
            <td class="px-4 py-2">{{  proposal.status?.title ?? '-' }}</td>
            <td class="px-4 py-2"><a href="#">View</a></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else class="text-center text-gray-500 mt-10">
      No proposals found for this status.
    </div>
  </div>
</template>
