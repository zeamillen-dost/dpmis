<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()

// receive props from the controller
const props = defineProps({
  user: Object
})

const userDetails = ref(props.user)

const backUrl = computed(() => {
  const params = new URLSearchParams(window.location.search)
  return decodeURIComponent(params.get('back') || '/admin/users-management')
})

const exitLabel = computed(() => {
  return backUrl.value.includes('proponent-activation-accounts')
    ? '← Exit to Proponent Activation Accounts'
    : '← Exit to User Management'
})

// ✅ auth user from inertia page props
const authUser = computed(() => page.props?.auth?.user || {})

const isAdminOrPower = computed(() => {
  const roles = authUser.value?.roles || []
  return roles.some(r => Number(r.role_id) === 1 || Number(r.role_id) === 3)
})

// ✅ status helpers
const isBlocked = computed(() => Number(userDetails.value?.block || 0) === 1)
const isVerified = computed(() => !!userDetails.value?.email_verified_at)

/**
 * ✅ REQUIRED STATUS RULES:
 * 1) if email is NOT verified => "Waiting for email verification"
 * 2) if email verified AND still blocked => "Waiting for activation"
 * 3) if email verified AND NOT blocked => "Active" (button removed)
 */
const statusText = computed(() => {
  if (!isVerified.value) return 'Waiting for email verification'
  if (isBlocked.value) return 'Waiting for activation'
  return 'Active'
})

const statusClass = computed(() => {
  if (!isVerified.value) return 'bg-yellow-100 text-yellow-700 border-yellow-200'
  if (isBlocked.value) return 'bg-orange-100 text-orange-700 border-orange-200'
  return 'bg-green-100 text-green-700 border-green-200'
})

/**
 * ✅ BUTTON RULES (based on your last requirements):
 * - If email verified AND already active (not blocked) => remove the button
 * - If email verified BUT still blocked => show button (admin only)
 * - If email NOT verified => do NOT allow activation (button disabled if shown)
 *
 * We will SHOW the button only when the account is blocked.
 * It will be DISABLED when email is not verified.
 */
const showActivateBtn = computed(() => isAdminOrPower.value && isBlocked.value)

const activating = ref(false)
const activateDisabled = computed(() => activating.value || !isVerified.value)

const activateBtnLabel = computed(() => {
  // optional label change for clarity
  if (!isVerified.value) return 'Waiting for email verification'
  return 'Ready to Activate'
})

const activateUser = async () => {
  // guard (same as disabled rule)
  if (!isVerified.value) return

  if (!confirm('Activate / enable this user now?')) return

  activating.value = true
  try {
    // ✅ use your existing route
    const response = await axios.post(`/admin/users/${userDetails.value.id}/toggle-block`)

    // ✅ update local UI immediately
    userDetails.value.block = response.data.block

    alert('User activated / enabled successfully!')
  } catch (error) {
    console.error('Activation failed:', error)
    alert('Activation failed. Please check console/logs.')
  } finally {
    activating.value = false
  }
}

// helper values (optional)
const titleOptions = {
  1: 'Mr.',
  2: 'Dr.',
  3: 'Ms.',
  4: 'Mrs.',
  20: 'Ar.',
  13: 'Dean',
  6: 'Director',
  7: 'Engr.',
  12: 'President',
  11: 'Prof.',
}

const profileImageUrl = computed(() => {
  const userId = userDetails.value?.id || null
  const filename = userDetails.value?.user_data?.image || null

  if (!userId || !filename) return '/images/default-avatar.png'

  return route('profile.image', { user: userId })
})
</script>

