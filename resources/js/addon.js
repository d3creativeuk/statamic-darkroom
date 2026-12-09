import { markRaw } from 'vue';
import Index from './pages/darkroom/Index.vue';
import FieldDrawer from './components/FieldDrawer.vue';
import { http } from './composables/useHttp.js';

Statamic.booting(() => {
    Statamic.$inertia.register('darkroom/Index', Index);
    Statamic.$components.register('darkroom-field-drawer', FieldDrawer);

    // "Generate with Darkroom" on every Assets field, unless its blueprint
    // switches it off. It is only offered where the image could be saved: the
    // user may use Darkroom and upload to the field's container, and the field
    // takes uploads at all.
    Statamic.$fieldActions.add('assets-fieldtype', {
        // Read when the menu is built, once translations have loaded.
        get title() {
            return __('Generate with Darkroom');
        },
        icon: 'ai-sparks',
        quick: true,
        visible: ({ config, meta }) =>
            config?.darkroom !== false &&
            config?.allow_uploads !== false &&
            !!meta?.container?.can_upload &&
            Statamic.$permissions.has('use darkroom'),
        // A folder named after the entry's slug or id has nowhere to go
        // until that exists, as for uploads.
        disabled: ({ vm }) => !!vm?.hasPendingDynamicFolder,
        // The settings are fetched before the drawer opens, while the field
        // shows that it is busy, so the drawer opens ready to use.
        async run(field) {
            const handle = field.meta.container.id;
            let settings;

            try {
                settings = await http('GET', `${cp_url('darkroom/drawer')}?container=${encodeURIComponent(handle)}`);
            } catch (e) {
                Statamic.$toast.error(e.message);

                return;
            }

            const drawer = Statamic.$components.append('darkroom-field-drawer', {
                props: { field: markRaw({ ...field }), settings },
            });

            drawer.on('closed', () => Statamic.$components.destroy(drawer.id));
        },
    });
});
