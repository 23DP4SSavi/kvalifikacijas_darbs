<script setup>
import { computed, onMounted, ref } from 'vue';
import ProfilePanel from './ProfilePanel.vue';
import AppSidebar from './AppSidebar.vue';
import WorkspacePlaceholder from './WorkspacePlaceholder.vue';
import CalendarToolbar from './CalendarToolbar.vue';
import CalendarGrid from './CalendarGrid.vue';
import KanbanBoard from './KanbanBoard.vue';

const mode = ref('login');
const loading = ref(false);
const error = ref('');
const user = ref(null);
const currentView = ref('calendar');
const sidebarCollapsed = ref(false);
const calendarDate = ref(new Date('2026-12-08T12:00:00'));
const calendarView = ref('week');
const selectedTask = ref(null);
const tasks = ref([]);
const events = ref([]);
const workBlocks = ref([]);
const groups = ref([]);
const selectedGroupId = ref(null);
const planPreview = ref(null);
const form = ref({ name: '', email: '', password: '', password_confirmation: '' });
const taskForm = ref({ title: '', deadline: '', priority: 'medium' });
const eventForm = ref({ title: '', starts_at: '', ends_at: '', is_busy: true });
const subtaskForm = ref({ title: '', expected_minutes: 60 });
const groupForm = ref({ name: '', description: '' });
const groupMemberEmail = ref({});
const settingsOpen = ref(false);
const themeMode = ref(localStorage.getItem('planner_theme') ?? 'system');
const themeName = ref(localStorage.getItem('planner_theme_name') ?? 'forest');
const themeOptions = [
    { id: 'forest', name: 'Mežs', description: 'mierīga zaļā palete' },
    { id: 'ocean', name: 'Okeāns', description: 'vēsa zilā palete' },
    { id: 'plum', name: 'Plūme', description: 'izteiksmīga violetā palete' },
    { id: 'terracotta', name: 'Terakota', description: 'silta oranžā palete' },
    { id: 'graphite', name: 'Grafīts', description: 'neitrāla pelēkā palete' },
];
const isRegister = computed(() => mode.value === 'register');
const token = () => localStorage.getItem('planner_token');
const times = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
const calendarDays = computed(() => Array.from({ length: 7 }, (_, index) => {
    const date = new Date(calendarDate.value);
    const mondayOffset = (date.getDay() + 6) % 7;
    date.setDate(date.getDate() - mondayOffset + index);
    return date.toLocaleDateString('lv-LV', { weekday: 'short', day: 'numeric' });
}));
const calendarLabel = computed(() => calendarDate.value.toLocaleDateString('lv-LV', { month: 'long', year: 'numeric' }));
const days = ['Pirmd. 7', 'Otrd. 8', 'Trešd. 9', 'Ceturtd. 10', 'Piektd. 11', 'Sestd. 12', 'Sv. 13'];
const demoEvents = [
    { title: 'Konsultācija', kind: 'event', day: 1, row: 4, span: 1, time: '11:00–12:00' },
    { title: 'Lekcija', kind: 'event', day: 2, row: 2, span: 2, time: '10:00–11:30' },
    { title: 'Satura struktūra', kind: 'block', day: 2, row: 6, span: 2, time: '13:00–14:30' },
    { title: 'Slaidu izveide', kind: 'block', day: 3, row: 2, span: 1, time: '10:00–11:00' },
    { title: 'Grupas sapulce', kind: 'event', day: 3, row: 8, span: 1, time: '15:00–16:00' },
    { title: 'Slaidu izvēle', kind: 'block', day: 4, row: 7, span: 1, time: '14:00–15:00' },
    { title: 'Seminārs', kind: 'event', day: 5, row: 3, span: 1, time: '11:00–12:00' },
];
const calendarItems = computed(() => {
    const savedEvents = events.value.map((event, index) => ({ title: event.title, kind: event.is_busy ? 'event' : 'block', day: (index % 5) + 1, row: (index % 6) + 2, span: 1, time: new Date(event.starts_at).toLocaleTimeString('lv-LV', { hour: '2-digit', minute: '2-digit' }) }));
    const savedBlocks = workBlocks.value.map((block, index) => ({ title: block.task?.title ?? 'Darba bloks', kind: 'block', day: (index % 5) + 1, row: (index % 6) + 2, span: 1, time: new Date(block.starts_at).toLocaleTimeString('lv-LV', { hour: '2-digit', minute: '2-digit' }) }));
    return savedEvents.length || savedBlocks.length ? [...savedEvents, ...savedBlocks] : demoEvents;
});
function applyPreferences() {
    const resolvedTheme = themeMode.value === 'system'
        ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
        : themeMode.value;
    document.documentElement.dataset.theme = resolvedTheme;
    document.documentElement.dataset.themeName = themeName.value;
    localStorage.setItem('planner_theme', themeMode.value);
    localStorage.setItem('planner_theme_name', themeName.value);
}
function updatePreferences() { applyPreferences(); }

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token()}`, ...(options.headers ?? {}) } });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message ?? Object.values(data.errors ?? {}).flat()[0] ?? 'Darbību neizdevās izpildīt.');
    return data;
}
async function loadPlanner() { const data = await request('/api/planner'); tasks.value = data.tasks; events.value = data.events; workBlocks.value = data.work_blocks ?? []; }
async function loadGroups() { const data = await request('/api/groups'); groups.value = data.groups; }
async function submit() { loading.value = true; error.value = ''; try { const data = await request(`/api/${isRegister.value ? 'register' : 'login'}`, { method: 'POST', body: JSON.stringify(form.value), headers: { Authorization: '' } }); localStorage.setItem('planner_token', data.token); user.value = data.user; await loadPlanner(); await loadGroups(); } catch (e) { error.value = e.message; } finally { loading.value = false; } }
async function createTask() { try { await request('/api/tasks', { method: 'POST', body: JSON.stringify(taskForm.value) }); taskForm.value = { title: '', deadline: '', priority: 'medium' }; await loadPlanner(); } catch (e) { error.value = e.message; } }
async function createEvent() { try { await request('/api/events', { method: 'POST', body: JSON.stringify(eventForm.value) }); eventForm.value = { title: '', starts_at: '', ends_at: '', is_busy: true }; await loadPlanner(); } catch (e) { error.value = e.message; } }
async function createSubtask(task) { try { await request(`/api/tasks/${task.id}/subtasks`, { method: 'POST', body: JSON.stringify({ ...subtaskForm.value, sequence: (task.subtasks?.length ?? 0) + 1 }) }); subtaskForm.value = { title: '', expected_minutes: 60 }; await loadPlanner(); selectedTask.value = tasks.value.find((item) => item.id === task.id); } catch (e) { error.value = e.message; } }
async function updateTaskStatus(task, status) { try { await request(`/api/tasks/${task.id}/status`, { method: 'PATCH', body: JSON.stringify({ status }) }); await loadPlanner(); } catch (e) { error.value = e.message; } }
async function updateSubtaskStatus(subtask) { try { await request(`/api/subtasks/${subtask.id}/status`, { method: 'PATCH', body: JSON.stringify({ status: subtask.status === 'completed' ? 'in_progress' : 'completed' }) }); await loadPlanner(); selectedTask.value = tasks.value.find((task) => task.id === selectedTask.value?.id); } catch (e) { error.value = e.message; } }
async function createPlan() { try { planPreview.value = await request('/api/planner/preview', { method: 'POST', body: JSON.stringify({ planning_start: new Date().toISOString().slice(0, 10) }) }); } catch (e) { error.value = e.message; } }
async function savePlan() { try { await request('/api/planner/save', { method: 'POST', body: JSON.stringify({ preview: planPreview.value.preview }) }); await loadPlanner(); planPreview.value = { ...planPreview.value, saved: true }; } catch (e) { error.value = e.message; } }
async function createGroup() { try { await request('/api/groups', { method: 'POST', body: JSON.stringify(groupForm.value) }); groupForm.value = { name: '', description: '' }; await loadGroups(); } catch (e) { error.value = e.message; } }
async function addGroupMember(group) { try { await request(`/api/groups/${group.id}/members`, { method: 'POST', body: JSON.stringify({ email: groupMemberEmail.value[group.id] }) }); groupMemberEmail.value[group.id] = ''; await loadGroups(); } catch (e) { error.value = e.message; } }
function openGroup(group) { currentView.value = 'groups'; selectedGroupId.value = group.id; }
function navigate(view) { if (view === 'settings') { settingsOpen.value = true; return; } currentView.value = view; }
function syncCalendarDays() { const date = new Date(calendarDate.value); const mondayOffset = (date.getDay() + 6) % 7; date.setDate(date.getDate() - mondayOffset); days.splice(0, days.length, ...Array.from({ length: 7 }, (_, index) => { const day = new Date(date); day.setDate(date.getDate() + index); return day.toLocaleDateString('lv-LV', { weekday: 'short', day: 'numeric' }); })); }
function moveCalendar(amount) { const next = new Date(calendarDate.value); next.setDate(next.getDate() + amount * 7); calendarDate.value = next; syncCalendarDays(); }
function setCalendarToday() { calendarDate.value = new Date(); syncCalendarDays(); }
function logout() { localStorage.removeItem('planner_token'); user.value = null; tasks.value = []; events.value = []; }
onMounted(async () => { applyPreferences(); if (token()) { try { user.value = await request('/api/user'); await loadPlanner(); await loadGroups(); } catch { logout(); } } });
</script>

<template>
    <main class="app-shell">
        <section v-if="!user" class="auth-card">
            <p class="eyebrow">Laika plānošana</p><h1>{{ isRegister ? 'Izveido savu kontu' : 'Laipni lūgta atpakaļ' }}</h1><p class="muted">Pārvaldi uzdevumus un ieplāno tiem izpildes laiku vienuviet.</p>
            <form @submit.prevent="submit"><label v-if="isRegister">Vārds<input v-model="form.name" required maxlength="100" /></label><label>E-pasts<input v-model="form.email" type="email" required maxlength="254" /></label><label>Parole<input v-model="form.password" type="password" required minlength="12" /></label><label v-if="isRegister">Paroles atkārtojums<input v-model="form.password_confirmation" type="password" required minlength="12" /></label><p v-if="error" class="error">{{ error }}</p><button :disabled="loading">{{ loading ? 'Lūdzu, uzgaidi...' : (isRegister ? 'Reģistrēties' : 'Pieslēgties') }}</button></form>
            <button class="link-button" @click="mode = isRegister ? 'login' : 'register'; error = ''">{{ isRegister ? 'Jau ir konts? Pieslēgties' : 'Vēl nav konta? Reģistrēties' }}</button>
        </section>
        <section v-else class="workspace" :data-view="currentView" :class="{ 'profile-mode': currentView === 'profile', 'sidebar-collapsed': sidebarCollapsed }">
            <header class="app-header">
                <div class="app-header-brand"><span class="brand-mark">◒</span><div><strong>Laika plānošana</strong><small>{{ currentView === 'calendar' ? 'Mans kalendārs' : currentView === 'tasks' ? 'Mani uzdevumi' : currentView === 'groups' ? 'Manas grupas' : 'Mans profils' }}</small></div></div>
                <nav class="app-header-actions" aria-label="Galvenā navigācija"><button class="header-nav" :class="{ active: currentView === 'calendar' }" @click="currentView = 'calendar'">Kalendārs</button><button class="header-nav" :class="{ active: currentView === 'tasks' }" @click="currentView = 'tasks'">Uzdevumi</button><button class="header-settings" :aria-expanded="settingsOpen" @click="settingsOpen = !settingsOpen">Iestatījumi</button><button v-if="currentView !== 'groups' && currentView !== 'profile'" class="header-primary" @click="document.querySelector('.editor-grid')?.scrollIntoView({ behavior: 'smooth' })">＋ Jauns uzdevums</button><button class="header-profile" @click="currentView = 'profile'" :aria-label="`Atvērt profilu: ${user.name}`">{{ user.name?.charAt(0)?.toUpperCase() }}</button></nav>
            </header>
            <AppSidebar :current-view="currentView" :groups="groups" :user="user" :collapsed="sidebarCollapsed" @navigate="navigate" @open-group="openGroup" @logout="logout" @toggle="sidebarCollapsed = !sidebarCollapsed" />
            <button class="floating-profile" @click="currentView = 'profile'" aria-label="Atvērt profilu">{{ user.name?.charAt(0)?.toUpperCase() }}</button>
            <button class="floating-settings" :aria-expanded="settingsOpen" @click="settingsOpen = !settingsOpen">Iestatījumi</button>
            <aside class="sidebar"><div class="brand"><span class="brand-mark">◒</span><span>Laika<br><strong>plānošana</strong></span></div><div class="side-group"><span class="side-label">DARBA VIETA</span><button class="side-link" :class="{ active: currentView === 'calendar' }" @click="currentView = 'calendar'">▦ <span>Kalendārs</span></button><button class="side-link" :class="{ active: currentView === 'tasks' }" @click="currentView = 'tasks'">□ <span>Uzdevumi</span></button><button class="side-link" :class="{ active: currentView === 'groups' }" @click="currentView = 'groups'">♧ <span>Grupas</span></button></div><div class="side-group"><span class="side-label">MANAS GRUPAS</span><button v-for="group in groups.slice(0, 2)" :key="group.id" class="side-link" :class="{ active: selectedGroupId === group.id }" @click="openGroup(group)">{{ group.name }}</button></div><div class="side-spacer"></div><div class="availability"><strong>Tavs darba laiks</strong><span>P.–Pk. 09:00–17:00</span></div><button class="side-link settings" @click="logout">↪ <span>Iziet</span></button></aside>
            <div class="main-content">
                <header class="topbar"><div><span class="section-kicker">{{ currentView === 'calendar' ? 'MANS KALENDĀRS' : 'DARBA VIETA' }}</span><h1>{{ currentView === 'tasks' ? 'Mani uzdevumi' : currentView === 'groups' ? 'Manas grupas' : 'Mana nedēļa' }}</h1><p>{{ currentView === 'tasks' ? 'Sakārto savus darbus un termiņus.' : currentView === 'groups' ? 'Kursa projekti un mācību grupas.' : '7.–13. decembris, 2026' }}</p></div><div class="top-actions"><button class="ghost" @click="currentView = 'calendar'">Šodien</button><button v-if="currentView !== 'groups'" class="primary" @click="document.querySelector('.editor-grid')?.scrollIntoView({ behavior: 'smooth' })">＋ Jauns uzdevums</button></div></header>
                <p v-if="error" class="error" role="alert">{{ error }}</p>
                <ProfilePanel v-if="currentView === 'profile'" :request="request" :user="user" />
                <WorkspacePlaceholder v-if="['overview', 'messages'].includes(currentView)" :view="currentView" />
                <KanbanBoard v-if="currentView === 'boards'" :request="request" />
                <CalendarToolbar v-if="currentView === 'calendar'" :label="calendarLabel" :view="calendarView" @today="setCalendarToday" @previous="moveCalendar(-1)" @next="moveCalendar(1)" @change-view="calendarView = $event" />
                <CalendarGrid v-if="currentView === 'calendar'" :view="calendarView" :date="calendarDate" :days="days" :times="times" :items="calendarItems" />
                <section v-if="settingsOpen" class="settings-panel" aria-label="Lietotnes iestatījumi">
                    <div class="settings-heading"><h2>Iestatījumi</h2><button class="icon-button" aria-label="Aizvērt iestatījumus" @click="settingsOpen = false">×</button></div>
                    <label>Tēma<select v-model="themeMode" @change="updatePreferences"><option value="system">Sistēmas iestatījumi</option><option value="light">Gaišā</option><option value="dark">Tumšā</option></select></label>
                    <fieldset class="theme-picker"><legend>Krāsu tēma</legend><div class="theme-options"><label v-for="theme in themeOptions" :key="theme.id" class="theme-option" :class="{ selected: themeName === theme.id }"><input v-model="themeName" type="radio" name="theme-name" :value="theme.id" @change="updatePreferences" /><span class="theme-swatch" :class="'theme-' + theme.id" aria-hidden="true"></span><span><strong>{{ theme.name }}</strong><small>{{ theme.description }}</small></span></label></div></fieldset>
                    <p class="muted">Iestatījumi tiek saglabāti šajā ierīcē.</p>
                </section>
                <section v-if="currentView === 'tasks'" class="tasks-view"><div v-if="!tasks.length" class="empty-state">Te vēl nav neviena uzdevuma.</div><div v-for="task in tasks" :key="task.id" class="task-card" :class="{ completed: task.status === 'completed' }"><div class="task-card-main"><button class="check-button" @click="updateTaskStatus(task, task.status === 'completed' ? 'in_progress' : 'completed')">{{ task.status === 'completed' ? '✓' : '○' }}</button><div><h3>{{ task.title }}</h3><p class="muted">Termiņš: {{ new Date(task.deadline).toLocaleString('lv-LV') }}</p><span class="priority" :class="task.priority">{{ task.priority === 'high' ? 'Augsta prioritāte' : task.priority === 'low' ? 'Zema prioritāte' : 'Vidēja prioritāte' }}</span></div></div><button class="ghost" @click="selectedTask = selectedTask?.id === task.id ? null : task">{{ selectedTask?.id === task.id ? 'Aizvērt' : 'Atvērt' }}</button><div v-if="selectedTask?.id === task.id" class="subtasks"><strong>Apakšuzdevumi</strong><p v-if="!task.subtasks?.length" class="muted">Apakšuzdevumu vēl nav.</p><label v-for="subtask in task.subtasks" :key="subtask.id" class="subtask-row"><input type="checkbox" :checked="subtask.status === 'completed'" @change="updateSubtaskStatus(subtask)" /> <span>{{ subtask.title }} ({{ subtask.expected_minutes }} min.)</span></label><form class="subtask-form" @submit.prevent="createSubtask(task)"><input v-model="subtaskForm.title" placeholder="Jauns apakšuzdevums" required /><input v-model.number="subtaskForm.expected_minutes" type="number" min="15" step="15" required /><button class="primary">Pievienot</button></form></div></div></section>
                <template v-else-if="currentView === 'calendar'"><section class="stats"><div><strong>3,5 h</strong><span>Ieplānots darbam</span></div><div><strong>{{ events.length || 4 }}</strong><span>Kalendāra notikumi</span></div><div><strong>{{ tasks.length || 1 }}</strong><span>Tuvākais termiņš</span></div></section><div class="filters"><button class="filter active">Visi kalendāri</button><button class="filter">Nedēļa</button><span class="legend"><i class="dot event-dot"></i> Notikums <i class="dot block-dot"></i> Darba bloks</span></div><section class="calendar"><div class="calendar-grid"><div class="calendar-corner"></div><div v-for="day in days" :key="day" class="day-head">{{ day }}</div><template v-for="(time, index) in times" :key="time"><div class="time-label">{{ time }}</div><div v-for="day in 7" :key="`${time}-${day}`" class="calendar-cell" :style="{ gridColumn: day + 1, gridRow: index + 2 }"></div></template><div v-for="item in calendarItems" :key="`${item.title}-${item.day}-${item.row}`" class="calendar-event" :class="item.kind" :style="{ gridColumn: item.day + 1, gridRow: `${item.row + 1} / span ${item.span}` }"><small>{{ item.kind === 'block' ? 'DARBA BLOKS' : 'NOTIKUMS' }} · {{ item.time }}</small><strong>{{ item.title }}</strong></div></div></section><div class="next-deadline"><span><small>NĀKAMAIS TERMIŅŠ</small><strong>Sagatavot prezentāciju</strong></span><span>Piektdien, 11. decembrī · 17:00</span><button class="next-link">Atvērt uzdevumu →</button></div></template>
                <section class="editor-grid"><div class="panel"><h2>Jauns uzdevums</h2><form @submit.prevent="createTask"><label>Nosaukums<input v-model="taskForm.title" required maxlength="100" /></label><label>Termiņš<input v-model="taskForm.deadline" type="datetime-local" required /></label><label>Prioritāte<select v-model="taskForm.priority"><option value="low">Zema</option><option value="medium">Vidēja</option><option value="high">Augsta</option></select></label><button class="primary">Pievienot uzdevumu</button></form></div><div class="panel"><h2>Jauns kalendāra notikums</h2><form @submit.prevent="createEvent"><label>Nosaukums<input v-model="eventForm.title" required maxlength="100" /></label><label>Sākums<input v-model="eventForm.starts_at" type="datetime-local" required /></label><label>Beigas<input v-model="eventForm.ends_at" type="datetime-local" required /></label><button class="primary">Pievienot notikumu</button></form></div><div class="panel"><h2>Izpildes plāns</h2><p class="muted">Automātiski sadala apakšuzdevumus brīvajā laikā.</p><button class="primary" @click="createPlan">Izveidot priekšskatījumu</button><button v-if="planPreview?.preview?.length && !planPreview.saved" class="primary save-plan" @click="savePlan">Saglabāt kalendārā</button><p v-if="planPreview" class="plan-warning">{{ planPreview.saved ? 'Plāns saglabāts kalendārā.' : `Neieplānotais laiks: ${planPreview.unplanned_minutes} min.` }}</p></div></section>
                <footer class="app-footer"><span>Laika plānošana</span><span>© 2026 · Kvalifikācijas darba lietotne</span></footer>
            </div>
        </section>
    </main>
                <section v-if="currentView === 'groups'" class="groups-panel"><div class="panel"><h2>Manas grupas</h2><p class="muted">Izveido kursa projektu vai mācību grupu kopīgam darbam.</p><form class="group-form" @submit.prevent="createGroup"><input v-model="groupForm.name" placeholder="Grupas nosaukums" required maxlength="100" /><textarea v-model="groupForm.description" placeholder="Īss apraksts" maxlength="2000"></textarea><button class="primary">Izveidot grupu</button></form></div><div class="group-list"><div v-if="!groups.length" class="empty-state">Grupu vēl nav.</div><article v-for="group in groups" :key="group.id" class="group-card" :class="{ selected: selectedGroupId === group.id }"><div><span class="section-kicker">KURSA PROJEKTS</span><h3>{{ group.name }}</h3><p class="muted">{{ group.description || 'Apraksts nav pievienots.' }}</p><button class="ghost group-open" @click="openGroup(group)">Atvērt grupu</button><div class="member-list"><strong>{{ group.members?.length ?? 0 }} dalībnieki</strong><span v-for="member in group.members" :key="member.id">{{ member.name }} ({{ member.email }})</span></div><form v-if="group.user_id === user.id" class="member-form" @submit.prevent="addGroupMember(group)"><input v-model="groupMemberEmail[group.id]" type="email" placeholder="Dalībnieka e-pasts" required /><button class="ghost">Pievienot</button></form><p v-else class="muted member-note">Tu esi pievienots šai grupai.</p></div></article></div></section>
</template>
