<template>
    <div class="page">
        <div class="header">
            <a href="/" class="back">← New Analysis</a>
            <h1>Score Report</h1>
            <p class="filename">{{ report.filename }}</p>
        </div>

        <div class="overall-card" :class="overallClass">
            <div class="overall-score">{{ report.scores.overall_score }}</div>
            <div class="overall-label">
                <strong>Overall Score</strong>
                <span>{{ report.scores.summary }}</span>
            </div>
            <div class="overall-badge">/ 10</div>
        </div>

        <div class="pillars-grid">
            <div
                v-for="(data, key) in report.scores.pillars"
                :key="key"
                class="pillar-card"
            >
                <div class="pillar-header">
                    <span class="pillar-icon">{{ icons[key] }}</span>
                    <span class="pillar-name">{{ labels[key] }}</span>
                    <span class="pillar-score" :class="scoreClass(data.score)">
                        {{ data.score }}/10
                    </span>
                </div>
                <div class="progress-bar">
                    <div
                        class="progress-fill"
                        :class="scoreClass(data.score)"
                        :style="{ width: (data.score * 10) + '%' }"
                    ></div>
                </div>
                <ul v-if="data.issues.length" class="issues">
                    <li v-for="issue in data.issues" :key="issue">
                        ⚠️ {{ issue }}
                    </li>
                </ul>
                <p v-else class="no-issues">✅ No issues found</p>
            </div>
        </div>

        <!-- Прогресс бар переписывания -->
        <div v-if="isRewriting" class="rewrite-progress-card">
            <div class="rewrite-progress-header">
                <span>✍️ Rewriting with Claude AI...</span>
                <span class="rewrite-progress-percent">{{ rewriteProgress }}%</span>
            </div>
            <div class="rewrite-progress-bar">
                <div
                    class="rewrite-progress-fill"
                    :style="{ width: rewriteProgress + '%' }"
                ></div>
            </div>
            <p class="rewrite-progress-message">{{ rewriteMessage }}</p>
        </div>

        <div v-else class="actions">
            <button
                type="button"
                class="btn-primary"
                :disabled="rewriteForm.processing"
                @click="rewrite"
            >
                <span v-if="rewriteForm.processing">⏳ Starting...</span>
                <span v-else>✍️ Rewrite Docs with AI</span>
            </button>
            <p class="rewrite-hint">⚠️ Large collections may take several minutes to process</p>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ report: Object });

const rewriteForm = useForm({});
const isRewriting = ref(false);
const rewriteProgress = ref(0);
const rewriteMessage = ref('');
let pollInterval = null;

const icons = {
    naming: '🏷️',
    examples: '📝',
    errors: '⚠️',
    auth: '🔐',
    pagination: '📄',
    webhooks: '🔔',
    versioning: '🔢',
    agent_readiness: '🤖',
};

const labels = {
    naming: 'Naming Consistency',
    examples: 'Examples',
    errors: 'Error Responses',
    auth: 'Auth Flow',
    pagination: 'Pagination',
    webhooks: 'Webhooks',
    versioning: 'Versioning',
    agent_readiness: 'Agent Readiness',
};

const overallClass = computed(() => {
    const s = props.report.scores.overall_score;
    if (s >= 8) return 'score-high';
    if (s >= 5) return 'score-mid';
    return 'score-low';
});

function scoreClass(score) {
    if (score >= 8) return 'score-high';
    if (score >= 5) return 'score-mid';
    return 'score-low';
}

function startPolling() {
    pollInterval = setInterval(async () => {
        try {
            const res = await fetch(`/rewrite/${props.report.id}/progress`);
            const data = await res.json();

            rewriteProgress.value = data.progress;
            rewriteMessage.value = data.message;

            if (data.status === 'rewritten') {
                clearInterval(pollInterval);
                window.location.href = `/rewriter/${props.report.id}`;
            } else if (data.status === 'analyzed') {
                clearInterval(pollInterval);
                isRewriting.value = false;
            }
        } catch (e) {
            console.error('Polling error', e);
        }
    }, 2000);
}

