<script setup>
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    request: { type: Function, required: true },
});

const boards = ref([]);
const tasks = ref([]);
const selectedBoardId = ref(null);
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const notice = ref('');
const draggingTask = ref(null);
const boardForm = ref({ name: '', description: '', background: 'forest' });

const selectedBoard = computed(() => boards.value.find((board) => board.id === selectedBoardId.value) ?? null);
const unassignedTasks = computed(() => tasks.value.filter((task) => !task.board_id));

function columnTasks(column) {
    return (selectedBoard.value?.tasks ?? [])
        .filter((task) => task.board_column === column.key)
        .sort((a, b) => (a.board_position ?? 0) - (b.board_position ?? 0));
}

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const [boardData, plannerData] = await Promise.all([
            props.request('/api/boards'),
            props.request('/api/planner'),
        ]);
        boards.value = boardData.boards ?? [];
        tasks.value = plannerData.tasks ?? [];
        if (!selectedBoardId.value && boards.value.length) selectedBoardId.value = boards.value[0].id;
        if (selectedBoardId.value && !boards.value.some((board) => board.id === selectedBoardId.value)) {
            selectedBoardId.value = boards.value[0]?.id ?? null;
        }
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
}

async function createBoard() {
    if (!boardForm.value.name.trim()) return;
    saving.value = true;
    error.value = '';
    try {
        const board = await props.request('/api/boards', { method: 'POST', body: JSON.stringify(boardForm.value) });
        boardForm.value = { name: '', description: '', background: 'forest' };
        await load();
        selectedBoardId.value = board.id;
        notice.value = 'Dēlis izveidots.';
    } catch (exception) {
        error.value = exception.message;
    } finally {
        saving.value = false;
    }
}

async function attachTask(task, column = 'todo') {
    if (!selectedBoard.value || !task) return;
    try {
        await props.request(`/api/boards/${selectedBoard.value.id}/tasks/${task.id}`, {
            method: 'POST',
            body: JSON.stringify({ column }),
        });
        await load();
        notice.value = 'Uzdevums pievienots dēlim.';
    } catch (exception) {
        error.value = exception.message;
    }
}

async function moveTask(task, column, position = 0) {
    if (!selectedBoard.value) return;
    try {
        await props.request(`/api/boards/${selectedBoard.value.id}/tasks/${task.id}`, {
            method: 'PATCH',
            body: JSON.stringify({ column, position }),
        });
        await load();
        notice.value = 'Kartītes statuss atjaunināts.';
    } catch (exception) {
        error.value = exception.message;
    }
}

function startDrag(task) {
    draggingTask.value = task;
}

async function dropTask(column) {
    if (!draggingTask.value) return;
    const position = columnTasks(column).length;
    const task = draggingTask.value;
    draggingTask.value = null;
    await moveTask(task, column.key, position);
}

async function deleteBoard() {
    if (!selectedBoard.value || !window.confirm('Vai tiešām dzēst šo dēli? Uzdevumi netiks dzēsti.')) return;
    try {
        await props.request(`/api/boards/${selectedBoard.value.id}`, { method: 'DELETE' });
        selectedBoardId.value = null;
        await load();
        notice.value = 'Dēlis dzēsts.';
    } catch (exception) {
        error.value = exception.message;
    }
}

onMounted(load);
</script>

<template>
    <section class="kanban-view" aria-labelledby="kanban-title">
        <div class="kanban-header">
            <div>
                <span class="section-kicker">DARBA VIETA</span>
                <h1 id="kanban-title">Uzdevumu dēļi</h1>
                <p class="muted">Sakārto uzdevumus pa darba posmiem.</p>
            </div>
            <div v-if="boards.length" class="kanban-controls">
                <label class="sr-only" for="board-select">Izvēlēties dēli</label>
                <select id="board-select" v-model="selectedBoardId">
                    <option v-for="board in boards" :key="board.id" :value="board.id">{{ board.name }}</option>
                </select>
                <button class="ghost danger-button" type="button" @click="deleteBoard">Dzēst dēli</button>
            </div>
        </div>

        <p v-if="error" class="error" role="alert">{{ error }}</p>
        <p v-if="notice" class="success-message" role="status">{{ notice }}</p>

        <form v-if="!boards.length && !loading" class="panel kanban-create" @submit.prevent="createBoard">
            <h2>Izveido savu pirmo dēli</h2>
            <p class="muted">Piemēram, kvalifikācijas darba izstrādes plānam.</p>
            <div class="form-grid">
                <label>Nosaukums<input v-model="boardForm.name" maxlength="100" required /></label>
                <label>Apraksts<textarea v-model="boardForm.description" maxlength="2000" rows="2"></textarea></label>
            </div>
            <button class="primary" :disabled="saving">{{ saving ? 'Saglabā...' : 'Izveidot dēli' }}</button>
        </form>

        <div v-if="selectedBoard && !loading" class="kanban-content">
            <div class="kanban-add-task panel">
                <label for="kanban-task">Pievienot dēlim esošu uzdevumu</label>
                <select id="kanban-task" @change="attachTask(unassignedTasks.find((task) => String(task.id) === $event.target.value))">
                    <option value="">Izvēlies uzdevumu...</option>
                    <option v-for="task in unassignedTasks" :key="task.id" :value="task.id">{{ task.title }}</option>
                </select>
                <span v-if="!unassignedTasks.length" class="muted">Visi uzdevumi jau ir dēļos.</span>
            </div>
            <div class="kanban-columns" aria-label="Kanban kolonnas">
                <article v-for="column in selectedBoard.columns" :key="column.key" class="kanban-column" @dragover.prevent @drop="dropTask(column)">
                    <header class="kanban-column-header"><h2>{{ column.name }}</h2><span>{{ columnTasks(column).length }}</span></header>
                    <div class="kanban-dropzone" :class="{ 'is-dragging-over': draggingTask }">
                        <article v-for="task in columnTasks(column)" :key="task.id" class="kanban-card" draggable="true" @dragstart="startDrag(task)" @dragend="draggingTask = null">
                            <span class="kanban-card-priority" :class="`priority-${task.priority}`">{{ task.priority === 'high' ? 'Augsta' : task.priority === 'low' ? 'Zema' : 'Vidēja' }}</span>
                            <h3>{{ task.title }}</h3>
                            <p v-if="task.description" class="muted">{{ task.description }}</p>
                            <label class="kanban-move-label">Pārvietot
                                <select :value="task.board_column" @change="moveTask(task, $event.target.value, 0)">
                                    <option v-for="option in selectedBoard.columns" :key="option.key" :value="option.key">{{ option.name }}</option>
                                </select>
                            </label>
                        </article>
                        <p v-if="!columnTasks(column).length" class="kanban-empty">Ievilkt kartīti šeit</p>
                    </div>
                </article>
            </div>
        </div>
        <p v-if="loading" class="muted" aria-live="polite">Ielādē dēļus...</p>
    </section>
</template>