<template>
  <section class="w-full px-6 py-4 mx-auto max-w-screen-2xl bg-blue-50">
    <!-- Top Buttons -->
    <div class="w-full flex justify-end gap-2 mb-4">
      <!-- ✅ Activate button (ONLY when blocked; disabled if not verified) -->
      <button
        v-if="showActivateBtn"
        @click="activateUser"
        :disabled="activateDisabled"
        :title="!isVerified ? 'Waiting for email verification' : 'Ready to activate / enable user'"
        :class="[
          'px-3 py-2 rounded transition text-sm disabled:opacity-60 disabled:cursor-not-allowed',
          activateDisabled ? 'bg-gray-300 text-gray-600' : 'bg-green-600 text-white hover:bg-green-700'
        ]"
      >
        {{ activating ? 'Activating...' : activateBtnLabel }}
      </button>

      <!-- Exit -->
      <button
        @click="router.visit(backUrl)"
        class="px-2 py-2 bg-red-300 text-gray-800 rounded hover:bg-gray-400 transition"
      >
        {{ exitLabel }}
      </button>
    </div>

    <div>
      <div class="space-y-8">
        <div class="mt-6 flex flex-col items-center text-center text-sm font-semibold text-gray-700">
          <img :src="profileImageUrl" alt="Profile Picture" class="w-32 h-32 object-cover rounded-full border mb-4"/>

          <div>
            DOST Researcher ID: {{ userDetails.user_data?.dost_researcher_id }}<br />
            Date of Registration:
            {{ new Date(userDetails.created_at).toLocaleString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) }}
          </div>

          <!-- ✅ Status badge -->
          <div class="mt-3 inline-flex items-center px-3 py-1 rounded-full border text-xs font-bold" :class="statusClass">
            {{ statusText }}
          </div>
        </div>

        <!-- Basic Personal Information -->
        <section class="border">
          <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800">Basic Personal Information</div>
          <table class="w-full table-fixed text-sm border-t border-gray-300">
            <tbody>
              <tr>
                <td class="px-4 py-2 font-semibold w-1/2">Title</td>
                <td class="px-4 py-2">{{ titleOptions[userDetails.user_data?.title_id] || 'N/A' }}</td>
              </tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Name</td><td class="px-4 py-2">{{ userDetails.name }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Sex</td><td class="px-4 py-2">{{ userDetails.user_data?.gender === 1 ? 'Male' : 'Female' }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Email</td><td class="px-4 py-2">{{ userDetails.email }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Telephone number (landline)</td><td class="px-4 py-2">{{ userDetails.user_data?.landline || '—' }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Mobile number (+63)</td><td class="px-4 py-2">{{ userDetails.user_data?.mobile }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">NRCP Member</td><td class="px-4 py-2">{{ userDetails.user_data?.nrcp_member == 0 ? 'Yes' : 'No' }}</td></tr>
            </tbody>
          </table>
        </section>

        <!-- Affiliation -->
        <section class="border">
          <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800">Affiliation</div>
          <table class="w-full table-fixed text-sm border-t border-gray-300">
            <tbody>
              <tr>
                <td class="px-4 py-2 font-semibold w-1/2">Primary Institution</td>
                <td class="px-4 py-2">
                  {{
                    userDetails.user_data?.institution_id == 4386
                      ? `Other Agency - ${userDetails.user_data?.institution_other || '—'}`
                      : (userDetails.user_data?.institution?.title || '—')
                  }}
                </td>
              </tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Address</td><td class="px-4 py-2">{{ userDetails.user_data?.address }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Designation</td><td class="px-4 py-2">{{ userDetails.user_data?.designation }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Employment Status</td><td class="px-4 py-2">{{ userDetails.user_data?.employment_status }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Area of Assignment</td><td class="px-4 py-2">{{ userDetails.user_data?.area_assignment_ids?.map(a => a.title).join(', ') || '—' }}</td></tr>
              <tr><td class="px-4 py-2 font-semibold w-1/2">Expertise/Specialization</td><td class="px-4 py-2">{{ userDetails.user_data?.expertise }}</td></tr>
            </tbody>
          </table>
        </section>

        <!-- Educational Background -->
        <section class="border">
          <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800">Educational Background</div>
          <table class="w-full table-fixed text-sm border-t border-gray-300">
            <thead class="bg-gray-100 font-semibold">
              <tr>
                <th class="px-4 py-2 w-64 text-left">Level</th>
                <th class="px-4 py-2 text-left">Name of School</th>
                <th class="px-4 py-2 text-left">Degree/Course</th>
                <th class="px-4 py-2 text-left">Year Graduated</th>
                <th class="px-4 py-2 text-left">Academic Honor(s)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(edu, i) in userDetails.user_educations" :key="i">
                <td class="px-4 py-2 w-64">{{ edu.level }}</td>
                <td class="px-4 py-2">{{ edu.school }}</td>
                <td class="px-4 py-2">{{ edu.degree }}</td>
                <td class="px-4 py-2">{{ edu.year_graduated }}</td>
                <td class="px-4 py-2">{{ edu.awards || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </section>

        <!-- Projects -->
        <section class="border">
          <div class="bg-blue-200 px-4 py-2 font-bold text-sm text-gray-800">Programs/Projects involved</div>
          <table class="w-full text-sm border-t border-gray-300">
            <thead class="bg-gray-100 font-semibold">
              <tr>
                <th class="px-4 py-2">Program/Project Title</th>
                <th class="px-4 py-2">Implementation Period</th>
                <th class="px-4 py-2">Funding Agency</th>
                <th class="px-4 py-2">Project Status</th>
                <th class="px-4 py-2">Role</th>
                <th class="px-4 py-2">Reference/Link of Publication</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(proj, i) in userDetails.user_projects" :key="proj.usr_project_id">
                <td class="px-4 py-2">{{ proj.title }}</td>
                <td class="px-4 py-2">{{ proj.start_date }} - {{ proj.end_date }}</td>
                <td class="px-4 py-2">{{ proj.funding_agency?.title || proj.other_funding_agency }}</td>
                <td class="px-4 py-2">{{ proj.project_status === 22 ? 'Completed' : 'Ongoing' }}</td>
                <td class="px-4 py-2">{{ proj.proponent_role?.title  || '—' }}</td>
                <td class="px-4 py-2">{{ proj.reference || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </section>

      </div>
    </div>
  </section>
</template>