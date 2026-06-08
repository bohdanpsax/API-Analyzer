<template>
    <div class="page">
        <div class="header">
            <a :href="`/report/${report.id}`" class="back">← Back to Report</a>
            <h1>AI Rewritten Docs</h1>
            <p class="filename">{{ report.filename }}</p>
        </div>

        <div class="actions-top">
            <a :href="`/export/${report.id}`" class="btn-export">
                📥 Download Improved Postman JSON
            </a>
        </div>

        <div class="diff-grid">
            <div class="diff-col">
                <div class="diff-header original">
                    <span>📄 Original Collection</span>
                </div>
                <pre class="diff-content">{{ formatJson(report.raw_docs) }}</pre>
            </div>

            <div class="diff-col">
                <div class="diff-header rewritten">
                    <span>✨ AI Rewritten Collection</span>
                </div>
                <pre class="diff-content improved">{{ formatJson(report.rewritten_docs) }}</pre>
            </div>
        </div>
    </div>
</template>

<script setup>
const props = defineProps({ report: Object });

function formatJson(raw) {
    if (!raw) return 'No content';
    try {
        const clean = raw.replace(/```json|```/g, '').trim();
        return JSON.stringify(JSON.parse(clean), null, 2);
    } catch {
        return raw;
    }
}
</script>

<style scoped>
.page {
    max-width: 1400px;
    margin: 0 auto;
    padding: 48px 24px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}
.header {
    margin-bottom: 24px;
}
.back {
    color: #00a896;
    text-decoration: none;
    font-size: 0.9rem;
}
.back:hover { text-decoration: underline; }
h1 {
    font-size: 2rem;
    color: #0d1b2a;
    margin: 8px 0 4px;
}
.filename {
    color: #4a5e6e;
    font-size: 0.9rem;
}
.actions-top {
    margin-bottom: 24px;
}
.btn-export {
    display: inline-block;
    padding: 12px 28px;
    background: #00a896;
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.95rem;
    transition: background 0.2s;
}
.btn-export:hover { background: #008f7e; }
.diff-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.diff-col {
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.07);
}
.diff-header {
    padding: 12px 18px;
    font-weight: 500;
    font-size: 0.9rem;
    color: #fff;
}
.diff-header.original  { background: #4a5e6e; }
.diff-header.rewritten { background: #00a896; }
.diff-content {
    background: #0d1b2a;
    color: #cbd5e0;
    padding: 20px;
    margin: 0;
    font-size: 0.78rem;
    line-height: 1.6;
    overflow-x: auto;
    max-height: 680px;
    overflow-y: auto;
}
.diff-content.improved { color: #9fe1cb; }
</style>