<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Alert, Button, Card, Description, Field, Select, Stack, Textarea } from '@statamic/cms/ui';
import ControlsBar from './ControlsBar.vue';
import FolderPicker from './FolderPicker.vue';
import ReferenceImages from './ReferenceImages.vue';
import ReferencePicker from './ReferencePicker.vue';
import ResultsGrid from './ResultsGrid.vue';
import { forgetDrawer, registerDrawer } from '../composables/fieldDrawers.js';
import { escapeHtml } from '../composables/format.js';
import { useComposer } from '../composables/useComposer.js';
import { useGeneration, workingBatches } from '../composables/useGeneration.js';
import { useReferences } from '../composables/useReferences.js';

/**
 * Darkroom in a drawer, opened from an Assets field in an entry. Generates
 * the same way as the Darkroom page, then saves the chosen image into the
 * field's own container and folder and adds it to the field.
 *
 * Saving finishes on the server after the request, and the drawer can be
 * closed before it does. The polling lives here rather than inside the Stack,
 * whose contents go when it closes, and this component stays mounted, out of
 * sight, until every image on its way to the field has arrived.
 */
const props = defineProps({
    // The field action's payload: the field's component, value, config and
    // meta, and its update function. Raw, so Vue leaves the component alone.
    field: { type: Object, required: true },
    // From darkroom/drawer: the same settings the Darkroom page is given.
    settings: { type: Object, required: true },
});

const emit = defineEmits(['closed']);

const open = ref(true);
const stackClosed = ref(false);
const instructionList = computed(() => props.settings.instructions);

const references = useReferences({ url: props.settings.urls.references, limits: props.settings.limits });
const referencePicking = ref(false);

const { form, costNote } = useComposer({
    models: props.settings.models,
    fileTypes: props.settings.fileTypes,
    defaults: props.settings.defaults,
    // Where it is saved comes from the field, so that is not remembered.
    remember: ['model', 'aspectRatio', 'quality', 'fileType'],
    instructions: () => instructionList.value,
    referenceCount: computed(() => references.list.value.length),
});

const submitting = ref(false);
const acting = ref(false);

// The field, read live: its value and folder can change while the drawer is
// open (a slug typed into an entry moves a dynamic folder, for instance).
const vm = props.field.vm;
const container = props.settings.container;
const fieldName = props.field.config?.display || props.field.handle;

const maxFiles = (() => {
    const max = parseInt(props.field.config?.max_files, 10);

    return max > 0 ? max : Infinity;
})();

function currentIds() {
    const value = vm?.value ?? props.field.value;

    return Array.isArray(value) ? [...value] : [];
}

// As the Assets field works it out, with slashes trimmed for the server.
const folder = computed(() => String(vm?.folder ?? props.field.config?.folder ?? '').replace(/^\/+|\/+$/g, ''));

const where = computed(() => [container.title, ...folder.value.split('/').filter(Boolean)].join(' / '));

// As core's Assets field decides it: a field restricted to its folder, or
// using a folder named after the entry, only ever looks in that folder, so
// images go straight there. Any other field lets them go anywhere in its
// container, chosen in the same folder picker as the Darkroom page.
const restricted = computed(() => !!(vm?.restrictNavigation ?? (props.field.config?.restrict || props.field.config?.dynamic)));
const canPick = computed(() => !restricted.value && props.settings.containers?.length > 0);

// The picker opens where the last image from this drawer went, or the
// field's own folder the first time.
const picker = reactive({ open: false, item: null, draft: null, folder: null });

// Images being saved for the field, by their save URL. A field that holds one
// image has it replaced; any other takes images until it is full.
const incoming = reactive(new Set());

const room = computed(() => (maxFiles === Infinity ? Infinity : maxFiles - currentIds().length - incoming.size));
const canAdd = computed(() => maxFiles === 1 || room.value > 0);

const saveText = computed(() => {
    const text = maxFiles === 1 && currentIds().length ? __('Replace image in field') : __('Add to field');

    return canPick.value ? `${text}…` : text;
});

const fullNote = computed(() => {
    if (canAdd.value) {
        return null;
    }

    return maxFiles === 1
        ? null
        : __('This field holds at most :max images and is full. Remove one from the field to add another.', { max: maxFiles });
});

function attach(id) {
    const ids = currentIds();
    const next = maxFiles === 1 ? [id] : ids.includes(id) ? ids : [...ids, id];

    // The Assets field loads the details of any id it has not seen, so the
    // new image appears in it straight away.
    props.field.update(next);
}

const { batches, running, save, generate, retry, discard, discardBatch } = useGeneration({
    initial: props.settings.batches,
    url: props.settings.urls.batches,
    interval: props.settings.limits.pollInterval,
    onChange(item, before) {
        if (!incoming.has(item.urls.save)) {
            return;
        }

        if (item.status === 'saved' && item.asset?.id) {
            incoming.delete(item.urls.save);
            attach(item.asset.id);

            Statamic.$toast.success(
                __('Added :path to :field.', { path: escapeHtml(item.asset.path ?? ''), field: escapeHtml(fieldName) }),
            );
        } else if (before === 'saving' && item.status !== 'saving') {
            // The save failed. The card shows why while the drawer is open;
            // once it is closed, a toast is the only way to say so.
            incoming.delete(item.urls.save);

            if (!open.value) {
                Statamic.$toast.error(item.saveError ?? __('The image could not be saved.'));
            }
        }

        finish();
    },
});