function rewrite() {
    isRewriting.value = true;
    rewriteProgress.value = 0;
    rewriteMessage.value = 'Starting rewrite...';

    rewriteForm.post(`/rewrite/${props.report.id}`, {
        onSuccess: () => {},
        onError: () => {
            isRewriting.value = false;
        },
    });

    startPolling();
}

onUnmounted(() => {
    if (pollInterval) clearInterval(pollInterval);
});
</script>

<style scoped>
.page {
    max-width: 900px;
    margin: 0 auto;
    padding: 48px 24px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}
.header { margin-bottom: 32px; }
.back { color: #00a896; text-decoration: none; font-size: 0.9rem; }
.back:hover { text-decoration: underline; }
h1 { font-size: 2rem; color: #0d1b2a; margin: 8px 0 4px; }
.filename { color: #4a5e6e; font-size: 0.9rem; }
.overall-card {
    display: flex;
    align-items: center;
    gap: 24px;
    padding: 28px 32px;
    border-radius: 12px;
    margin-bottom: 32px;
    color: #fff;
}
.overall-card.score-high { background: #1d9e75; }
.overall-card.score-mid  { background: #ba7517; }
.overall-card.score-low  { background: #c0392b; }
.overall-score { font-size: 3.5rem; font-weight: 700; line-height: 1; }
.overall-label { flex: 1; display: flex; flex-direction: column; gap: 4px; }
.overall-label strong { font-size: 1.1rem; }
.overall-label span { font-size: 0.9rem; opacity: 0.85; }
.overall-badge { font-size: 1.5rem; opacity: 0.7; }
.pillars-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-bottom: 32px;
}
.pillar-card {
    background: #fff;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.07);
}
.pillar-header { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.pillar-icon { font-size: 1.2rem; }
.pillar-name { flex: 1; font-weight: 500; color: #0d1b2a; font-size: 0.95rem; }
.pillar-score { font-weight: 600; font-size: 0.9rem; padding: 2px 8px; border-radius: 20px; }
.pillar-score.score-high { background: #e1f5ee; color: #085041; }
.pillar-score.score-mid  { background: #faeeda; color: #633806; }
.pillar-score.score-low  { background: #faece7; color: #712b13; }
.progress-bar { height: 6px; background: #f0f4f8; border-radius: 4px; overflow: hidden; margin-bottom: 14px; }
.progress-fill { height: 100%; border-radius: 4px; transition: width 0.6s ease; }
.progress-fill.score-high { background: #1d9e75; }
.progress-fill.score-mid  { background: #ba7517; }
.progress-fill.score-low  { background: #c0392b; }
.issues { list-style: none; padding: 0; margin: 0; }
.issues li { font-size: 0.82rem; color: #4a5e6e; padding: 3px 0; border-bottom: 1px solid #f0f4f8; }
.issues li:last-child { border: none; }
.no-issues { font-size: 0.85rem; color: #1d9e75; margin: 0; }
.rewrite-progress-card {
    background: #fff;
    border-radius: 12px;
    padding: 28px 32px;
    box-shadow: 0 2px 16px rgba(0,0,0,0.08);
    margin-bottom: 32px;
}
.rewrite-progress-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    font-weight: 500;
    color: #0d1b2a;
}
.rewrite-progress-percent {
    font-size: 1.2rem;
    font-weight: 700;
    color: #00a896;
}
.rewrite-progress-bar {
    height: 10px;
    background: #f0f4f8;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 12px;
}
.rewrite-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #00a896, #0d1b2a);
    border-radius: 6px;
    transition: width 0.5s ease;
}
.rewrite-progress-message {
    font-size: 0.85rem;
    color: #4a5e6e;
    margin: 0;
}
.actions { text-align: center; }
.rewrite-hint {
    margin-top: 12px;
    font-size: 0.8rem;
    color: #a0b0c0;
}
.btn-primary {
    padding: 14px 48px;
    background: #0d1b2a;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-primary:hover:not(:disabled) { background: #00a896; }
.btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
</style>