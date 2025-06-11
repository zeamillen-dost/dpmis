<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Swal from 'sweetalert2';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);


const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
            Swal.fire({
                icon: 'success',
                title: 'Password Updated',
                text: 'Your password has been successfully changed.',
                confirmButtonColor: '#10B981',
            });
            },
          onError: () => {
            // Focus on the problematic field
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }

            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }

            // Show error swal
            Swal.fire({
                icon: 'error',
                title: 'Update Failed',
                text: 'Please check your current and new password fields.',
                confirmButtonColor: '#EF4444', // Tailwind red-500
            });
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                Update Password
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Ensure your account is using a long, random password to stay
                secure.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
          <!-- Current Password -->
          <div class="relative">
            <InputLabel for="current_password" value="Current Password" />
            <TextInput
              id="current_password"
              v-model="form.current_password"
              :type="showCurrentPassword ? 'text' : 'password'"
              class="mt-1 block w-full pr-10"
              autocomplete="current-password"
            />
            <button type="button"
              @click="showCurrentPassword = !showCurrentPassword"
              class="absolute top-1/2 right-3 transform -translate-y-1/2 text-gray-500"
            >
              {{ showCurrentPassword ? '🙈' : '👁️' }}
            </button>
            <InputError :message="form.errors.current_password" class="mt-2" />
          </div>



          <!-- New Password -->
          <div class="relative">
            <InputLabel for="password" value="New Password" />
            <TextInput
              id="password"
              v-model="form.password"
              :type="showNewPassword ? 'text' : 'password'"
              class="mt-1 block w-full pr-10"
              autocomplete="new-password"
            />
            <button type="button"
              @click="showNewPassword = !showNewPassword"
              class="absolute top-1/2 right-3 transform -translate-y-1/2 text-gray-500"
            >
              {{ showNewPassword ? '🙈' : '👁️' }}
            </button>
            <InputError :message="form.errors.password" class="mt-2" />
          </div>


          <!-- Confirm Password -->
          <div class="relative">
            <InputLabel for="password_confirmation" value="Confirm Password" />
            <TextInput
              id="password_confirmation"
              v-model="form.password_confirmation"
              :type="showConfirmPassword ? 'text' : 'password'"
              class="mt-1 block w-full pr-10"
              autocomplete="new-password"
            />
            <button type="button"
              @click="showConfirmPassword = !showConfirmPassword"
              class="absolute top-1/2 right-3 transform -translate-y-1/2 text-gray-500"
            >
              {{ showConfirmPassword ? '🙈' : '👁️' }}
            </button>
            <InputError :message="form.errors.password_confirmation" class="mt-2" />
          </div>



            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Save</PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-gray-600"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
