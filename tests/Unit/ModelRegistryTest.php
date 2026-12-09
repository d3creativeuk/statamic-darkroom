<?php

namespace D3Creative\Darkroom\Tests\Unit;

use D3Creative\Darkroom\Models\ModelRegistry;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ModelRegistryTest extends TestCase
{
    protected function registry(array $overrides = []): ModelRegistry
    {
        return new ModelRegistry(array_merge(require __DIR__.'/../../config/statamic-darkroom.php', $overrides));
    }

    #[Test]
    public function every_shipped_model_offers_the_three_required_aspect_ratios()
    {
        $registry = $this->registry();

        $this->assertNotEmpty($registry->ids());

        foreach ($registry->ids() as $id) {
            foreach (['4:3', '1:1', '16:9'] as $ratio) {
                $this->assertContains($ratio, $registry->aspectRatios($id), "{$id} is missing {$ratio}");
            }
        }
    }

    #[Test]
    public function the_aspect_ratio_menu_is_auto_then_the_ten_documented_ratios_in_order()
    {
        $this->assertSame(
            ['auto', '1:1', '3:4', '4:3', '2:3', '3:2', '9:16', '16:9', '5:4', '4:5', '21:9'],
            $this->registry()->aspectRatios('gemini-3-pro-image'),
        );
    }

    #[Test]
    public function nano_banana_3_is_the_default_and_pro_offers_three_qualities()
    {
        $registry = $this->registry();

        $this->assertSame('gemini-nano-banana-3', $registry->defaultId());
        $this->assertSame('gemini-nano-banana-3', $registry->ids()[0]);
        $this->assertSame(['1K', '2K', '4K'], $registry->qualities('gemini-3-pro-image'));
        $this->assertSame(['512', '1K', '2K', '4K'], $registry->qualities('gemini-3.1-flash-image'));
        $this->assertSame(['1K'], $registry->qualities('gemini-3.1-flash-lite-image'));
    }

    #[Test]
    public function nano_banana_2_1_adds_the_panoramic_ratios_and_keeps_0_5k()
    {
        $registry = $this->registry();

        $this->assertSame(
            ['auto', '1:1', '3:4', '4:3', '2:3', '3:2', '9:16', '16:9', '5:4', '4:5', '21:9', '1:4', '4:1', '1:8', '8:1'],
            $registry->aspectRatios('gemini-nano-banana-2.1'),
        );
        $this->assertSame(['512', '1K', '2K', '4K'], $registry->qualities('gemini-nano-banana-2.1'));
        $this->assertSame('native', $registry->instructionMode('gemini-nano-banana-2.1'));

        // Measured on 23 October 2026. 0.5K is rounded, 2K and 4K scale exactly.
        $this->assertSame([176, 1456], $registry->dimensions('gemini-nano-banana-2.1', '1:8', '512'));
        $this->assertSame([1024, 256], $registry->dimensions('gemini-nano-banana-2.1', '4:1', '512'));
        $this->assertSame([2928, 352], $registry->dimensions('gemini-nano-banana-2.1', '8:1', '1K'));
        $this->assertSame([512, 2064], $registry->dimensions('gemini-nano-banana-2.1', '1:4', '1K'));
        $this->assertSame([704, 5856], $registry->dimensions('gemini-nano-banana-2.1', '1:8', '2K'));
        $this->assertSame([5504, 3072], $registry->dimensions('gemini-nano-banana-2.1', '16:9', '4K'));

        // Half the price of Nano Banana 2 up to 2K; its input rate is three times higher.
        $this->assertSame(0.0336, $registry->price('gemini-nano-banana-2.1', '1K'));
        $this->assertSame(0.113, $registry->price('gemini-nano-banana-2.1', '4K'));
        $this->assertSame(0.00168, $registry->inputImagePrice('gemini-nano-banana-2.1'));
    }

    #[Test]
    public function nano_banana_3_has_its_own_sizes_and_no_0_5k_or_8k()
    {
        $registry = $this->registry();

        $this->assertSame(
            ['auto', '1:1', '3:4', '4:3', '2:3', '3:2', '9:16', '16:9', '5:4', '4:5', '21:9', '1:4', '4:1', '1:8', '8:1'],
            $registry->aspectRatios('gemini-nano-banana-3'),
        );
        // It bills "512" as 1K, and 8K waits until Darkroom handles images that large.
        $this->assertSame(['1K', '2K', '4K'], $registry->qualities('gemini-nano-banana-3'));
        $this->assertSame('native', $registry->instructionMode('gemini-nano-banana-3'));

        // Measured on 9 December 2026. Not the shared table, and 2K and 4K
        // are not multiples of 1K, so every size comes from its own table.
        $this->assertSame([1344, 756], $registry->dimensions('gemini-nano-banana-3', '16:9', '1K'));
        $this->assertSame([1120, 895], $registry->dimensions('gemini-nano-banana-3', '5:4', '1K'));
        $this->assertSame([2336, 1752], $registry->dimensions('gemini-nano-banana-3', '4:3', '2K'));
        $this->assertSame([1530, 2720], $registry->dimensions('gemini-nano-banana-3', '9:16', '2K'));
        $this->assertSame([6122, 2624], $registry->dimensions('gemini-nano-banana-3', '21:9', '4K'));
        $this->assertSame([1408, 11264], $registry->dimensions('gemini-nano-banana-3', '1:8', '4K'));

        // The same prices as 2.1.
        $this->assertSame(0.0336, $registry->price('gemini-nano-banana-3', '1K'));
        $this->assertSame(0.0504, $registry->price('gemini-nano-banana-3', '2K'));
        $this->assertSame(0.113, $registry->price('gemini-nano-banana-3', '4K'));
        $this->assertNull($registry->price('gemini-nano-banana-3', '512'));
        $this->assertSame(0.00168, $registry->inputImagePrice('gemini-nano-banana-3'));
    }

    #[Test]
    public function thinking_is_priced_per_million_tokens_on_top_of_the_image()
    {
        $registry = $this->registry();

        // Google's "text and thinking" output rates.
        $this->assertSame(12.0, $registry->thinkingPerMillion('gemini-3-pro-image'));
        $this->assertSame(7.5, $registry->thinkingPerMillion('gemini-nano-banana-3'));
        $this->assertSame(7.5, $registry->thinkingPerMillion('gemini-nano-banana-2.1'));
        $this->assertSame(3.0, $registry->thinkingPerMillion('gemini-3.1-flash-image'));
        $this->assertSame(1.5, $registry->thinkingPerMillion('gemini-3.1-flash-lite-image'));
        $this->assertSame(0.0, $registry->thinkingPerMillion('unknown'));

        // A typical Nano Banana 3 image thought for about 690 tokens.
        $this->assertSame(0.005175, $registry->thinkingCost('gemini-nano-banana-3', 690));
        $this->assertSame(0.0, $registry->thinkingCost('gemini-nano-banana-3', 0));

        $this->assertSame(round(0.0336 + 0.00168 + 0.005175, 6), $registry->charged('gemini-nano-banana-3', '1K', 1, 690));
        $this->assertNull($registry->charged('gemini-nano-banana-3', '512', 0, 690));
    }

    #[Test]
    public function a_config_published_before_thinking_was_priced_gets_the_shipped_rate()
    {
        $models = (require __DIR__.'/../../config/statamic-darkroom.php')['models'];
        unset($models['gemini-3-pro-image']['thinking_per_million']);

        $this->assertSame(12.0, $this->registry(['models' => $models])->thinkingPerMillion('gemini-3-pro-image'));
    }

    #[Test]
    public function each_model_has_a_description()
    {
        $registry = $this->registry();

        foreach ($registry->ids() as $id) {
            $this->assertNotEmpty($registry->description($id));
        }

        $this->assertNull($registry->description('unknown'));
    }

    #[Test]
    public function the_smallest_quality_is_sent_as_512_and_shown_as_half_a_k()
    {
        $registry = $this->registry();

        $this->assertSame('0.5K', ModelRegistry::qualityLabel('512'));
        $this->assertSame('2K', ModelRegistry::qualityLabel('2K'));
        $this->assertNull(ModelRegistry::qualityLabel(null));

        // As Google returned them. Not quite half of 1K for every shape.
        $this->assertSame([688, 384], $registry->dimensions('gemini-3.1-flash-image', '16:9', '512'));
        $this->assertSame([512, 512], $registry->dimensions('gemini-3.1-flash-image', '1:1', '512'));
        $this->assertSame([592, 448], $registry->dimensions('gemini-3.1-flash-image', '4:3', '512'));
        $this->assertSame([784, 336], $registry->dimensions('gemini-3.1-flash-image', '21:9', '512'));
    }

    #[Test]
    public function half_a_k_is_only_offered_where_it_is_cheaper()
    {
        $registry = $this->registry();

        // Measured from real responses: Pro and Lite bill 0.5K as a 1K image
        // and are no faster at it, and Nano Banana 3 returns a 1K image for
        // it, so they do not offer it.
        $this->assertNull($registry->price('gemini-3-pro-image', '512'));
        $this->assertNull($registry->price('gemini-3.1-flash-lite-image', '512'));
        $this->assertNull($registry->price('gemini-nano-banana-3', '512'));
        $this->assertSame(0.045, $registry->price('gemini-3.1-flash-image', '512'));
        $this->assertLessThan($registry->price('gemini-3.1-flash-image', '1K'), $registry->price('gemini-3.1-flash-image', '512'));
    }

    #[Test]
    public function qualities_rank_from_smallest_to_largest()
    {
        $this->assertSame([0, 1, 2, 3], array_map([ModelRegistry::class, 'rank'], ['512', '1K', '2K', '4K']));
        $this->assertNull(ModelRegistry::rank('8K'));
        $this->assertNull(ModelRegistry::rank(null));
    }

    #[Test]
    public function a_default_model_that_is_not_configured_falls_back_to_the_first_one()
    {
        $this->assertSame('gemini-nano-banana-3', $this->registry(['default_model' => 'retired-model'])->defaultId());
    }

    #[Test]
    public function upscales_suggest_the_default_model_unless_another_is_set()
    {
        // Nano Banana 3 matched Pro's lettering in testing at about 60% of the price.
        $this->assertSame('gemini-nano-banana-3', $this->registry()->upscaleId());
        $this->assertSame('gemini-nano-banana-3', $this->registry(['upscale' => ['prompt' => 'Again, larger.']])->upscaleId());

        $this->assertSame('gemini-3-pro-image', $this->registry(['upscale' => ['model' => 'gemini-3-pro-image']])->upscaleId());

        // A retired model falls back to the default.
        $this->assertSame('gemini-nano-banana-3', $this->registry(['upscale' => ['model' => 'retired-model']])->upscaleId());
    }

    #[Test]
    public function prices_come_from_the_quality_table()
    {
        $registry = $this->registry();

        $this->assertSame(0.134, $registry->price('gemini-3-pro-image', '2K'));
        $this->assertSame(0.24, $registry->price('gemini-3-pro-image', '4K'));
        $this->assertSame(0.0336, $registry->price('gemini-3.1-flash-lite-image', '1K'));
        $this->assertNull($registry->price('gemini-3.1-flash-lite-image', '4K'));
    }

    #[Test]
    public function pixel_dimensions_scale_from_the_1k_table()
    {
        $registry = $this->registry();

        // These match what Google actually returned for each size.
        $this->assertSame([1376, 768], $registry->dimensions('gemini-3-pro-image', '16:9', '1K'));
        $this->assertSame([2752, 1536], $registry->dimensions('gemini-3-pro-image', '16:9', '2K'));
        $this->assertSame([5504, 3072], $registry->dimensions('gemini-3-pro-image', '16:9', '4K'));
        $this->assertSame([2400, 1792], $registry->dimensions('gemini-3-pro-image', '4:3', '2K'));
        $this->assertSame([2048, 2048], $registry->dimensions('gemini-3-pro-image', '1:1', '2K'));

        $this->assertNull($registry->dimensions('gemini-3-pro-image', 'auto', '2K'));
        // Every model shares the table, which is what Google has returned.
        $this->assertSame([2752, 1536], $registry->dimensions('gemini-3.1-flash-image', '16:9', '2K'));
        $this->assertSame([1200, 896], $registry->dimensions('gemini-3.1-flash-lite-image', '4:3', '1K'));

        $this->assertNull($this->registry(['models' => ['bare' => ['label' => 'No table']]])->dimensions('bare', '16:9', '2K'));

        // With only a 1K table, the other sizes are scaled from it.
        $scaled = $this->registry(['models' => ['scaled' => ['dimensions' => ['1K' => ['16:9' => [1376, 768]]]]]]);

        $this->assertSame([688, 384], $scaled->dimensions('scaled', '16:9', '512'));
        $this->assertSame([5504, 3072], $scaled->dimensions('scaled', '16:9', '4K'));
    }

    #[Test]
    public function the_instruction_mode_is_per_model_unless_overridden()
    {
        $registry = $this->registry();

        $this->assertSame('native', $registry->instructionMode('gemini-3-pro-image'));
        $this->assertSame('native', $registry->instructionMode('gemini-3.1-flash-image'));
        $this->assertSame('prepend', $registry->instructionMode('gemini-3.1-flash-lite-image'));

        $forced = $this->registry(['system_instruction_mode' => 'prepend']);

        $this->assertSame('prepend', $forced->instructionMode('gemini-3-pro-image'));
    }

    #[Test]
    public function it_builds_a_request_that_follows_the_models_rules()
    {
        $registry = $this->registry();

        $pro = $registry->request('gemini-3-pro-image', 'A bicycle', '2K', 'auto', 'Line drawings only.');

        $this->assertNull($pro->aspectRatio, 'Auto must not send an aspect ratio.');
        $this->assertSame('Line drawings only.', $pro->nativeInstruction());

        $lite = $registry->request('gemini-3.1-flash-lite-image', 'A bicycle', '1K', '4:3', 'Line drawings only.');

        $this->assertSame('4:3', $lite->aspectRatio);
        $this->assertNull($lite->nativeInstruction());
        $this->assertSame("Line drawings only.\n\nA bicycle", $lite->input());
    }
}
