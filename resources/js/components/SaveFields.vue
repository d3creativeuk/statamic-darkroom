<script setup>
import { Button, Input, Select } from '@statamic/cms/ui';
import { slugify } from '../composables/format.js';

/**
 * What an image is saved as: its filename, file type and alt text, with a
 * button that asks a text model to write the alt text. Shared by the result
 * cards and the Revise panel's rounds.
 */
defineProps({
    fileTypes: { type: Array, required: true },
    // The image is being saved, so nothing can change.
    disabled: { type: Boolean, default: false },
    // Something else is happening on the page, so no new request starts.
    busy: { type: Boolean, default: false },
    writingAlt: { type: Boolean, default: false },
});

const emit = defineEmits(['alt']);

const filename = defineModel('filename', { type: String });
const alt = defineModel('alt', { type: String });
const fileType = defineModel('fileType', { type: String });
</script>

<template>
    <div class="dr-save-name">
        <!-- Made URL-safe as it is typed or pasted, the way it will be saved. -->
        <Input
            :model-value="filename"
            size="sm"
            :aria-label="__('Filename')"
            :placeholder="__('Filename')"
            :disabled="disabled"
            maxlength="120"
            @update:model-value="(value) => (filename = slugify(value))"
            @focusout="filename = slugify(filename, { trim: true })"
        />
        <Select
            v-model="fileType"
            class="dr-save-type"
            size="sm"
            :options="fileTypes"
            :aria-label="__('File type')"
            :disabled="disabled"
        />
    </div>

    <div class="dr-save-alt">
        <Input
            v-model="alt"
            size="sm"
            :aria-label="__('Alt text')"
            :placeholder="__('Alt text')"
            :disabled="disabled || writingAlt"
            maxlength="500"
        />
        <Button size="sm" icon="ai-sparks" :loading="writingAlt" :disabled="disabled || busy" @click="emit('alt')">
            {{ alt ? __('Rewrite') : __('Write') }}
        </Button>
    </div>
</template>

<style scoped>
.dr-save-name,
.dr-save-alt {
    display: flex;
    gap: 0.5rem;
}

.dr-save-name > :first-child,
.dr-save-alt > :first-child {
    flex: 1 1 auto;
    min-width: 0;
}

.dr-save-type {
    flex: 0 0 6.5rem;
}
</style>
