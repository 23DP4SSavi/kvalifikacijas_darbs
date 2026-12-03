<script setup>
import { onMounted, ref } from 'vue';

const props = defineProps({
    request: { type: Function, required: true },
    user: { type: Object, required: true },
});

const profile = ref({ ...props.user });
const stats = ref({ completed: 0, incomplete: 0, overdue: 0 });
const quote = ref(null);
const loading = ref(true);
const saving = ref(false);
const message = ref('');
const error = ref('');

async function loadProfile() {
    loading.value = true;
    try {
        const data = await props.request('/api/profile');
        profile.value = { ...profile.value, ...data.user };
        stats.value = data.stats;
        quote.value = data.quote;
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
}

async function saveProfile() {
    saving.value = true;
    message.value = '';
    error.value = '';
    try {
        const data = await props.request('/api/profile', { method: 'PATCH', body: JSON.stringify({
            name: profile.value.name,
            bio: profile.value.bio,
            locale: profile.value.locale ?? 'lv',
            notifications_enabled: Boolean(profile.value.notifications_enabled),
            work_day_start: String(profile.value.work_day_start ?? '09:00').slice(0, 5),
            work_day_end: String(profile.value.work_day_end ?? '17:00').slice(0, 5),
            daily_work_limit_minutes: Number(profile.value.daily_work_limit_minutes ?? 480),
        }) });
        profile.value = { ...profile.value, ...data.user };
        message.value = data.message;
    } catch (exception) {
        error.value = exception.message;
    } finally {
        saving.value = false;
    }
}

onMounted(loadProfile);
</script>

<template>
    <section class="profile-view" aria-labelledby="profile-title">
        <div v-if="loading" class="empty-state">Ielādē profilu...</div>
        <template v-else>
            <div class="profile-grid">
                <article class="panel profile-intro">
                    <div class="profile-avatar" aria-hidden="true">{{ profile.name?.charAt(0)?.toUpperCase() }}</div>
                    <h2 id="profile-title">{{ profile.name }}</h2>
                    <p class="muted">{{ profile.email }}</p>
                    <p v-if="quote" class="profile-quote">“{{ quote.text }}”</p>
                </article>
                <article class="panel profile-stats" aria-labelledby="stats-title">
                    <h2 id="stats-title">Tava statistika</h2>
                    <div class="profile-stat-list">
                        <div><strong>{{ stats.completed }}</strong><span>Pabeigti uzdevumi</span></div>
                        <div><strong>{{ stats.incomplete }}</strong><span>Neizpildīti uzdevumi</span></div>
                        <div><strong>{{ stats.overdue }}</strong><span>Nokavēti uzdevumi</span></div>
                    </div>
                </article>
            </div>
            <form class="panel profile-form" @submit.prevent="saveProfile">
                <div class="profile-form-heading"><div><h2>Profila iestatījumi</h2><p class="muted">Atjaunini informāciju un savu darba ritmu.</p></div><span v-if="message" class="success" role="status">{{ message }}</span></div>
                <div class="profile-form-grid">
                    <label>Vārds<input v-model="profile.name" required maxlength="100" /></label>
                    <label>Valoda<select v-model="profile.locale"><option value="lv">Latviešu</option><option value="en">English</option><option value="et">Eesti</option><option value="lt">Lietuvių</option></select></label>
                    <label class="profile-wide">Par sevi<textarea v-model="profile.bio" maxlength="1000" rows="3" placeholder="Īss apraksts par tevi"></textarea></label>
                    <label>Darba sākums<input v-model="profile.work_day_start" type="time" required /></label>
                    <label>Darba beigas<input v-model="profile.work_day_end" type="time" required /></label>
                    <label>Dienas slodze (minūtes)<input v-model.number="profile.daily_work_limit_minutes" type="number" min="60" max="1440" step="15" required /></label>
                </div>
                <label class="profile-checkbox"><input v-model="profile.notifications_enabled" type="checkbox" /> Saņemt paziņojumus par tuvojošiem termiņiem</label>
                <p v-if="error" class="error" role="alert">{{ error }}</p>
                <button class="primary" :disabled="saving">{{ saving ? 'Saglabā...' : 'Saglabāt izmaiņas' }}</button>
            </form>
        </template>
    </section>
</template>

<style scoped>
.profile-view { display: grid; gap: 24px; }
.profile-grid { display: grid; grid-template-columns: minmax(220px, .7fr) minmax(300px, 1.3fr); gap: 24px; }
.profile-intro { text-align: center; }
.profile-avatar { display: grid; place-items: center; width: 72px; height: 72px; margin: 0 auto 16px; border-radius: 50%; background: var(--accent); color: var(--accent-foreground); font-size: 30px; font-weight: 800; }
.profile-quote { margin: 24px 0 0; padding: 16px; border-left: 3px solid var(--accent); color: var(--text); font-style: italic; text-align: left; }
.profile-stat-list { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 24px; }
.profile-stat-list div { display: grid; gap: 6px; padding: 16px; border: 1px solid var(--border); border-radius: 12px; }
.profile-stat-list strong { color: var(--accent); font-size: 28px; }
.profile-stat-list span { color: var(--text-muted); font-size: 13px; }
.profile-form { display: grid; gap: 20px; }
.profile-form-heading { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; }
.profile-form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.profile-wide { grid-column: 1 / -1; }
.profile-checkbox { display: flex; flex-direction: row; align-items: center; gap: 10px; }
.profile-checkbox input { width: 18px; height: 18px; }
.success { color: var(--success-text); font-weight: 700; }
@media (max-width: 760px) { .profile-grid, .profile-form-grid { grid-template-columns: 1fr; } .profile-wide { grid-column: auto; } .profile-stat-list { grid-template-columns: 1fr; } .profile-form-heading { display: grid; } }
</style>
