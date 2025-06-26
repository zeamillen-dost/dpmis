<script setup>
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Contact Us" />

    <div class="container mx-auto p-6">
      
      <div class="mb-6">
        <h3 class="text-2xl font-bold text-gray-700">Contact Us</h3>
        <hr class="border-t border-gray-300 my-4" />
      </div>

      <div class="flex flex-col md:flex-col">
        <div class="md:w-2/3">
          <div class="mb-4">
            <h3 class="text-xl font-semibold">Contact</h3>
            <p class="mt-2">For any inquiries or assistance, please reach out to us via email.</p>
          </div>


          <div class="flex items-center mb-4">
            <img src="/media/contacts/images/emailButton.png" alt="Email Icon" class="w-6 h-6 mr-2" />
            <a href="mailto:pmis@dost.gov.ph" class="text-blue-600 hover:underline">pmis@dost.gov.ph</a>
          </div>

          <p class="text-sm">Download our contact information as a <a href="/index.php/contact-us?format=vcf" class="text-blue-600 hover:underline">vCard</a>.</p>
        </div>

        <div class="md:w-1/3 flex justify-center">
          <img src="https://dpmis.dost.gov.ph/images/banner.png" alt="Contact" class="rounded-lg shadow-lg max-w-full" />
        </div>
      </div>
    </div>
</template>
