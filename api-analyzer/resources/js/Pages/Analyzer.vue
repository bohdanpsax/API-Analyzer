<template>
    <div class="page">
        <div class="hero">
            <h1>API Readiness Analyzer</h1>
            <p>Upload your Postman collection and get an AI-powered score report</p>
        </div>

        <div class="card">
            <form @submit.prevent="submit">
                <div
                    class="dropzone"
                    :class="{ dragover: dragging }"
                    @dragover.prevent="dragging = true"
                    @dragleave="dragging = false"
                    @drop.prevent="onDrop"
                    @click="$refs.fileInput.click()"
                >
                    <input
                        ref="fileInput"
                        type="file"
                        accept=".json"
                        style="display: none"
                        @change="onFileChange"
                    />
                    <div v-if="!form.file">
                        <div class="upload-icon">📂</div>
                        <p>Drop your Postman JSON here or click to browse</p>
                        <span class="hint">Supports Postman Collection v2.1</span>
                    </div>
                    <div v-else class="file-selected">
                        <div class="upload-icon">✅</div>
                        <p>{{ form.file.name }}</p>
                        <span class="hint">{{ (form.file.size / 1024).toFixed(1) }} KB</span>
                    </div>
                </div>

                <div v-if="form.errors.file" class="error">{{ form.errors.file }}</div>
                <div v-if="form.errors.error" class="error">{{ form.errors.error }}</div>

                <button
                    type="submit"
                    class="btn-primary"
                    :disabled="!form.file || form.processing"
                >
                    <span v-if="form.processing">⏳ Analyzing with Claude...</span>
                    <span v-else>🚀 Run 8-Pillar Analysis</span>
                </button>
            </form>
        </div>

        <div class="pillars">
            <div v-for="pillar in pillars" :key="pillar.name" class="pillar-item">
                <span class="pillar-icon">{{ pillar.icon }}</span>
                <span>{{ pillar.name }}</span>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const dragging = ref(false);

const form = useForm({
    file: null,
});

const pillars = [
    { icon: '🏷️', name: 'Naming' },
    { icon: '📝', name: 'Examples' },
    { icon: '⚠️', name: 'Errors' },
    { icon: '🔐', name: 'Auth' },
    { icon: '📄', name: 'Pagination' },
    { icon: '🔔', name: 'Webhooks' },
    { icon: '🔢', name: 'Versioning' },
    { icon: '🤖', name: 'Agent-ready' },
];

function onFileChange(e) {
    form.file = e.target.files[0];
}

function onDrop(e) {
    dragging.value = false;
    const dropped = e.dataTransfer.files[0];
    if (dropped && dropped.name.endsWith('.json')) {
        form.file = dropped;
    }
}

function submit() {
    if (!form.file) return;
    form.post('/analyze', {
        forceFormData: true,
    });
}
</script>

<style scoped>
.page {
    max-width: 760px;
    margin: 0 auto;
    padding: 48px 24px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}
.hero {
    text-align: center;
    margin-bottom: 40px;
}
.hero h1 {
    font-size: 2rem;
    color: #0d1b2a;
    margin-bottom: 8px;
}
.hero p {
    color: #4a5e6e;
    font-size: 1rem;
}
.card {
    background: #fff;
    border-radius: 12px;
    padding: 32px;
    box-shadow: 0 2px 16px rgba(0,0,0,0.08);
    margin-bottom: 32px;
}
.dropzone {
    border: 2px dashed #cbd5e0;
    border-radius: 10px;
    padding: 48px 24px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    margin-bottom: 20px;
    color: #4a5e6e;
}
.dropzone:hover, .dropzone.dragover {
    border-color: #00a896;
    background: #f0faf9;
}
.upload-icon {
    font-size: 2.5rem;
    margin-bottom: 12px;
}
.hint {
    font-size: 0.8rem;
    color: #a0b0c0;
}
.file-selected p {
    color: #0d1b2a;
    font-weight: 500;
}
.btn-primary {
    width: 100%;
    padding: 14px;
    background: #0d1b2a;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-primary:hover:not(:disabled) {
    background: #00a896;
}
.btn-primary:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.error {
    color: #e53e3e;
    font-size: 0.875rem;
    margin-bottom: 12px;
}
.pillars {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}
.pillar-item {
    background: #fff;
    border-radius: 8px;
    padding: 14px;
    text-align: center;
    font-size: 0.8rem;
    color: #4a5e6e;
    box-shadow: 0 1px 6px rgba(0,0,0,0.06);
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.pillar-icon {
    font-size: 1.4rem;
}
</style>