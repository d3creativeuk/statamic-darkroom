<?php

namespace D3Creative\Darkroom\Tests\Feature;

use D3Creative\Darkroom\Generations\BatchStore;
use D3Creative\Darkroom\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Fields\Field;

class DrawerTest extends TestCase
{
    protected function drawer(string $container = 'assets')
    {
        return $this->getJson(cp_route('darkroom.drawer').'?container='.$container);
    }

    #[Test]
    public function it_answers_with_the_settings_for_the_fields_container()
    {
        $this->container();
        $this->actingAs($this->superUser());

        $this->drawer()
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('container', ['handle' => 'assets', 'title' => 'Assets'])
            ->assertJsonPath('defaults.model', 'gemini-nano-banana-3')
            ->assertJsonPath('defaults.aspectRatio', '16:9')
            ->assertJsonPath('defaults.quality', '2K')
            ->assertJsonPath('defaults.fileType', 'jpg')
            ->assertJsonPath('defaults.instruction', null)
            ->assertJsonPath('limits.batchMax', 4)
            ->assertJsonPath('limits.maxInFlight', 3)
            ->assertJsonCount(5, 'models')
            ->assertJsonPath('models.0.label', 'Nano Banana 3')
            ->assertJsonPath('fileTypes.0', ['value' => 'jpg', 'label' => 'JPEG'])
            ->assertJsonPath('pickContainers.0.handle', 'assets')
            ->assertJsonPath('instructions', [])
            ->assertJsonPath('batches', [])
            ->assertJsonPath('retentionHours', null)
            ->assertJsonPath('urls.batches', cp_route('darkroom.batches.store'))
            ->assertJsonPath('urls.references', cp_route('darkroom.references.store'))
            ->assertJsonPath('urls.folders', cp_route('darkroom.folders', '__container__'))
            // The page's remembered place to save is not the field's.
            ->assertJsonMissingPath('defaults.container')
            ->assertJsonMissingPath('defaults.folder');
    }

    #[Test]
    public function the_folder_picker_offers_only_the_fields_container()
    {
        $this->container('assets');
        $this->container('archive');
        $this->actingAs($this->superUser());

        $this->drawer('archive')
            ->assertOk()
            ->assertJsonCount(1, 'containers')
            ->assertJsonPath('containers.0.handle', 'archive')
            // A folder picker: nothing is uploaded from it.
            ->assertJsonPath('containers.0.browser.can_upload', false);
    }

    #[Test]
    public function the_api_key_never_reaches_the_browser()
    {
        $this->container();
        $this->actingAs($this->superUser());

        config()->set('statamic-darkroom.api_key', 'AIzaSy-very-secret-key');

        $this->assertStringNotContainsString('AIzaSy-very-secret-key', $this->drawer()->assertOk()->getContent());
    }

    #[Test]
    public function it_lists_the_users_own_unsaved_images_and_no_one_elses()
    {
        $this->container();
        $this->actingAs($this->superUser());

        $store = app(BatchStore::class);
        $mine = $store->create($this->batchFor('super'), 1);
        $store->create($this->batchFor('someone-else'), 1);

        $this->drawer()
            ->assertOk()
            ->assertJsonCount(1, 'batches')
            ->assertJsonPath('batches.0.id', $mine['id']);
    }

    #[Test]
    public function a_container_the_user_cannot_upload_to_is_refused()
    {
        $this->container();
        $this->container('private');
        $this->actingAs($this->userWith(['use darkroom', 'view assets assets', 'upload assets assets']));

        $this->drawer('assets')->assertOk();

        $this->drawer('private')
            ->assertForbidden()
            ->assertJsonPath('code', 'container')
            ->assertJsonPath('message', 'You are not allowed to upload to this field’s asset container, so Darkroom cannot save to it.');

        $this->drawer('missing')->assertForbidden();
    }

    #[Test]
    public function someone_who_cannot_use_darkroom_is_refused()
    {
        $this->container();
        $this->actingAs($this->userWith(['view assets assets', 'upload assets assets']));

        $this->drawer()->assertForbidden();
    }

    #[Test]
    public function every_assets_field_can_switch_darkroom_off()
    {
        $config = (new Field('hero', ['type' => 'assets']))->fieldtype()->configFields();

        $this->assertTrue($config->has('darkroom'));
        $this->assertSame('toggle', $config->get('darkroom')->type());
        $this->assertTrue($config->get('darkroom')->defaultValue());
    }

    protected function batchFor(string $user): array
    {
        return [
            'user' => $user,
            'prompt' => 'A red bicycle leaning against a white wall',
            'model' => 'gemini-3-pro-image',
            'quality' => '2K',
            'aspect_ratio' => '16:9',
            'file_type' => 'jpg',
            'container' => 'assets',
            'folder' => 'blog',
        ];
    }
}
