<script setup>
import { ref, watch } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'

const props = defineProps({
  show: Boolean,
  questions: Array,
  conceptId: Number,
  userId: [String, Number],
  authUser: Object,
  authUserData: Object,
   submissionId: [String, Number], 
})

const emit = defineEmits(['close'])

const userInfo = ref({
  user_id: null,
  name: '',
  sex: '',
  age: '',
  organization: '',
});

const discoverySource = ref('')
const improvementSuggestion = ref('')

function normalizeSex(val) {
  if (val === null || val === undefined || val === '') return ''
  const s = String(val).toLowerCase().trim()

  if (s === '1' || s === 'male' || s === 'm') return 'Male'
  if (s === '0' || s === 'female' || s === 'f') return 'Female'

  return val // keep original if already like "Male"/"Female"
}

const fetchUserInfo = async () => {
  try {
    // FULLBLOWN: no concept
    if (!props.conceptId) {
      const { data } = await axios.get('/csf/user')
      if (data?.ok) {
        userInfo.value.user_id = data.user_id
        userInfo.value.name = data.name
        userInfo.value.sex = normalizeSex(data.gender ?? '')

        userInfo.value.organization = data.organization ?? ''
      }
      return
    }

    // CONCEPT mode
    const res = await axios.get(`/api/concept/user-info/${props.conceptId}`)
    const data = res.data
    userInfo.value.user_id = data.user_id
    userInfo.value.name = data.name
    userInfo.value.sex = data.sex ?? ''
    userInfo.value.organization =
      typeof data.organization === 'object'
        ? JSON.stringify(data.organization)
        : (data.organization || '')
  } catch (e) {
    console.error('Failed to load user info:', e)
  }
}




watch(
  () => [props.show, props.conceptId, props.userId],
  ([show]) => {
    if (show) fetchUserInfo()   // ✅ call every time modal opens
  },
  { immediate: true }
)


async function submitFeedback() {
  if (!userInfo.value.age) {
    Swal.fire({
      icon: 'warning',
      title: 'Missing Information',
      text: 'Please enter your age.',
    })
    return
  }

  if (!discoverySource.value.trim()) {
    Swal.fire({
      icon: 'warning',
      title: 'Missing Information',
      text: 'Please select how you learned about DPMIS.',
    })
    return
  }

  if (userInfo.value.age <= 0 || userInfo.value.age > 90) {
    Swal.fire({
      icon: 'warning',
      title: 'Invalid Age',
      text: 'Please enter a valid age.',
    });
    return;
  }

  if (!csfAgreement.value) {
    Swal.fire({
      icon: 'warning',
      title: 'Consent Required',
      text: 'You must agree to the Privacy Notice before submitting.',
    });
    return;
  }

  for (let i = 0; i < props.questions.length; i++) {
    const q = props.questions[i]
    if (!q.response) {
      Swal.fire({
        icon: 'warning',
        title: 'Incomplete Feedback',
        text: `Please provide a rating for question ${i + 1}: "${q.text}"`,
      })
      return
    }
  }
  const finalDiscovery = discoverySource.value === 'Others'
  ? `Others - ${discoveryOther.value.trim()}`
  : discoverySource.value;

// console.log('Submitting Feedback Payload:', {
//   context: 'concept-proposal',
//   concept_id: props.conceptId,
//   submission_id: 0,
//   csfqset_id: 1,
//   feedback: props.questions,
//   user_id: userInfo.value.user_id,
//   date_submitted: new Date(),
//   discovery: finalDiscovery,
//   suggestion: improvementSuggestion.value
// });
  try {
    await axios.post('/api/csf/submit', {
      context: 'concept-proposal',
      concept_id: props.conceptId,
       submission_id: props.submissionId || null,
       user_id: userInfo.value.user_id,
      feedback: props.questions,
      user: userInfo.value,
      discovery: finalDiscovery,
      suggestion: improvementSuggestion.value,
      csfagreement: csfAgreement.value ? 'on' : '',
    })

    await Swal.fire({
      icon: 'success',
      title: 'Proposal Successfully Submitted!',
      confirmButtonText: 'Return to Dashboard',
    })

    emit('close')
    window.location.href = '/dashboard'
  } catch (e) {
    console.warn('CSF save failed:', e)
    Swal.fire({
      icon: 'error',
      title: 'Submission Failed',
      text: 'An error occurred while saving your feedback. Please try again later.',
    })
  }
}

const csfAgreement = ref(false);
const discoveryOther = ref('');


</script>