const working = computed(() => workingBatches(batches.value));

const ready = computed(() => props.settings.configured);

// The same rule as the page: a few batches can generate at once, and the
// server refuses one more.
const full = computed(() => running.value >= props.settings.limits.maxInFlight);

const canGenerate = computed(
    () => ready.value && form.prompt.trim() !== '' && !full.value && !submitting.value && !references.pending.value,
);

const generateLabel = computed(() => {
    if (full.value) {
        return __('Generating…');
    }

    return form.batchSize > 1 ? __('Generate :n images', { n: form.batchSize }) : __('Generate');
});

const busyNote = computed(() =>
    full.value && props.settings.limits.maxInFlight > 1
        ? __(':count generations are running, the most at once. Generate again when one finishes.', { count: running.value })
        : null,
);

const NONE = '__none';

const instructionOptions = computed(() => [
    { value: NONE, label: __('None') },
    ...instructionList.value.map((instruction) => ({
        value: instruction.id,
        label: instruction.default ? `${instruction.title} (${__('default')})` : instruction.title,
    })),
]);

const instruction = computed({
    get: () => form.instruction ?? NONE,
    set: (value) => (form.instruction = value === NONE ? null : value),
});

async function submit() {
    if (!canGenerate.value) {
        return;
    }

    submitting.value = true;

    const sent = form.prompt;

    try {
        await generate({
            prompt: sent,
            model: form.model,
            quality: form.quality,
            aspect_ratio: form.aspectRatio,
            batch_size: form.batchSize,
            file_type: form.fileType,
            container: container.handle,
            folder: folder.value,
            instruction: form.instruction,
            references: references.ids.value,
        });

        // As on the page: the box is emptied for the next prompt, unless
        // something new was typed while the request was on its way.
        if (form.prompt === sent) {
            form.prompt = '';
        }
    } catch (e) {
        const expired = Object.keys(e.errors ?? {}).some((key) => key.startsWith('references')) ? await references.dropExpired() : 0;

        Statamic.$toast.error(
            expired
                ? __(':n reference images had expired and were taken out. Add them again, or generate without them.', { n: expired })
                : e.message,
        );
    } finally {
        submitting.value = false;
    }
}

async function act(action, ...args) {
    acting.value = true;

    try {
        await action(...args);
    } catch (e) {
        Statamic.$toast.error(e.message);
    } finally {
        acting.value = false;
    }
}

function use(item, draft) {
    if (!canAdd.value) {
        return;
    }

    if (!canPick.value) {
        store(item, draft, folder.value);

        return;
    }

    Object.assign(picker, { open: true, item, draft });
}

function picked({ folder: chosen }) {
    const { item, draft } = picker;

    Object.assign(picker, { open: false, item: null, draft: null, folder: chosen });

    store(item, draft, chosen);
}

async function store(item, draft, target) {
    incoming.add(item.urls.save);
    acting.value = true;

    try {
        await save(item, { ...draft, container: container.handle, folder: target });

        // A field that holds one image is done with the drawer once it has
        // been chosen. The image arrives in the field when the save finishes.
        if (maxFiles === 1) {
            open.value = false;
        }
    } catch (e) {
        incoming.delete(item.urls.save);
        Statamic.$toast.error(e.message);
    } finally {
        acting.value = false;
    }
}

// Files dropped anywhere on the prompt card become reference images, as on
// the page.
const dropping = ref(0);
const carriesFiles = (event) => [...(event.dataTransfer?.types ?? [])].includes('Files');

function dragEnter(event) {
    if (carriesFiles(event)) {
        dropping.value++;
    }
}

function dragOver(event) {
    if (carriesFiles(event)) {
        event.preventDefault();
    }
}

function dragLeave(event) {
    if (carriesFiles(event)) {
        dropping.value = Math.max(0, dropping.value - 1);
    }
}

function drop(event) {
    if (!carriesFiles(event)) {
        return;
    }

    event.preventDefault();
    dropping.value = 0;

    if (ready.value) {
        references.add(event.dataTransfer.files);
    }
}

// The page's progress bar runs while an image is still on its way to the
// field after the drawer has closed, so it is clear something is happening.
const progressKey = `darkroom-field-${Math.random().toString(36).slice(2)}`;

watch(
    () => !open.value && incoming.size > 0,
    (waiting) => Statamic.$progress.loading(progressKey, waiting),
);

// The field shows a spinner beside its Darkroom button while images are on
// their way to it, and either button opens this drawer again rather than a
// second one.
const entry = reactive({
    saving: 0,
    show() {
        stackClosed.value = false;
        open.value = true;
    },
});

