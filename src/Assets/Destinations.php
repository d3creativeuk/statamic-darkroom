<?php

namespace D3Creative\Darkroom\Assets;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Statamic\Assets\AssetUploader;
use Statamic\Contracts\Assets\Asset as AssetContract;
use Statamic\Contracts\Assets\AssetContainer as AssetContainerContract;
use Statamic\Facades\AssetContainer;
use Statamic\Fields\Field;

/**
 * Where a generated image is allowed to go: the asset containers a user may
 * upload to, and the folders inside them. Also the containers a user may
 * choose reference images from.
 */
class Destinations
{
    /**
     * @return Collection<int, AssetContainerContract>
     */
    public function containersFor($user): Collection
    {
        return AssetContainer::all()
            ->filter(fn ($container) => $this->allows($user, $container))
            ->values();
    }

    public function find($user, ?string $handle): ?AssetContainerContract
    {
        $container = $handle ? AssetContainer::findByHandle($handle) : null;

        return $container && $this->allows($user, $container) ? $container : null;
    }

    public function allows($user, AssetContainerContract $container): bool
    {
        return $user && Gate::forUser($user)->allows('store', [AssetContract::class, $container]);
    }

    /**
     * Every folder in the container, as paths without slashes at either end,
     * in natural order. Read fresh each time, so a folder created a moment ago
     * in the asset browser is included.
     *
     * @return array<int, string>
     */
    public function folders(AssetContainerContract $container): array
    {
        return $container->folders()
            ->map(fn ($path) => trim((string) $path, '/'))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Each container, with what Statamic's own asset browser needs to show it.
     * The folder picker is that browser, so this is built exactly the way the
     * core Assets fieldtype builds it for its selector.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forFrontend($user): array
    {
        // Uploading is switched off. The picker is for choosing a folder, and
        // a file dropped on it by accident would upload.
        return $this->containersFor($user)
            ->map(fn ($container) => $this->browserData($container, ['can_upload' => false]))
            ->all();
    }

    /**
     * The containers a user may look in, for choosing reference images from
     * the library. Seeing an image is enough to send it to Google; nothing is
     * uploaded or created, so the browser offers neither.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forPicking($user): array
    {
        if (! $user) {
            return [];
        }

        return AssetContainer::all()
            ->filter(fn ($container) => Gate::forUser($user)->allows('view', $container))
            ->map(fn ($container) => $this->browserData($container, ['can_upload' => false, 'can_create_folders' => false]))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function browserData(AssetContainerContract $container, array $overrides): array
    {
        $preload = (new Field('darkroom_destination', [
            'type' => 'assets',
            'container' => $container->handle(),
            'max_files' => 1,
        ]))->fieldtype()->preload();

        // Newest first, so what Darkroom has just saved is at the top, unless
        // the container sets an order of its own. Statamic's default is
        // filename A to Z, and its grid view has no way to change that.
        if (! ($container->fileData()['sort_by'] ?? null)) {
            $overrides += ['sort_field' => 'last_modified', 'sort_direction' => 'desc'];
        }

        return [
            'handle' => $container->handle(),
            'title' => $container->title(),
            'browser' => array_merge($preload['container'], $overrides),
            'columns' => $preload['columns'],
        ];
    }

    /**
     * Validation for a folder sent from the page. safeFolder() keeps ".."
     * segments, and although the filesystem refuses a path that climbs out of
     * the container, that refusal only surfaces once the save has failed.
     */
    public static function folderRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (is_string($value) && preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $value)) {
                $fail('Choose a folder inside the container.');
            }
        };
    }

    /**
     * A folder path made safe the same way Statamic does for uploads. A folder
     * that does not exist yet is created by the upload.
     */
    public static function safeFolder(?string $folder): string
    {
        return trim((string) AssetUploader::getSafePath(trim((string) $folder, '/')), '/');
    }

    /**
     * A filename without an extension, made safe for a URL. Dots are replaced
     * so something typed as "hero.final" cannot be read as an extension.
     */
    public static function safeFilename(?string $filename, string $fallback = 'darkroom'): string
    {
        $safe = AssetUploader::getSafeFilename(str_replace('.', '-', trim((string) $filename)));
        $safe = trim(Str::limit($safe, 120, ''), '-');

        return $safe !== '' ? $safe : $fallback;
    }
}
