<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'
import { Head } from '@inertiajs/vue3'

const proposal_code = ref('')
const submission = ref(null)
const loading = ref(false)
const errorMessage = ref(null)

const statuses = computed(() => {
  return Array.isArray(submission.value?.statuses)
    ? submission.value.statuses
    : []
})

const canSearch = computed(() => {
  return proposal_code.value.trim() && !loading.value
})

const formatDate = (value) => {
  if (!value) return 'N/A'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return 'N/A'

  return date.toLocaleString('en-PH', {
    year: 'numeric',
    month: 'long',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  })
}

const getReadableTextColor = (hexColor) => {
  if (!hexColor || typeof hexColor !== 'string') return '#1F2937'

  const hex = hexColor.replace('#', '')

  if (!/^[0-9A-Fa-f]{6}$/.test(hex)) return '#1F2937'

  const r = parseInt(hex.substring(0, 2), 16)
  const g = parseInt(hex.substring(2, 4), 16)
  const b = parseInt(hex.substring(4, 6), 16)

  const brightness = (r * 299 + g * 587 + b * 114) / 1000

  return brightness > 160 ? '#1F2937' : '#FFFFFF'
}

const getBadgeStyle = (color) => {
  const backgroundColor = color || '#E5E7EB'

  return {
    backgroundColor,
    color: getReadableTextColor(backgroundColor),
  }
}

const clearForm = () => {
  proposal_code.value = ''
  submission.value = null
  errorMessage.value = null
}

