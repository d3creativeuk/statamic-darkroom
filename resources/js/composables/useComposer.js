import { computed, reactive, watch } from 'vue';
import { usd, withInputImages } from './format.js';

// The settings someone last used are worth keeping between visits. The prompt
// and the batch size are not: batch size always starts at 1, so a reload can
// never quietly multiply what the next click costs.
const STORAGE_KEY = 'darkroom.settings';

function remembered() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
    } catch (e) {
        return {};
    }
}

/**
 * The prompt form's settings, shared by the Darkroom page and the drawer
 * opened from an Assets field, so both pull settings back to what a model can
 * do, remember the same choices and estimate the same price.
 *
 * `remember` lists the settings kept between visits. The drawer leaves out
 * the container and folder, which come from the field; it only adds to what
 * is stored, so it never changes where the page saves.
 */
export function useComposer({ models, fileTypes, defaults, remember, containers = null, instructions, referenceCount }) {
    const form = reactive({
        prompt: '',
        batchSize: 1,
        instruction: defaults.instruction ?? null,
        ...Object.fromEntries(remember.map((key) => [key, defaults[key]])),
        ...Object.fromEntries(Object.entries(remembered()).filter(([key]) => remember.includes(key))),
    });

    const model = computed(() => models.find((candidate) => candidate.id === form.model) ?? models[0]);

    /**
     * Pull every setting back to something the chosen model and this site can
     * actually do. Runs on load, when the model changes and when a saved prompt
     * is loaded, since any of those can leave a value that no longer applies.
     */
    function reconcile() {
        if (!models.some((candidate) => candidate.id === form.model)) {
            form.model = defaults.model;
        }

        const qualities = model.value.qualities.map((quality) => quality.value);

        if (!qualities.includes(form.quality)) {
            form.quality = qualities.includes(defaults.quality) ? defaults.quality : qualities[0];
        }

        if (!model.value.aspectRatios.includes(form.aspectRatio)) {
            form.aspectRatio = model.value.aspectRatios.includes(defaults.aspectRatio)
                ? defaults.aspectRatio
                : model.value.aspectRatios[0];
        }

        if (!fileTypes.some((type) => type.value === form.fileType)) {
            form.fileType = defaults.fileType;
        }

        if (containers && !containers.some((container) => container.handle === form.container)) {
            form.container = defaults.container;
            form.folder = defaults.folder;
        }

        if (form.instruction && !instructions().some((instruction) => instruction.id === form.instruction)) {
            form.instruction = null;
        }
    }

    reconcile();

    watch(() => form.model, reconcile);

    watch(
        () => remember.map((key) => form[key]),
        () => {
            try {
                localStorage.setItem(
                    STORAGE_KEY,
                    JSON.stringify({ ...remembered(), ...Object.fromEntries(remember.map((key) => [key, form[key]])) }),
                );
            } catch (e) {
                // Private browsing, or storage is full. Nothing depends on it.
            }
        },
    );

    const price = computed(() => model.value.qualities.find((quality) => quality.value === form.quality)?.price ?? null);

    // Google bills each image sent with the prompt too, once per image generated.
    const listPriceNote = computed(() => {
        if (price.value === null) {
            return null;
        }

        const count = referenceCount.value;
        const total = usd(withInputImages(model.value, price.value, count) * form.batchSize);
        const sent = count === 1 ? __('1 reference image') : __(':n reference images', { n: count });

        if (count) {
            return form.batchSize > 1
                ? __('About :total USD for :n images, with :sent, at Google’s list price.', { total, n: form.batchSize, sent })
                : __('About :total USD with :sent, at Google’s list price.', { total, sent });
        }

        return form.batchSize > 1
            ? __('About :total USD for :n images at Google’s list price.', { total, n: form.batchSize })
            : __('About :total USD at Google’s list price.', { total });
    });

    // The model's thinking is billed on top. How much varies from image to
    // image, so it is left out of the estimate and counted in Spend from what
    // Google reports.
    const costNote = computed(() => {
        const note = listPriceNote.value;

        return note === null ? null : `${note} ${__('Thinking is billed on top, usually under a cent for a new image, and shows in Spend.')}`;
    });

    return { form, model, reconcile, costNote };
}
