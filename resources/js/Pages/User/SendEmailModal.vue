<script setup>
import { ref } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'


const emit = defineEmits(['close'])
const props = defineProps({
  userEmail: String,
})

const form = ref({
  to: props.userEmail,
  cc: '',
  bcc: '',
  subject: '',
  body: '',
  attachment: null,
  no_reply: false,
})

const handleFile = (e) => {
  form.value.attachment = e.target.files[0]
}

const sendEmail = async () => {
  const payload = new FormData()
  for (const key in form.value) {
    if (form.value[key] !== null) {
      payload.append(key, form.value[key])
    }
  }

  try {
    await axios.post('/admin/send-email', payload)
    Swal.fire({
      icon: 'success',
      title: 'Email Sent!',
      text: 'The email has been successfully sent.',
    })
  } catch (e) {
    console.error(e)
    Swal.fire({
      icon: 'error',
      title: 'Failed to Send Email',
      text: 'There was an error while sending the email.',
    })
  }
}

const close = () => {
   emit('close')
}
</script>

<style scoped>
.input {
  @apply w-full border border-gray-300 rounded px-3 py-2;
}
.btn {
  @apply px-4 py-2 rounded border shadow;
}
.btn-primary {
  @apply bg-blue-600 text-white hover:bg-blue-700;
}
</style>
<template>
  <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-blue-100 rounded-2xl shadow-2xl p-10 w-[700px] min-h-[500px] relative">
      <button @click="close" class="absolute top-2 right-2 text-gray-600 hover:text-black">
        <i class="fas fa-times"></i>
        <font-awesome-icon  icon="times"/> 
      </button>

      <h2 class="text-xl font-bold mb-4">Send New Email</h2>

      <form @submit.prevent="sendEmail" enctype="multipart/form-data" class="space-y-4">
        <input
          v-model="form.to"
          :disabled="props.userEmail !== ''"
          class="input"
          :placeholder="props.userEmail ? '' : 'Enter recipient email'"
        />


        <input v-model="form.cc" placeholder="CC" class="input" />
        <input v-model="form.bcc" placeholder="BCC" class="input" />
        <input v-model="form.subject" placeholder="Subject *" required class="input" />
        <textarea v-model="form.body" placeholder="Body *" required class="input h-40"></textarea>

        <input type="file" @change="handleFile" class="input" />

        <label class="flex items-center">
          <input type="checkbox" v-model="form.no_reply" class="mr-2" />
          Include NO REPLY message
        </label>

        <div class="flex justify-end gap-2">
          <button type="submit" class="btn btn-primary">Send</button>
          <button type="button" @click="close" class="btn">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</template>
