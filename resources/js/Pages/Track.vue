<script setup>
import { ref } from 'vue';
import axios from 'axios';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head } from '@inertiajs/vue3';

// Form data
const proposal_code = ref('');
const submission = ref(null);
const errorMessage = ref(null);
const loading = ref(false);

  // Function to fetch submission statuses
  const submitForm = async () => {
    loading.value = true;
    errorMessage.value = null;
    submission.value = null;

    try {
      const response = await axios.post('/getSubmissionStatuses', {
        proposal_code: proposal_code.value
      }, {
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        }
      });

      submission.value = response.data;
      await refreshCsrfToken();
    } catch (error) {
      console.log(error);
      errorMessage.value = error.response?.data?.message || 'An error occurred';
    } finally {
      loading.value = false;
    }
  };

  const refreshCsrfToken = async () => {
    try {
        const response = await axios.get('/sanctum/csrf-cookie'); // Laravel refreshes CSRF token
        console.log("CSRF token refreshed", response);
    } catch (error) {
        console.error("Failed to refresh CSRF token", error);
    }
  };
</script>

<template>
  <GuestLayout>
    <Head title="Track Submission Status" />

    <div class="container mx-auto p-6">
      <div class="mb-6">
        <h3 class="text-2xl font-bold text-gray-700">Track Submission Status</h3>
        <hr class="border-t border-gray-300 my-4" />
      </div>

      <div class="bg-blue-100 border-l-4 border-yellow-500 text-blue-700 p-4 mb-6 rounded">
        <p class="text-lg font-semibold">
          Note: Your Tracking ID was sent to your registered email upon acknowledging receipt of your proposal.
        </p>
      </div>

      <form @submit.prevent="submitForm" class="bg-white p-6 shadow-md rounded-lg">
        <fieldset>
          <legend class="text-lg font-semibold">Submission Details</legend>

          <div class="mb-4">
            <label for="proposal_code" class="block text-sm font-medium text-gray-700">Tracking Number</label>
            <input
              id="proposal_code"
              v-model="proposal_code"
              type="text"
              class="mt-1 block w-full p-2 border rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            />
          </div>
        </fieldset>

        <div class="flex justify-end">
          <button
            type="submit"
            class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 focus:ring focus:ring-indigo-300"
            :disabled="loading"
          >
            {{ loading ? 'Searching...' : 'Search' }}
          </button>
        </div>
      </form>

      <div v-if="errorMessage" class="text-red-600 mt-4">
        <p>{{ errorMessage }}</p>
      </div>

      <!-- Display Submission Data -->
      <div v-if="submission" class="mt-8">
        <!-- Submission Details -->
        <div class="bg-gray-100 p-4 rounded shadow-md">
          <h4 class="text-lg font-semibold">Tracking ID: <span class="text-indigo-600">{{ submission.proposal_code }}</span></h4>
        </div>

        <div class="bg-white p-4 mt-4 rounded shadow-md">
          <h4 class="text-lg font-semibold">Current Status</h4>
          <div class="flex items-center">
            <span
              class="px-3 py-1 rounded"
              :style="{ backgroundColor: submission.legend || '#ccc' }"
            >
              {{ submission.status || 'N/A' }}
            </span>
            <p class="ml-4 text-sm text-gray-500">
              Last updated: {{ new Date(submission.date_status_modified).toLocaleString() }}
            </p>
          </div>
        </div>

        <!-- Status History Table -->
        <div class="mt-6">
          <table class="w-full bg-white border-collapse shadow-md rounded-lg">
            <thead>
              <tr class="bg-gray-100">
                <th class="border p-3 w-1/3 text-left">Transition</th>
                <th class="border p-3 text-left">Date Posted</th>
                <th class="border p-3 w-1/3 text-left">Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="status in submission.statuses" :key="status.status">
                <td class="border p-3">
                  {{ status.transition || status.agency_status_name || 'N/A' }}
                </td>
                <td class="border p-3">
                  {{ new Date(status.date_created).toLocaleString() }}
                </td>
                <td class="border p-3">
                  <span class="px-3 py-1 rounded" :style="{ backgroundColor: status.legend || '#ccc' }">
                    {{ status.status }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </GuestLayout>
</template>