const submitForm = async () => {
  if (!proposal_code.value.trim()) {
    errorMessage.value = 'Please enter your tracking number.'
    return
  }

  loading.value = true
  errorMessage.value = null
  submission.value = null

  try {
    const response = await axios.post('/getSubmissionStatuses', {
      proposal_code: proposal_code.value.trim(),
    })

    submission.value = response.data
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message ||
      'No submission found. Please check your tracking number and try again.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <Head title="Track Submission Status" />

  <div class="min-h-screen bg-slate-50">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
      <!-- Header -->
      <div class="mb-8 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-sm">
          <svg
            class="h-7 w-7"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2z"
            />
          </svg>
        </div>

        <h1 class="text-3xl font-bold text-slate-900">
          Track Submission Status
        </h1>

        <p class="mx-auto mt-2 max-w-2xl text-sm leading-6 text-slate-500">
          Enter your tracking number to view the current status and history of your proposal.
        </p>
      </div>

      <!-- Search Card -->
      <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-5 rounded-2xl bg-indigo-50 px-5 py-4">
          <p class="text-sm font-medium leading-6 text-indigo-800">
            Your Tracking ID was sent to your registered email after your proposal was received.
          </p>
        </div>

        <form @submit.prevent="submitForm">
          <label
            for="proposal_code"
            class="mb-2 block text-sm font-semibold text-slate-700"
          >
            Tracking Number
          </label>

          <div class="flex flex-col gap-3 sm:flex-row">
            <input
              id="proposal_code"
              v-model="proposal_code"
              type="text"
              autocomplete="off"
              placeholder="Enter tracking number"
              class="w-full rounded-2xl border border-slate-300 px-4 py-3 text-sm font-medium text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
            />

            <button
              type="submit"
              :disabled="!canSearch"
              class="rounded-2xl bg-indigo-600 px-7 py-3 text-sm font-bold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
            >
              {{ loading ? 'Searching...' : 'Search' }}
            </button>

            <button
              v-if="proposal_code || submission || errorMessage"
              type="button"
              class="rounded-2xl border border-slate-300 px-6 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-50"
              @click="clearForm"
            >
              Clear
            </button>
          </div>
        </form>

        <div
          v-if="errorMessage"
          class="mt-5 rounded-2xl border border-red-100 bg-red-50 px-5 py-4 text-sm font-medium text-red-700"
        >
          {{ errorMessage }}
        </div>
      </div>

      <!-- Loading -->
      <div
        v-if="loading"
        class="mt-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm"
      >
        <div class="animate-pulse space-y-5">
          <div class="h-5 w-44 rounded bg-slate-200"></div>

          <div class="grid gap-6 lg:grid-cols-[330px_1fr]">
            <div class="h-72 rounded-2xl bg-slate-100"></div>
            <div class="h-72 rounded-2xl bg-slate-100"></div>
          </div>
        </div>
      </div>

      <!-- Result -->
      <div
        v-if="submission && !loading"
        class="mt-6"
      >
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
          <div class="grid lg:grid-cols-[330px_1fr] lg:divide-x lg:divide-slate-200">
            <!-- Left: Current Status -->
            <div class="bg-white p-6 lg:p-8">
              <p class="text-xs font-bold uppercase tracking-wide text-slate-400">
                Current Status
              </p>

              <div class="mt-4">
                <span
                  class="inline-flex rounded-full px-5 py-2 text-sm font-bold"
                  :style="getBadgeStyle(submission.legend)"
                >
                  {{ submission.status || 'N/A' }}
                </span>
              </div>

              <div class="mt-8 space-y-7">
                <div>
                  <p class="text-xs font-bold uppercase tracking-wide text-slate-400">
                    Tracking ID
                  </p>

                  <h2 class="mt-2 break-all text-xl font-bold text-slate-900">
                    {{ submission.proposal_code || 'N/A' }}
                  </h2>
                </div>

                <div>
                  <p class="text-xs font-bold uppercase tracking-wide text-slate-400">
                    Last Updated
                  </p>

                  <p class="mt-2 text-sm font-semibold leading-6 text-slate-800">
                    {{ formatDate(submission.date_status_modified) }}
                  </p>
                </div>
              </div>

              <div class="mt-8 rounded-2xl bg-indigo-50 px-5 py-4">
                <p class="text-sm font-bold text-indigo-900">
                  Keep this tracking number.
                </p>

                <p class="mt-1 text-sm leading-6 text-indigo-700">
                  You can use it again to check future updates.
                </p>
              </div>
            </div>

            <!-- Right: Status History -->
            <div class="bg-white p-6 lg:p-8">
              <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                  <h3 class="text-2xl font-bold text-slate-900">
                    Status History
                  </h3>

                  <p class="mt-2 text-sm text-slate-500">
                    Latest recorded updates for your submission.
                  </p>
                </div>

                <span
                  v-if="statuses.length"
                  class="w-fit rounded-full bg-slate-100 px-4 py-2 text-sm font-bold text-slate-600"
                >
                  {{ statuses.length }} update{{ statuses.length > 1 ? 's' : '' }}
                </span>
              </div>

              <div
                v-if="statuses.length === 0"
                class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center"
              >
                <p class="text-sm font-semibold text-slate-500">
                  No status history available.
                </p>
              </div>

              <div
                v-else
                class="relative space-y-6"
              >
                <div
                  v-for="(status, index) in statuses"
                  :key="index"
                  class="relative flex gap-5"
                >
                  <!-- Timeline Dot + Line -->
                  <div class="relative flex w-8 justify-center">
                    <div
                      v-if="index !== statuses.length - 1"
                      class="absolute top-6 h-full w-px bg-slate-200"
                    ></div>

                    <div class="relative z-10 flex h-7 w-7 items-center justify-center rounded-full bg-white ring-4 ring-slate-100">
                      <div
                        class="h-3 w-3 rounded-full"
                        :style="{ backgroundColor: status.legend || '#CBD5E1' }"
                      ></div>
                    </div>
                  </div>

                  <!-- Timeline Card -->
                  <div class="flex-1 rounded-2xl border border-slate-100 bg-slate-50 px-5 py-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                      <div>
                        <p class="text-base font-bold text-slate-900">
                          {{ status.transition || status.agency_status_name || 'N/A' }}
                        </p>

                        <p class="mt-1 text-sm font-medium text-slate-500">
                          {{ formatDate(status.date_created) }}
                        </p>
                      </div>

                      <span
                        class="inline-flex w-fit rounded-full px-4 py-1.5 text-xs font-bold"
                        :style="getBadgeStyle(status.legend)"
                      >
                        {{ status.status || 'N/A' }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <p class="mt-4 text-center text-sm text-slate-500">
          Please keep your Tracking ID for future status checking.
        </p>
      </div>
    </div>
  </div>
</template>