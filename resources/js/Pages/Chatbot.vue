<template>
  <div class="max-w-3xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-4">Simple Chatbot</h1>

    <div class="border rounded-xl p-4 h-[420px] overflow-y-auto bg-white/5">
      <div v-for="(m, i) in messages" :key="i" class="mb-3">
        <div
          class="inline-block px-3 py-2 rounded-xl"
          :class="m.role === 'user' ? 'bg-gray-700 text-white ml-auto block w-fit' : 'bg-blue-700 text-white w-fit'"
        >
          <div class="text-xs opacity-80 mb-1">{{ m.role === 'user' ? 'You' : 'DPMIS Chatbot' }}</div>
          <div class="whitespace-pre-line">{{ m.text }}</div>
        </div>
      </div>
    </div>

    <form @submit.prevent="send" class="mt-4 flex gap-2">
      <input
        v-model="query"
        class="flex-1 border rounded-xl px-4 py-3 bg-black/20"
        placeholder="Type your question..."
      />
      <button
        class="px-5 py-3 rounded-xl bg-green-600 text-white disabled:opacity-50"
        :disabled="loading || !query.trim()"
      >
        {{ loading ? '...' : 'Send' }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref } from "vue";
import axios from "axios";

const query = ref("");
const loading = ref(false);

const messages = ref([
  { role: "bot", text: "Hi! Ask me something (sample DB-backed chatbot)." },
]);

async function send() {
  const text = query.value.trim();
  if (!text) return;

  messages.value.push({ role: "user", text });
  query.value = "";
  loading.value = true;

  try {
    const res = await axios.post("/api/chatbot/ask", { query: text });
    messages.value.push({ role: "bot", text: res.data.answer });
 } catch (e) {
  const msg =
    e?.response?.data?.message ||
    JSON.stringify(e?.response?.data || {}) ||
    "Error: failed to get response.";
  messages.value.push({ role: "bot", text: msg });
} finally {
    loading.value = false;
  }
}
</script>