registerDrawer(vm, entry);

watch(
    () => incoming.size,
    (count) => (entry.saving = count),
);

onBeforeUnmount(() => {
    Statamic.$progress.loading(progressKey, false);
    forgetDrawer(vm, entry);
});

function finish() {
    if (stackClosed.value && incoming.size === 0) {
        emit('closed');
    }
}

function closed() {
    // Opened again while it was still sliding away.
    if (open.value) {
        return;
    }

    stackClosed.value = true;

    finish();
}
</script>

<template>
    <Stack v-model:open="open" size="half" :title="__('Darkroom')" icon="ai-sparks" @closed="closed">
        <div class="dr-drawer">
            <Alert
                v-if="!settings.configured"
                variant="warning"
                :heading="__('No API key')"
                :text="__('Add GEMINI_API_KEY to your .env file to start generating images.')"
            />

            <Description class="dr-drawer-where">
                {{
                    canPick
                        ? __('Images are added to :field. You choose where in :container they are saved.', { field: fieldName, container: container.title })
                        : __('Images are saved to :where and added to :field.', { where, field: fieldName })
                }}
                <a :href="settings.urls.page" target="_blank" rel="noopener" class="dr-drawer-link">
                    {{ __('Open Darkroom') }}
                </a>
            </Description>

            <Card
                :class="{ 'dr-dropping': dropping > 0 }"
                @dragenter="dragEnter"
                @dragover="dragOver"
                @dragleave="dragLeave"
                @drop="drop"
            >
                <Textarea
                    v-model="form.prompt"
                    :rows="5"
                    :disabled="!ready"
                    :maxlength="settings.limits.prompt"
                    :placeholder="__('Describe the image you want')"
                    autofocus
                    @keydown.meta.enter="submit"
                    @keydown.ctrl.enter="submit"
                />

                <ReferenceImages
                    class="dr-drawer-section"
                    :list="references.list.value"
                    :max="references.max.value"
                    :can-choose="settings.pickContainers.length > 0"
                    @add="references.add($event)"
                    @choose="referencePicking = true"
                    @remove="references.remove($event)"
                />

                <Field v-if="instructionList.length" :label="__('System instruction')" class="dr-drawer-section">
                    <Select v-model="instruction" :options="instructionOptions" :disabled="!ready" />
                </Field>

                <ControlsBar
                    v-model:model="form.model"
                    v-model:aspect-ratio="form.aspectRatio"
                    v-model:quality="form.quality"
                    v-model:batch-size="form.batchSize"
                    v-model:file-type="form.fileType"
                    :models="settings.models"
                    :file-types="settings.fileTypes"
                    :batch-max="settings.limits.batchMax"
                    :disabled="!ready"
                />

                <div class="dr-drawer-generate">
                    <Description v-if="busyNote" class="dr-drawer-note">{{ busyNote }}</Description>
                    <Description v-else-if="costNote" class="dr-drawer-note">{{ costNote }}</Description>
                    <Button variant="primary" :loading="submitting" :disabled="!canGenerate" @click="submit">
                        {{ generateLabel }}
                    </Button>
                </div>
            </Card>

            <Alert v-if="fullNote" variant="warning" :text="fullNote" />

            <ResultsGrid
                v-for="batch in working"
                :key="batch.id"
                :batch="batch"
                :file-types="settings.fileTypes"
                :busy="acting"
                :retention-hours="settings.retentionHours"
                :save-text="saveText"
                :can-save="canAdd"
                :can-save-all="false"
                @save="use"
                @retry="(item) => act(retry, item)"
                @discard="(item) => act(discard, item)"
                @discard-batch="(target) => act(discardBatch, target)"
            />
        </div>
    </Stack>

    <FolderPicker
        v-if="canPick"
        v-model:open="picker.open"
        :containers="settings.containers"
        :container="container.handle"
        :folder="picker.folder ?? folder"
        :folders-url="settings.urls.folders"
        @choose="picked"
    />

    <ReferencePicker
        v-model:open="referencePicking"
        :containers="settings.pickContainers"
        :room="references.room.value"
        @choose="references.attach($event)"
    />
</template>

<style scoped>
.dr-drawer {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.dr-drawer-where {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.5rem 1rem;
}

.dr-drawer-link {
    text-decoration: underline;
    text-underline-offset: 2px;
}

.dr-drawer-section {
    margin-top: 1.25rem;
}

.dr-drawer-generate {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 1rem;
    margin-top: 1.25rem;
}

/* As on the page: the note takes whatever the button leaves, so the two
   share a row and the text only wraps under the button when space is short. */
.dr-drawer-note {
    flex: 1 1 16rem;
    min-width: 0;
    text-align: left;
}

.dr-drawer-generate > :last-child {
    flex: none;
    margin-left: auto;
}

/* Files are being dragged over the card: dropping them adds references. */
.dr-dropping {
    outline: 2px dashed var(--theme-color-primary, currentColor);
    outline-offset: 4px;
}
</style>
