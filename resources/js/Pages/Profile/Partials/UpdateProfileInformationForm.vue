<script setup>
import { ref } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
  mustVerifyEmail: Boolean,
  status: String,
});

const user = usePage().props.auth.user;

const form = useForm({
  name: user.name,
  email: user.email,
  gender: user.gender
});

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const activeTab = ref('details');
</script>

<template>
  <section>
    <header>
      <h2 class="text-lg font-medium text-gray-900">Profile Information</h2>
      <p class="mt-1 text-sm text-gray-600">
        Update your account's profile information, email address, and password.
      </p>
    </header>

    <!-- Tabs -->
    <div class="mt-4 flex space-x-4 border-b border-gray-200">
      <button
        :class="['pb-2 border-b-2 font-medium', activeTab === 'details' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700']"
        @click="activeTab = 'details'"
      >
        Details
      </button>
      <button
        :class="['pb-2 border-b-2 font-medium', activeTab === 'password' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700']"
        @click="activeTab = 'password'"
      >
        Password
      </button>
    </div>

    <!-- Tab Content: Details -->

    <Tab name="Details">
                <div class="mt-6 space-y-4">
                    <div>
                        <InputLabel value="Name" />
                        <p class="mt-1 text-gray-800">{{ user.name }}</p>
                    </div>
                    <div>
                        <InputLabel value="Sex" />
                        <p class="mt-1 text-gray-800">{{ user.sex }}</p>
                    </div>
                    <div>
                        <InputLabel value="Email" />
                        <p class="mt-1 text-gray-800">{{ user.email }}</p>
                    </div>

                    <div v-if="mustVerifyEmail && user.email_verified_at === null" class="mt-2">
                        <p class="text-sm text-gray-800">
                            Your email address is unverified.
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Click here to re-send the verification email.
                            </Link>
                        </p>

                        <div v-show="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                            A new verification link has been sent to your email address.
                        </div>
                    </div>
                </div>
            </Tab>

    <!-- <form
      v-show="activeTab === 'details'"
      @submit.prevent="form.patch(route('profile.update'))"
      class="mt-6 space-y-6"
    >
      <div>
        <InputLabel for="name" value="Name" />
        <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.name" required autofocus />
        <InputError class="mt-2" :message="form.errors.name" />
      </div>

      <div>
        <InputLabel for="email" value="Email" />
        <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required />
        <InputError class="mt-2" :message="form.errors.email" />
      </div>

      <div v-if="mustVerifyEmail && user.email_verified_at === null">
        <p class="mt-2 text-sm text-gray-800">
          Your email address is unverified.
          <Link
            :href="route('verification.send')"
            method="post"
            as="button"
            class="text-sm text-gray-600 underline hover:text-gray-900"
          >
            Click here to re-send the verification email.
          </Link>
        </p>
        <div v-show="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
          A new verification link has been sent to your email address.
        </div>
      </div>

      <div class="flex items-center gap-4">
        <PrimaryButton :disabled="form.processing">Save</PrimaryButton>
        <Transition enter-active-class="transition" enter-from-class="opacity-0" leave-active-class="transition" leave-to-class="opacity-0">
          <p v-if="form.recentlySuccessful" class="text-sm text-gray-600">Saved.</p>
        </Transition>
      </div>
    </form> -->

    <!-- Tab Content: Password -->
    <form
      v-show="activeTab === 'password'"
      @submit.prevent="passwordForm.put(route('user-password.update'))"
      class="mt-6 space-y-6"
    >
      <div>
        <InputLabel for="current_password" value="Current Password" />
        <TextInput id="current_password" type="password" class="mt-1 block w-full" v-model="passwordForm.current_password" required autocomplete="current-password" />
        <InputError class="mt-2" :message="passwordForm.errors.current_password" />
      </div>

      <div>
        <InputLabel for="password" value="New Password" />
        <TextInput id="password" type="password" class="mt-1 block w-full" v-model="passwordForm.password" required autocomplete="new-password" />
        <InputError class="mt-2" :message="passwordForm.errors.password" />
      </div>

      <div>
        <InputLabel for="password_confirmation" value="Confirm Password" />
        <TextInput id="password_confirmation" type="password" class="mt-1 block w-full" v-model="passwordForm.password_confirmation" required autocomplete="new-password" />
        <InputError class="mt-2" :message="passwordForm.errors.password_confirmation" />
      </div>

      <div class="flex items-center gap-4">
        <PrimaryButton :disabled="passwordForm.processing">Update Password</PrimaryButton>
        <Transition enter-active-class="transition" enter-from-class="opacity-0" leave-active-class="transition" leave-to-class="opacity-0">
          <p v-if="passwordForm.recentlySuccessful" class="text-sm text-gray-600">Password updated.</p>
        </Transition>
      </div>
    </form>
  </section>
</template>
