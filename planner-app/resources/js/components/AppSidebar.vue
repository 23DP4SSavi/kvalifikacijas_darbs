<script setup>
defineProps({
    currentView: { type: String, required: true },
    groups: { type: Array, default: () => [] },
    user: { type: Object, required: true },
    collapsed: { type: Boolean, default: false },
});

const emit = defineEmits(['navigate', 'open-group', 'logout', 'toggle']);
</script>

<template>
    <aside class="app-sidebar" :class="{ collapsed }" aria-label="Galvenā sānu navigācija">
        <div class="sidebar-brand">
            <span class="brand-mark" aria-hidden="true">◒</span>
            <span v-if="!collapsed"><strong>Laika</strong><strong>plānošana</strong></span>
        </div>
        <button class="sidebar-collapse" :aria-label="collapsed ? 'Izvērst izvēlni' : 'Sakļaut izvēlni'" @click="emit('toggle')">{{ collapsed ? '›' : '‹' }}</button>
        <nav class="sidebar-nav">
            <button class="sidebar-link" :class="{ active: currentView === 'overview' }" :title="collapsed ? 'Pārskats' : undefined" @click="emit('navigate', 'overview')"><span aria-hidden="true">⌂</span><span v-if="!collapsed">Pārskats</span></button>
            <button class="sidebar-link" :class="{ active: currentView === 'calendar' }" :title="collapsed ? 'Kalendārs' : undefined" @click="emit('navigate', 'calendar')"><span aria-hidden="true">▦</span><span v-if="!collapsed">Kalendārs</span></button>
            <button class="sidebar-link" :class="{ active: currentView === 'tasks' }" :title="collapsed ? 'Uzdevumi' : undefined" @click="emit('navigate', 'tasks')"><span aria-hidden="true">✓</span><span v-if="!collapsed">Uzdevumi</span></button>
            <button class="sidebar-link" :class="{ active: currentView === 'boards' }" :title="collapsed ? 'Uzdevumu dēļi' : undefined" @click="emit('navigate', 'boards')"><span aria-hidden="true">▤</span><span v-if="!collapsed">Uzdevumu dēļi</span></button>
            <button class="sidebar-link" :class="{ active: currentView === 'groups' }" :title="collapsed ? 'Grupas' : undefined" @click="emit('navigate', 'groups')"><span aria-hidden="true">♧</span><span v-if="!collapsed">Grupas</span></button>
            <button class="sidebar-link" :class="{ active: currentView === 'messages' }" :title="collapsed ? 'Ziņojumi' : undefined" @click="emit('navigate', 'messages')"><span aria-hidden="true">✉</span><span v-if="!collapsed">Ziņojumi</span></button>
        </nav>
        <div v-if="!collapsed && groups.length" class="sidebar-groups">
            <span class="sidebar-caption">Manas grupas</span>
            <button v-for="group in groups.slice(0, 3)" :key="group.id" class="sidebar-group" @click="emit('open-group', group)">{{ group.name }}</button>
        </div>
        <div class="sidebar-bottom">
            <button class="sidebar-link" :title="collapsed ? 'Iestatījumi' : undefined" @click="emit('navigate', 'settings')"><span aria-hidden="true">⚙</span><span v-if="!collapsed">Iestatījumi</span></button>
            <button class="sidebar-profile" :title="collapsed ? user.name : undefined" @click="emit('navigate', 'profile')"><span class="sidebar-avatar">{{ user.name?.charAt(0)?.toUpperCase() }}</span><span v-if="!collapsed"><strong>{{ user.name }}</strong><small>Profils</small></span></button>
            <button class="sidebar-link sidebar-logout" :title="collapsed ? 'Iziet' : undefined" @click="emit('logout')"><span aria-hidden="true">↪</span><span v-if="!collapsed">Iziet</span></button>
        </div>
    </aside>
</template>
