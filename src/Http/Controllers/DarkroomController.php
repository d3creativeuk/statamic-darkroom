<?php

namespace D3Creative\Darkroom\Http\Controllers;

use D3Creative\Darkroom\Assets\Destinations;
use D3Creative\Darkroom\Generations\BatchPresenter;
use D3Creative\Darkroom\Generations\BatchStore;
use D3Creative\Darkroom\History\SavedImages;
use D3Creative\Darkroom\History\Trash;
use D3Creative\Darkroom\Instructions\InstructionStore;
use D3Creative\Darkroom\Models\ModelRegistry;
use D3Creative\Darkroom\Prompts\PromptStore;
use D3Creative\Darkroom\References\ReferenceStore;
use D3Creative\Darkroom\Revisions\RevisionHistory;
use D3Creative\Darkroom\Usage\UsageLog;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Statamic\Facades\User;
use Statamic\Http\Controllers\CP\CpController;

class DarkroomController extends CpController
{
    /**
     * The folders in a container, for finding one by name in the folder
     * picker. Core's asset search only ever matches files.
     */
    public function folders(string $container, Destinations $destinations)
    {
        abort_unless($found = $destinations->find(User::current(), $container), 403);

        return response()->json(['folders' => $destinations->folders($found)]);
    }

    /**
     * Everything the Darkroom drawer needs, opened from an Assets field in an
     * entry. The field decides where the image goes, so this answers for its
     * container only, and refuses if the user may not upload there.
     */
    public function drawer(
        Request $request,
        ModelRegistry $models,
        Destinations $destinations,
        InstructionStore $instructions,
        BatchStore $batches,
        BatchPresenter $presenter,
    ) {
        $user = User::current();

        if (! $container = $destinations->find($user, (string) $request->query('container'))) {
            return response()->json([
                'code' => 'container',
                'message' => 'You are not allowed to upload to this field’s asset container, so Darkroom cannot save to it.',
            ], 403);
        }

        return response()->json([
            ...$this->composer($models, $instructions, $batches),
            'container' => ['handle' => $container->handle(), 'title' => $container->title()],
            // The folder picker, for a field that lets images go anywhere in
            // its container. Only that container: an image elsewhere could
            // not go in the field.
            'containers' => array_values(array_filter(
                $destinations->forFrontend($user),
                fn ($destination) => $destination['handle'] === $container->handle(),
            )),
            'pickContainers' => $destinations->forPicking($user),
            // Unsaved images from the Darkroom page, or from an earlier visit
            // to this drawer, are paid for and can go into the field as well.
            'batches' => array_map([$presenter, 'present'], $batches->openFor((string) $user->id())),
            'urls' => [
                'batches' => cp_route('darkroom.batches.store'),
                'references' => cp_route('darkroom.references.store'),
                'folders' => cp_route('darkroom.folders', '__container__'),
                'page' => cp_route('darkroom.index'),
            ],
        ]);
    }

    /**
     * The settings behind the prompt form, shared by the page and the drawer
     * so both offer, limit and estimate the same.
     *
     * @return array<string, mixed>
     */
    protected function composer(ModelRegistry $models, InstructionStore $instructions, BatchStore $batches): array
    {
        $config = config('statamic-darkroom');

        return [
            // The key itself never leaves the server. The page only needs to
            // know whether there is one.
            'configured' => filled($config['api_key'] ?? null),
            'models' => $models->forFrontend(),
            'fileTypes' => collect($config['file_types'] ?? [])
                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'defaults' => [
                'model' => $models->defaultId(),
                'upscaleModel' => $models->upscaleId(),
                'aspectRatio' => $config['defaults']['aspect_ratio'] ?? '16:9',
                'quality' => $config['defaults']['quality'] ?? '2K',
                'fileType' => $config['defaults']['file_type'] ?? 'jpg',
                'instruction' => $instructions->default()['id'] ?? null,
            ],
            'limits' => [
                'batchMax' => (int) ($config['batch']['max'] ?? 4),
                'maxInFlight' => $batches->maxInFlight(),
                'prompt' => (int) ($config['prompts']['max_length'] ?? 8000),
                'instruction' => (int) ($config['instructions']['max_length'] ?? 8000),
                'pollInterval' => (int) ($config['poll_interval'] ?? 2000),
                'references' => (int) ($config['references']['max'] ?? 14),
                // The browser reduces an upload to this before sending it.
                'referenceEdge' => (int) ($config['references']['max_edge'] ?? 1536),
                // The smaller of Darkroom's limit and what this server accepts.
                'referenceBytes' => (int) min(
                    (int) ($config['references']['max_upload_kb'] ?? 20480) * 1024,
                    UploadedFile::getMaxFilesize(),
                ),
            ],
            'instructions' => $instructions->all(),
            // Null unless the site deletes unsaved images after a while.
            'retentionHours' => $batches->retentionHours(),
        ];
    }

