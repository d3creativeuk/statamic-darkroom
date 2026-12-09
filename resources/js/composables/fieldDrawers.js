import { reactive } from 'vue';

/**
 * The entry drawers that are still around, by the Assets field they belong
 * to (the field's component). A drawer stays mounted after it is closed until
 * the images it is saving have reached the field, and the field's actions
 * read this to show that and to open the same drawer again.
 *
 * Reactive, so the field's action buttons follow it.
 */
const drawers = reactive(new Map());

export function drawerFor(vm) {
    return vm ? drawers.get(vm) : undefined;
}

export function registerDrawer(vm, entry) {
    if (vm) {
        drawers.set(vm, entry);
    }
}

export function forgetDrawer(vm, entry) {
    if (vm && drawers.get(vm) === entry) {
        drawers.delete(vm);
    }
}
