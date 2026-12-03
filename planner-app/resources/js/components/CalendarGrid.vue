<script setup>
import { computed } from 'vue';

const props = defineProps({
    view: { type: String, required: true },
    date: { type: Date, required: true },
    days: { type: Array, required: true },
    times: { type: Array, required: true },
    items: { type: Array, default: () => [] },
});

const monthDays = computed(() => {
    const first = new Date(props.date.getFullYear(), props.date.getMonth(), 1);
    const start = (first.getDay() + 6) % 7;
    const total = new Date(props.date.getFullYear(), props.date.getMonth() + 1, 0).getDate();
    return Array.from({ length: 42 }, (_, index) => {
        const day = index - start + 1;
        return day > 0 && day <= total ? new Date(props.date.getFullYear(), props.date.getMonth(), day) : null;
    });
});

const visibleDays = computed(() => props.view === 'day' ? props.days.slice(0, 1) : props.days);
const isToday = (date) => date?.toDateString() === new Date().toDateString();
</script>

<template>
    <section v-if="view !== 'month'" class="calendar calendar-functional" :class="`calendar-${view}`" aria-label="Kalendāra režģis">
        <div class="calendar-grid" :style="{ '--calendar-day-count': visibleDays.length }">
            <div class="calendar-corner"></div>
            <div v-for="day in visibleDays" :key="day" class="day-head">{{ day }}</div>
            <template v-for="(time, index) in times" :key="time">
                <div class="time-label">{{ time }}</div>
                <div v-for="day in visibleDays.length" :key="`${time}-${day}`" class="calendar-cell"></div>
            </template>
            <div v-for="item in items" :key="`${item.title}-${item.day}-${item.row}`" class="calendar-event" :class="item.kind" :style="{ gridColumn: Math.min(item.day, visibleDays.length) + 1, gridRow: `${item.row + 1} / span ${item.span}` }">
                <small>{{ item.kind === 'block' ? 'DARBA BLOKS' : 'NOTIKUMS' }} · {{ item.time }}</small><strong>{{ item.title }}</strong>
            </div>
        </div>
    </section>
    <section v-else class="calendar calendar-functional calendar-month" aria-label="Mēneša kalendārs">
        <div class="month-weekdays"><span v-for="weekday in ['Pirmd.', 'Otrd.', 'Trešd.', 'Ceturtd.', 'Piektd.', 'Sestd.', 'Sv.']" :key="weekday">{{ weekday }}</span></div>
        <div class="month-grid">
            <div v-for="(day, index) in monthDays" :key="index" class="month-cell" :class="{ today: isToday(day), muted: !day }">
                <span v-if="day" class="month-day-number">{{ day.getDate() }}</span>
                <div v-if="day && index < 7" class="month-event-preview"><span v-for="item in items.slice(0, 2)" :key="item.title">{{ item.title }}</span></div>
            </div>
        </div>
    </section>
</template>