    public function index(
        ModelRegistry $models,
        Destinations $destinations,
        PromptStore $prompts,
        InstructionStore $instructions,
        BatchStore $batches,
        BatchPresenter $presenter,
        SavedImages $history,
        UsageLog $usage,
        Trash $trash,
        RevisionHistory $revisions,
        ReferenceStore $references,
    ) {
        // Before pruning, so rounds still in temporary storage can fill in
        // the history of images saved before it was kept. Once only.
        $revisions->backfill();

        $batches->prune();
        $references->prune();

        // As with batches, a site without the scheduler still has its trash
        // emptied whenever the page is opened. Content is only read when
        // something has actually expired.
        $trash->purge();

        $user = User::current();
        $config = config('statamic-darkroom');
        $containers = $destinations->forFrontend($user);
        $handles = array_column($containers, 'handle');

        $container = in_array($config['defaults']['container'] ?? null, $handles, true)
            ? $config['defaults']['container']
            : ($handles[0] ?? null);

        $shared = $this->composer($models, $instructions, $batches);

        return Inertia::render('darkroom/Index', [
            ...$shared,
            'containers' => $containers,
            // Where reference images can be chosen from: anywhere the user can
            // look, which may be wider than where they can save.
            'pickContainers' => $destinations->forPicking($user),
            'defaults' => [
                ...$shared['defaults'],
                'container' => $container,
                'folder' => Destinations::safeFolder($config['defaults']['folder'] ?? ''),
            ],
            'prompts' => $prompts->all(),
            'batches' => array_map([$presenter, 'present'], $batches->openFor((string) $user->id())),
            'history' => $history->page($user),
            'trash' => $trash->list($user),
            'trashDays' => $trash->retentionDays(),
            // Whether saving a revised image keeps its earlier steps, and where.
            'revisionHistory' => $revisions->enabled() ? ['folder' => $revisions->folderName()] : null,
            'usage' => $usage->months(user: UsageLog::scopeFor($user)),
            'usageIsEveryones' => UsageLog::scopeFor($user) === null,
            'urls' => [
                'batches' => cp_route('darkroom.batches.store'),
                'references' => cp_route('darkroom.references.store'),
                'upscales' => cp_route('darkroom.upscales.store'),
                'revisions' => cp_route('darkroom.revisions.store'),
                'threads' => cp_route('darkroom.threads.show', '__thread__'),
                'assetPreview' => cp_route('darkroom.assets.preview'),
                'story' => cp_route('darkroom.story.show'),
                'storyForget' => cp_route('darkroom.story.forget'),
                'folders' => cp_route('darkroom.folders', '__container__'),
                'prompts' => cp_route('darkroom.prompts.store'),
                'instructions' => cp_route('darkroom.instructions.store'),
                'history' => cp_route('darkroom.history.index'),
                'favourite' => cp_route('darkroom.favourites.update'),
                'forget' => cp_route('darkroom.history.forget'),
                'trash' => cp_route('darkroom.trash.index'),
                'restore' => cp_route('darkroom.trash.restore'),
                'destroy' => cp_route('darkroom.trash.destroy'),
                'usages' => cp_route('darkroom.usages'),
                'usage' => cp_route('darkroom.usage.index'),
            ],
        ]);
    }
}
