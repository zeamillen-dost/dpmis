<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
  option: 'com_ajtechsadmin',
  task: 'track.track',
});

const submitForm = () => {
  form.post('/track');
};
</script>

<template>
  <GuestLayout>
    <Head title="Track Submission Status" />

    <div class="container mx-auto p-2">
      <div class="my-6">
        <h3 class="text-2xl font-bold">Track Submission Status</h3>
        <hr/>
      </div>


      <div class="bg-blue-100 border-l-4 border-yellow-500 text-blue-700 p-4 mx-20" role="alert">
        <p class="text-lg font-semibold">Note: Your Tracking ID was sent to your registered email upon acknowledging receipt of your proposal.</p>
      </div>

      <form @submit.prevent="submitForm" class="space-y-6 bg-white p-8 shadow-md rounded-lg w-full mx-auto m-2">
        <fieldset>
          <legend class="text-lg font-semibold">Submission Details</legend>

          <div class="mb-4">
            <label for="trackingNumber" class="block text-sm font-medium text-gray-700">Tracking Number</label>
            <input id="trackingNumber" name="trackingNumber" v-model="form.trackingNumber" type="text" class="mt-1 block w-full p-2 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
          </div>
        </fieldset>

        <div class="flex justify-end">
          <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 focus:ring focus:ring-indigo-300">Search</button>
        </div>
      </form>
    </div>
  </GuestLayout>
</template>
