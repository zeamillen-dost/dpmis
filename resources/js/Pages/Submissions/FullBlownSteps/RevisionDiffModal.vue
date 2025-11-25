<script setup>
defineProps({
  show: Boolean,
  diff: Object,
  libDiff: Array,
});

const emit = defineEmits(['close']);
const close = () => emit('close');

// Strip HTML
const stripHtml = (html) => {
  if (!html) return '';
  const htmlStr = String(html);
  return htmlStr.replace(/<[^>]*>?/gm, '').trim();
};

const capitalize = (text) => {
  return (
    text
      ?.replace(/_/g, ' ')
      ?.replace(/\w\S*/g, (w) => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()) || ''
  );
};

const formatAmount = (value) => {
  if (value === null || value === undefined || value === '' || isNaN(value)) return '—';
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2,
  }).format(parseFloat(value));
};

// Escape HTML safely
const escapeHtml = (str) => {
  return str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
};

/**
 * Highlight added/edited words → <span class="diff-added">
 */
const highlightDiff = (originalRaw, revisedRaw) => {
  const original = stripHtml(originalRaw || '');
  const revised = stripHtml(revisedRaw || '');

  // If ORIGINAL is empty → everything is new
  if (!original && revised) {
    return `<span class="diff-added">${escapeHtml(revised)}</span>`;
  }

  const origWords = original.split(/\s+/).filter(w => w.length);
  const revWords = revised.split(/\s+/).filter(w => w.length);

  const m = origWords.length;
  const n = revWords.length;

  // LCS DP table
  const dp = Array(m + 1)
    .fill(null)
    .map(() => Array(n + 1).fill(0));

  for (let i = 1; i <= m; i++) {
    for (let j = 1; j <= n; j++) {
      if (origWords[i - 1] === revWords[j - 1]) {
        dp[i][j] = dp[i - 1][j - 1] + 1;
      } else {
        dp[i][j] = Math.max(dp[i - 1][j], dp[i][j - 1]);
      }
    }
  }

  // Backtrack LCS
  const inLcs = new Array(n).fill(false);
  let i = m, j = n;

  while (i > 0 && j > 0) {
    if (origWords[i - 1] === revWords[j - 1]) {
      inLcs[j - 1] = true;
      i--; 
      j--;
    } else if (dp[i - 1][j] >= dp[i][j - 1]) {
      i--;
    } else {
      j--;
    }
  }

  // Build result → unchanged = black, changed = red+bold+italic
  const result = revWords
    .map((word, idx) => {
      const safe = escapeHtml(word);
      if (inLcs[idx]) {
        return safe; // unchanged = black
      } else {
        return `<span class="diff-added">${safe}</span>`; // changed = red
      }
    })
    .join(' ');

  return result;
};
</script>
<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
    <div class="bg-white text-black w-[95%] max-w-6xl max-h-[90vh] overflow-auto rounded-lg shadow-lg p-6 relative">
      
      <h2 class="text-xl font-bold text-blue-800 mb-4">
        <slot name="title">Revision Comparison</slot>
      </h2>

      <button @click="close" class="absolute top-2 right-3 text-gray-600 hover:text-red-600 text-2xl">&times;</button>

      <!-- MAIN DIFF -->
      <div v-if="Object.keys(diff).length > 0">
        <h3 class="text-md font-semibold border-b pb-2 mb-2">Proposal Field Changes</h3>

        <div class="grid grid-cols-2 gap-4 text-sm">

          <!-- ORIGINAL -->
          <div>
            <h4 class="text-sm font-semibold mb-1">Original</h4>

            <div v-for="(value, key) in diff" :key="'orig-' + key" class="mb-2">
              <p class="font-medium text-xs">{{ capitalize(key) }}</p>
              <div class="bg-gray-100 p-2 rounded border border-gray-300 min-h-[40px] whitespace-pre-line">
                {{ stripHtml(value.original) || '—' }}
              </div>
            </div>
          </div>

          <!-- REVISED -->
          <div>
            <h4 class="text-sm font-semibold mb-1">Revised</h4>

            <div v-for="(value, key) in diff" :key="'rev-' + key" class="mb-2">
              <p class="font-medium text-xs">{{ capitalize(key) }}</p>
              <div
                class="bg-blue-50 p-2 rounded border border-blue-200 min-h-[40px] whitespace-pre-line"
                v-html="highlightDiff(value.original, value.revised)"
              ></div>
            </div>
          </div>

        </div>
      </div>

      <!-- LIB DIFF -->
      <div v-if="libDiff.length" class="mt-10">
        <h3 class="text-md font-semibold border-b pb-2 mb-4">Line-Item Budget (LIB) Changes</h3>

        <table class="min-w-full text-sm border border-gray-300 mb-6">
          <thead class="bg-gray-100 font-semibold text-xs uppercase">
            <tr>
              <th class="border px-3 py-2 w-1/2">Original</th>
              <th class="border px-3 py-2 w-1/2">Revised</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="(item, idx) in libDiff" :key="idx" class="align-top">
              
              <!-- ORIGINAL LIB -->
              <td class="border px-3 py-2">
                <div>
                  <strong>Description:</strong>
                  <span>
                    {{ stripHtml(item.original_description) || '—' }}
                  </span>
                </div>

                <div>
                  <strong>Amount:</strong>
                  <span>
                    {{ formatAmount(item.original_amount) }}
                  </span>
                </div>
              </td>

              <!-- REVISED LIB -->
              <td class="border px-3 py-2">
                <div>
                  <strong>Description:</strong>
                  <span v-html="highlightDiff(item.original_description, item.revised_description)"></span>
                </div>

                <div>
                  <strong>Amount:</strong>
                  <span>
                    {{ formatAmount(item.revised_amount) }}
                  </span>
                </div>
              </td>

            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="Object.keys(diff).length === 0 && libDiff.length === 0" class="text-center text-gray-400 mt-10">
        No changes detected.
      </div>

    </div>
  </div>
</template>
<style>
.diff-added {
  font-weight: bold;
  color: #cc0000 !important; /* RED highlight */
}
</style>