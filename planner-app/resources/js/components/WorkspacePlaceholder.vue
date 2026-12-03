<script setup>
defineProps({
    view: { type: String, required: true },
});

const content = {
    overview: { title: 'Pārskats', text: 'Šeit būs svarīgākā informācija par taviem uzdevumiem un dienas plānu.' },
    boards: { title: 'Uzdevumu dēļi', text: 'Kanban dēļi tiks pievienoti nākamajā izstrādes posmā.' },
    messages: { title: 'Ziņojumi', text: 'Iekšējā ziņapmaiņa tiks pievienota nākamajā izstrādes posmā.' },
};
</script>

<template>
    <section class="workspace-placeholder panel" aria-live="polite">
        <span class="section-kicker">DARBA VIETA</span>
        <h1>{{ content[view]?.title }}</h1>
        <p class="muted">{{ content[view]?.text }}</p>
    </section>
</template>