<template>
  <div v-if="show" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 w-full max-w-3xl max-h-[95vh] overflow-y-auto">
      <h2 class="text-xl font-bold text-blue-700 text-center mb-2">
        🔊 Client Satisfaction Feedback (CSF) Form
      </h2>

      <p class="text-sm text-red-600 font-semibold mb-4">* Required</p>

      <div class="mb-6">
        <label class="block text-sm font-bold mb-1">SCOPE:</label>
        <input disabled value="SUBMISSION OF PROJECT PROPOSALS THROUGH THE DPMIS"
               class="w-full border p-2 rounded bg-gray-100 text-sm" />
      </div>

      <!-- Section: Fill in Form -->
      <div class="border p-4 rounded mb-6">
        <h3 class="text-blue-600 text-lg font-semibold mb-4">Fill in form</h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
          <div>
            <label class="text-sm font-medium">Name: <span class="text-red-500">*</span></label>
            <input v-model="userInfo.name" disabled class="w-full border p-2 rounded bg-gray-100" />
          </div>

          <div>
            <label class="text-sm font-medium">Sex: <span class="text-red-500">*</span></label>
            <input v-model="userInfo.sex" disabled class="w-full border p-2 rounded bg-gray-100" />
          </div>

          <div>
            <label class="text-sm font-medium">Age: <span class="text-red-500">*</span></label>
            <input v-model="userInfo.age" type="number" class="w-full border p-2 rounded" required />
          </div>

          <div class="sm:col-span-2">
            <label class="text-sm font-medium">Name of Organization/Affiliation: <span class="text-red-500">*</span></label>
            <input v-model="userInfo.organization" disabled class="w-full border p-2 rounded bg-gray-100" />
          </div>
        </div>
      </div>

      <!-- Feedback Guide -->
      <div class="border p-4 rounded mb-6">
        <h3 class="text-blue-600 text-lg font-semibold mb-2">Feedback</h3>
        <p class="text-sm text-gray-700">
          In order to improve our services, please provide your honest feedback by selecting the appropriate
          ratings on the following items below. Rest assured that all information shall be treated with utmost
          confidentiality.
        </p>
        <p class="mt-2 text-sm font-semibold">
          5 - Very Satisfied &nbsp; 4 - Satisfied &nbsp; 3 - Neutral &nbsp; 2 - Dissatisfied &nbsp; 1 - Very Dissatisfied
        </p>
      </div>

      <!-- Section: Feedback Questions -->
      <div class="border p-4 rounded mb-6">
        <h3 class="text-blue-600 text-lg font-semibold mb-4">Fill in form</h3>

        <div v-for="(question, index) in questions" :key="index" class="mb-6">
          <label class="font-semibold block mb-2">
            {{ index + 1 }}. {{ question.text }} <span class="text-red-500">*</span>
          </label>
          <div class="flex gap-4 mb-2">
            <label v-for="rating in [5, 4, 3, 2, 1]" :key="rating" class="flex items-center gap-1">
              <input type="radio" :name="'question_' + index" :value="rating" v-model="question.response" />
              {{ rating }}
            </label>
          </div>
          <label class="block text-sm font-medium mb-1">Comments:</label>
          <textarea
            v-model="question.comment"
            rows="2"
            class="w-full border p-2 rounded"
            placeholder="Your comment here..."
          ></textarea>
        </div>
        <div class="mb-4">
          <label class="block font-medium mb-1">
            10. How did you learn about this Call Proposal? <span class="text-red-500">*</span>
          </label>

          <select v-model="discoverySource" class="w-full p-2 border rounded bg-white">
            <option value="" disabled selected>Select an option</option>
             <option value="Training">Call Conference</option>
            <option value="Email">Email</option>
            <option value="Office">Office Memo</option>
            <option value="Social">Social Media</option>
            <option value="Colleague">Colleague/Referral</option>
            <option value="DOST">DOST Website</option>
            <option value="Others">Others</option>
          </select>

          <!-- Show only if "Others" is selected -->
          <div v-if="discoverySource === 'Others'" class="mt-2">
            <label class="text-sm font-medium block mb-1">Please specify:</label>
            <textarea
              v-model="discoveryOther"
              rows="2"
              class="w-full p-2 border border-dashed rounded"
              placeholder="Please specify how you learned about DPMIS..."
            ></textarea>
          </div>
        </div>

        <div class="mb-4">
            <label class="block font-medium b-1">
            11. Suggestions for improving DPMIS:
            </label>
            <textarea
            v-model="improvementSuggestion"
            rows="4"
            class="w-full p-2 border rounded"
            placeholder="Share your ideas for improvement here..."
            ></textarea>
        </div>
      </div>

      <!-- Privacy Notice and Consent -->
      <div class="border p-4 rounded mb-6 bg-gray-50">
        <h3 class="text-blue-600 font-semibold mb-2">[Privacy notice and consent]</h3>
        <div class="flex items-start gap-2">
          <input type="checkbox" id="csfAgreement" v-model="csfAgreement" class="mt-1" />
          <label for="csfAgreement" class="text-sm text-gray-700">
            In submitting this form, I agree to my details being used for the purpose of gathering feedback and comments on the project proposal submission through the DPMIS. The information will only be accessed by authorized personnel of DOST. I understand that my data will be held securely and will not be distributed to third parties. I have a right to change or access my information. I understand that when this information is no longer required for this purpose, DOST’s procedures will be followed to dispose my data.
          </label>
        </div>
      </div>
      

      <!-- Footer -->
      <div class="flex justify-end gap-2 mt-4">
        <button @click="$emit('close')" class="px-4 py-2 border rounded text-gray-600">Cancel</button>
        <button @click="submitFeedback" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
          Submit Feedback
        </button>
      </div>
    </div>
  </div>
</template>
