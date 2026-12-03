<script setup>
defineProps({
    label: { type: String, required: true },
    view: { type: String, required: true },
});

const emit = defineEmits(['today', 'previous', 'next', 'change-view']);
</script>

<template>
    <section class="calendar-toolbar" aria-label="Kalendāra navigācija">
        <div class="calendar-period">
            <h1>{{ label }}</h1>
            <div class="calendar-period-actions">
                <button class="calendar-nav-button" aria-label="Iepriekšējais periods" @click="emit('previous')">‹</button>
                <button class="calendar-today-button" @click="emit('today')">Šodien</button>
                <button class="calendar-nav-button" aria-label="Nākamais periods" @click="emit('next')">›</button>
            </div>
        </div>
        <div class="calendar-view-switcher" role="group" aria-label="Kalendāra skats">
            <button :class="{ active: view === 'day' }" @click="emit('change-view', 'day')">Diena</button>
            <button :class="{ active: view === 'week' }" @click="emit('change-view', 'week')">Nedēļa</button>
            <button :class="{ active: view === 'month' }" @click="emit('change-view', 'month')">Mēnesis</button>
        </div>
    </section>
</template>
