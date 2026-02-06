<template>
  <div class="max-w-3xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-4">DPMIS Chatbot</h1>

    <div class="border rounded-2xl bg-white/5 h-[520px] flex flex-col overflow-hidden">
      <div ref="chatBox" class="flex-1 overflow-y-auto p-4 space-y-3">
        <div
          v-for="(m, i) in messages"
          :key="i"
          class="flex"
          :class="m.role === 'user' ? 'justify-end' : 'justify-start'"
        >
          <div
            class="px-4 py-2 rounded-2xl text-white whitespace-pre-line max-w-[85%] shadow"
            :class="m.role === 'user'
              ? 'bg-blue-600 rounded-tr-md'
              : 'bg-gray-700 rounded-tl-md'"
          >
            <div class="text-[11px] opacity-80 mb-1">
              {{ m.role === 'user' ? 'You' : 'DPMIS Chatbot' }}
            </div>

            <!-- Text -->
            <div v-if="m.kind === 'text'">{{ m.text }}</div>

            <!-- Chart -->
            <div v-else-if="m.kind === 'chart'" class="mt-2">
              <div class="text-sm font-semibold mb-2">{{ m.chart?.title || 'Chart' }}</div>
              <div class="bg-black/20 rounded-xl p-3">
                <canvas :ref="(el) => setChartEl(i, el)" class="w-full"></canvas>
              </div>
              <div class="text-xs opacity-80 mt-2">
                {{ formatChartSummary(m.chart) }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <form @submit.prevent="send" class="p-3 border-t border-white/10 flex gap-2">
        <input
          v-model="query"
          class="flex-1 rounded-full px-4 py-3 bg-black/20 border border-white/10 focus:outline-none focus:ring-2 focus:ring-blue-500"
          placeholder="Type your question..."
        />
        <button
          class="px-5 py-3 rounded-full bg-green-600 text-white disabled:opacity-50"
          :disabled="loading || !query.trim()"
        >
          {{ loading ? '...' : 'Send' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { nextTick, ref } from "vue";
import axios from "axios";
import Chart from "chart.js/auto";

const query = ref("");
const loading = ref(false);
const chatBox = ref(null);

const messages = ref([
  { role: "bot", kind: "text", text: "Hello! I'm the DPMIS Chatbot. Ask me anything." },
]);

// Keep chart instances by message index so we can destroy/re-render safely
const chartInstances = new Map();
const chartEls = new Map();

function scrollToBottom() {
  nextTick(() => {
    if (chatBox.value) chatBox.value.scrollTop = chatBox.value.scrollHeight;
  });
}

function peso(n) {
  const v = Number(n || 0);
  return "₱" + v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatChartSummary(chart) {
  if (!chart?.labels?.length) return "";
  const total = (chart.values || []).reduce((a, b) => a + Number(b || 0), 0);
  return `Total: ${peso(total)} • Regions: ${chart.labels.length}`;
}

function setChartEl(index, el) {
  if (!el) return;
  chartEls.set(index, el);
  renderChart(index);
}

function renderChart(index) {
  const msg = messages.value[index];
  if (!msg || msg.kind !== "chart") return;

  const el = chartEls.get(index);
  if (!el) return;

  // Destroy old chart if exists
  if (chartInstances.has(index)) {
    chartInstances.get(index).destroy();
    chartInstances.delete(index);
  }

  const labels = msg.chart.labels || [];
  const values = msg.chart.values || [];

  const chart = new Chart(el.getContext("2d"), {
    type: msg.chart.chart_type || "bar",
    data: {
      labels,
      datasets: [
        {
          label: "Budget",
          data: values,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: true },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ${peso(ctx.parsed.y)}`,
          },
        },
      },
      scales: {
        y: {
          ticks: {
            callback: (val) => peso(val),
          },
        },
      },
    },
  });

  // Make chart area taller
  el.parentElement.style.height = "260px";

  chartInstances.set(index, chart);
}

async function send() {
  const text = query.value.trim();
  if (!text) return;

  messages.value.push({ role: "user", kind: "text", text });
  query.value = "";
  loading.value = true;
  scrollToBottom();

  try {
    const res = await axios.post("/api/chatbot/ask", { query: text });

    // If backend returns chart payload
    if (res.data?.type?.startsWith("chart") && res.data?.chart) {
      messages.value.push({
        role: "bot",
        kind: "chart",
        text: res.data.answer || "Here’s a chart.",
        chart: res.data.chart,
      });
      scrollToBottom();
      await nextTick();
      // render when canvas is mounted (setChartEl will call renderChart)
    } else {
      messages.value.push({ role: "bot", kind: "text", text: res.data.answer });
      scrollToBottom();
    }
  } catch (e) {
    const msg =
      e?.response?.data?.message ||
      JSON.stringify(e?.response?.data || {}) ||
      "Error: failed to get response.";
    messages.value.push({ role: "bot", kind: "text", text: msg });
    scrollToBottom();
  } finally {
    loading.value = false;
  }
}
</script>
