<script setup>
import { computed } from 'vue';
//import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

  const props = defineProps({
    email: String,
    status: String,
  });

  const form = useForm({
    email: props.email || '', // this should now be set correctly
  });

  const submit = () => {
    form.post('/resend-verification-link', {
      onSuccess: () => {
        Swal.fire({
        icon: 'success',
        title: 'Verification email resent successfully!',
        text: 'Check your email for the verification link.',
        confirmButtonText: 'OK'
      }).then(() => {
        router.visit(route('login')); 
      });
      },
      onError: () => {
         Swal.fire({
          icon: 'error',
          title: 'Verification email resent failed!',
          text: 'Contact Admin.',
          confirmButtonText: 'OK'
        }).then(() => {
          router.visit(route('login')); 
        });
      }
    });
  };

  const verificationLinkSent = computed(
      () => props.status === 'verification-link-sent',
  );
</script>

<template>
   <div class="w-full max-w-md p-6 bg-red-100 shadow-md overflow-hidden sm:rounded-lg">
      <div class="mb-4 text-sm text-black-600 text-center">
        <b>You still haven't verified your email.</b><br />
        Please check your inbox and click the verification link we've sent. If you didn’t receive it, we’d be happy to send you another.
      </div>
  
      <div
        class="mb-4 text-sm font-medium text-green-600"
        v-if="verificationLinkSent"
        aria-live="polite"
      >
        A new verification link has been sent to your email.
      </div>
  
      <form @submit.prevent="submit">
        <div class="mt-4 flex justify-center">
          <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
            Resend Verification Email
          </PrimaryButton>
        </div>
      </form>
    </div>
  </template>
