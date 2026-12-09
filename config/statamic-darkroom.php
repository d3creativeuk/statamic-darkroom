<?php

// Every aspect ratio Google documents for the Gemini 3 image models, in the
// order the menu shows them. "auto" sends no ratio and lets the model choose.
$aspectRatios = ['auto', '1:1', '3:4', '4:3', '2:3', '3:2', '9:16', '16:9', '5:4', '4:5', '21:9'];

// The tall and panoramic ratios Nano Banana 2.1 and 3 add.
$panoramicRatios = ['1:4', '4:1', '1:8', '8:1'];

// Pixel sizes Google returns, measured from real responses. 2K and 4K are
// exact multiples of 1K. 0.5K is not a clean half (it is rounded to steps of
// 16 pixels), so it has its own table. The same sizes came back from every
// model before Nano Banana 3; the panoramic ratios were measured on Nano
// Banana 2.1.
$dimensions = [
    '512' => [
        '1:1' => [512, 512],
        '3:4' => [448, 592],
        '4:3' => [592, 448],
        '2:3' => [416, 624],
        '3:2' => [624, 416],
        '9:16' => [384, 688],
        '16:9' => [688, 384],
        '5:4' => [576, 464],
        '4:5' => [464, 576],
        '21:9' => [784, 336],
        '1:4' => [256, 1024],
        '4:1' => [1024, 256],
        '1:8' => [176, 1456],
        '8:1' => [1456, 176],
    ],
    '1K' => [
        '1:1' => [1024, 1024],
        '3:4' => [896, 1200],
        '4:3' => [1200, 896],
        '2:3' => [848, 1264],
        '3:2' => [1264, 848],
        '9:16' => [768, 1376],
        '16:9' => [1376, 768],
        '5:4' => [1152, 928],
        '4:5' => [928, 1152],
        '21:9' => [1584, 672],
        '1:4' => [512, 2064],
        '4:1' => [2064, 512],
        '1:8' => [352, 2928],
        '8:1' => [2928, 352],
    ],
];

// Nano Banana 3 keeps to no grid: its sizes are not the table above, and 2K
// and 4K are not exact multiples of its 1K (4:3 is 1152 x 864 at 1K but
// 2336 x 1752 at 2K). Every size here was measured on 9 December 2026.
$nanoBanana3Dimensions = [
    '1K' => [
        '1:1' => [1024, 1024],
        '3:4' => [864, 1152],
        '4:3' => [1152, 864],
        '2:3' => [832, 1248],
        '3:2' => [1248, 832],
        '9:16' => [756, 1344],
        '16:9' => [1344, 756],
        '5:4' => [1120, 895],
        '4:5' => [895, 1120],
        '21:9' => [1493, 640],
        '1:4' => [512, 2048],
        '4:1' => [2048, 512],
        '1:8' => [352, 2816],
        '8:1' => [2816, 352],
    ],
    '2K' => [
        '1:1' => [2048, 2048],
        '3:4' => [1752, 2336],
        '4:3' => [2336, 1752],
        '2:3' => [1664, 2496],
        '3:2' => [2496, 1664],
        '9:16' => [1530, 2720],
        '16:9' => [2720, 1530],
        '5:4' => [2272, 1817],
        '4:5' => [1817, 2272],
        '21:9' => [3061, 1312],
        '1:4' => [1024, 4096],
        '4:1' => [4096, 1024],
        '1:8' => [704, 5632],
        '8:1' => [5632, 704],
    ],
    '4K' => [
        '1:1' => [4096, 4096],
        '3:4' => [3504, 4672],
        '4:3' => [4672, 3504],
        '2:3' => [3328, 4992],
        '3:2' => [4992, 3328],
        '9:16' => [3060, 5440],
        '16:9' => [5440, 3060],
        '5:4' => [4544, 3634],
        '4:5' => [3634, 4544],
        '21:9' => [6122, 2624],
        '1:4' => [2048, 8192],
        '4:1' => [8192, 2048],
        '1:8' => [1408, 11264],
        '8:1' => [11264, 1408],
    ],
];

return [

    /*
    |--------------------------------------------------------------------------
    | Google API
    |--------------------------------------------------------------------------
    |
    | The key is only ever read on the server. "interactions" is the API Google
    | recommends for new work; "generate_content" is the older endpoint, kept
    | as a fallback behind the same interface.
    |
    */

    'api_key' => env('GEMINI_API_KEY'),

    'api' => env('DARKROOM_API', 'interactions'),

    'base_url' => env('DARKROOM_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Keyed by Google's model ID. "qualities" maps each resolution the model
    | supports to its price per image in USD, which drives both the Quality
    | menu and the cost estimate. Adding or retiring a model is an edit here.
    |
    | "description" is shown under the Model menu. These are Google's own.
    |
    | "system_instruction" is "native" when the model honours the API's system
    | instruction field, or "prepend" when it ignores that field and the
    | instruction has to go ahead of the prompt instead.
    |
    | "dimensions" holds pixel sizes by quality and ratio. A quality without
    | its own table is worked out from 1K. Leave it out when unknown.
    |
    | "input_image_price" is what one image sent with the prompt costs in USD:
    | a reference, or the picture being upscaled or revised. Google bills a
    | flat token count per input image (560 on Pro, 1,120 on the others) at
    | each model's input rate. It is added to estimates and to Spend. A config
    | published before this setting existed gets the shipped price.
    |
    | "thinking_per_million" is Google's "text and thinking" output rate in USD
    | per million tokens, unlike the per-image prices above. Every image also
    | bills the model's thinking, and how much varies from image to image
    | (Nano Banana 3 used 360 to 1,256 tokens for a new image, about half a
    | cent, and 4,183 for a 2K upscale, about 3 cents), so it is priced from
    | the count in each response and added to Spend, never to the estimate. A config published before this setting existed gets the
    | shipped rate.
    |
    | "512" is the 0.5K size, for quick drafts. The API accepts it on every
    | model, but only Nano Banana 2 and 2.1 charge less for it. Pro and Lite
    | bill it as 1K and were no faster at it (Pro about 20s, Lite about 3s at
    | either size), so it is only offered where it saves money. Google's docs
    | say 2.1 has no 0.5K; it accepted it and billed 747 tokens, as 2 does.
    | Nano Banana 3 accepts "512" too but returns and bills a 1K image.
    |
    | Nano Banana 3 also offers 8K ($0.3402). It is left out until saving,
    | previews and PNG conversion have been checked at that size: an 8K
    | image is about 67 megapixels, around 270 MB to decode.
    |
    */

    'default_model' => env('DARKROOM_MODEL', 'gemini-nano-banana-3'),

    'models' => [

        'gemini-nano-banana-3' => [
            'label' => 'Nano Banana 3',
            'description' => 'Image generation and editing model with native alpha transparency, layer decomposition, and object segmentation.',
            'qualities' => ['1K' => 0.0336, '2K' => 0.0504, '4K' => 0.113],
            'input_image_price' => 0.00168,
            'thinking_per_million' => 7.50,
            'aspect_ratios' => [...$aspectRatios, ...$panoramicRatios],
            'system_instruction' => 'native',
            'dimensions' => $nanoBanana3Dimensions,
        ],

        'gemini-3-pro-image' => [
            'label' => 'Nano Banana Pro',
            'description' => 'State-of-the-art image generation and editing model.',
            'qualities' => ['1K' => 0.134, '2K' => 0.134, '4K' => 0.24],
            'input_image_price' => 0.0011,
            'thinking_per_million' => 12.00,
            'aspect_ratios' => $aspectRatios,
            'system_instruction' => 'native',
            'dimensions' => $dimensions,
        ],

        'gemini-nano-banana-2.1' => [
            'label' => 'Nano Banana 2.1',
            'description' => 'High-efficiency image generation and editing model with improved visual quality, typography, and multi-turn consistency.',
            'qualities' => ['512' => 0.0224, '1K' => 0.0336, '2K' => 0.0504, '4K' => 0.113],
            'input_image_price' => 0.00168,
            'thinking_per_million' => 7.50,
            'aspect_ratios' => [...$aspectRatios, ...$panoramicRatios],
            'system_instruction' => 'native',
            'dimensions' => $dimensions,
        ],

        'gemini-3.1-flash-image' => [
            'label' => 'Nano Banana 2',
            'description' => 'Pro-level visual intelligence with Flash-speed efficiency and reality-grounded generation capabilities.',
            'qualities' => ['512' => 0.045, '1K' => 0.0672, '2K' => 0.101, '4K' => 0.151],
            'input_image_price' => 0.00056,
            'thinking_per_million' => 3.00,
            'aspect_ratios' => $aspectRatios,
            'system_instruction' => 'native',
            'dimensions' => $dimensions,
        ],

        'gemini-3.1-flash-lite-image' => [
            'label' => 'Nano Banana 2 Lite',
            'description' => 'Our smallest and most cost effective image generation and editing model, built for at scale usage.',
            'qualities' => ['1K' => 0.0336],
            'input_image_price' => 0.00028,
            'thinking_per_million' => 1.50,
            'aspect_ratios' => $aspectRatios,
            'system_instruction' => 'prepend',
            'dimensions' => $dimensions,
        ],

    ],

    // Force one mode for every model. Leave null to use each model's own.
    'system_instruction_mode' => env('DARKROOM_SYSTEM_INSTRUCTION_MODE'),

    /*
    |--------------------------------------------------------------------------
    | Batches
    |--------------------------------------------------------------------------
    |
    | A batch of N is N separate requests sent at the same time. "concurrency"
    | caps how many are in flight at once.
    |
    | "max_in_flight" is how many batches one person can have generating at
    | once, so a new prompt can be sent while another is still running. Each
    | one keeps a PHP worker busy until Google answers (up to a minute), and
    | Herd runs five per PHP version, so raise it only if your server runs
    | more. Set it to 1 to allow one batch at a time.
    |
    */

    'batch' => [
        'max' => 4,
        'concurrency' => 4,
        'max_in_flight' => (int) env('DARKROOM_MAX_IN_FLIGHT', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    |
    | What the form starts with. A null container means the first one the user
    | is allowed to upload to.
    |
    */

    'defaults' => [
        'aspect_ratio' => '16:9',
        'quality' => '2K',
        'file_type' => 'jpg',
        'container' => env('DARKROOM_CONTAINER'),
        'folder' => env('DARKROOM_FOLDER', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Saving
    |--------------------------------------------------------------------------
    |
    | Google only returns JPEG. Saving as JPEG keeps those bytes untouched;
    | WebP is converted on this server at "encode.quality". PNG is a lossless
    | copy of that JPEG: it adds no detail and is several times the size, but
    | some uses need the format.
    |
    | Images are stored at the size they were generated. Set
    | "apply_source_preset" to true to run the container's source preset (for
    | example a 2000px cap) on them like any other upload.
    |
    */

    'file_types' => [
        'jpg' => 'JPEG',
        'webp' => 'WebP',
        'png' => 'PNG',
    ],

    'encode' => [
        'quality' => 90,
    ],

    'save' => [
        'apply_source_preset' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Requests
    |--------------------------------------------------------------------------
    |
    | Generation runs after the HTTP response has been sent, so these limits
    | are about Google, not the browser. "deadline" is the total seconds one
    | batch may take, retries included, before it is reported as timed out.
    |
    */

    'timeout' => 180,

    'connect_timeout' => 10,

    'retry' => [
        'attempts' => 3,
        'backoff' => [2, 6],
        'max_retry_after' => 30,
        'deadline' => 300,
    ],

    // Raised for the background work, and while a reference image is being
    // reduced, and only if it is currently lower.
    'memory_limit' => '1024M',

    /*
    |--------------------------------------------------------------------------
    | Temporary storage
    |--------------------------------------------------------------------------
    |
    | Generated images wait here, outside the web root, until they are saved
    | or discarded. They have already been paid for, so by default nothing
    | unsaved is ever deleted on its own. Set "retention_hours" to delete
    | unsaved images that old; the page then says when each one will go.
    | Images that are saved, discarded or failed are cleared after a day.
    |
    */

    'temp' => [
        'disk' => 'local',
        'path' => 'statamic-darkroom/batches',
        'retention_hours' => null,
    ],

    'preview' => [
        'max_edge' => 1600,
        'quality' => 82,
    ],

    /*
    |--------------------------------------------------------------------------
    | Reference images
    |--------------------------------------------------------------------------
    |
    | Images sent with a prompt for the model to work from: a style, a product,
    | a person. Uploads and picks from the asset library are both turned into
    | a JPEG no larger than "max_edge" and kept here, outside the web root and
    | outside every asset container, for a day ("temp.retention_hours" if it
    | is set). They never become assets, so no Glide presets are made from
    | them.
    |
    | Google accepts up to 14 images per request, and at most 20 MB in total
    | once encoded. "max_request_mb" refuses a set that would come close.
    |
    */

    'references' => [
        'max' => 14,
        'path' => 'statamic-darkroom/references',
        'max_edge' => 1536,
        'quality' => 85,
        'max_upload_kb' => 20480,
        'max_request_mb' => 18,
    ],

    /*
    |--------------------------------------------------------------------------
    | Saved prompts and system instructions
    |--------------------------------------------------------------------------
    |
    | Plain YAML files. A null path means resources/addons/statamic-darkroom/,
    | which Statamic's Git integration already tracks.
    |
    */

    'prompts' => [
        'path' => null,
        'max_length' => 8000,
    ],

    'instructions' => [
        'path' => null,
        'max_length' => 8000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Upscaling
    |--------------------------------------------------------------------------
    |
    | An image is upscaled by sending it back to the model with this prompt and
    | a larger size. The model redraws it, so the composition holds but fine
    | detail such as small text can change. Nano Banana Pro is the most
    | faithful. The system instruction is not sent: the image already carries
    | the style, and an instruction would invite the model to reinterpret it.
    |
    */

    'upscale' => [
        // Suggested first in the Upscale dialog; null suggests the default
        // model. Nano Banana Pro kept lettering intact where Nano Banana 2
        // changed it, and on 9 December 2026 Nano Banana 3 matched Pro
        // character for character (down to 12px type) at about 60% of the
        // price, so the default is suggested. Upscales think much harder
        // than new images: 4,183 tokens, about $0.03, on Nano Banana 3.
        'model' => env('DARKROOM_UPSCALE_MODEL'),

        'prompt' => 'Reproduce this exact image at a higher resolution. Keep the composition, subject, colours, textures, lettering and every detail identical. Do not add, remove, move or restyle anything.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Revising
    |--------------------------------------------------------------------------
    |
    | An image is revised by sending it back to the model with the notes pinned
    | to it, numbered between these two sentences. Each note says where it
    | applies as a share of the width and height, which in testing changed only
    | what was asked. As with upscaling, the system instruction is not sent.
    |
    | Rounds of revising one image remember each other: Google stores each
    | round (the image, the notes and what came back) for the project's
    | retention period, up to 55 days, so the next round can carry on the
    | conversation and a note can say "undo that". Set DARKROOM_REVISION_MEMORY
    | to false to store nothing; each round then stands alone. New images and
    | upscales are never stored.
    |
    */

    'revise' => [
        'intro' => 'Edit this image. Make only these changes:',
        // Used instead of "intro" when the round carries on the conversation.
        'follow_up' => 'Edit your last image. Make only these changes:',
        'keep' => 'Keep everything else exactly as it is: the composition, subject, colours, textures and style.',
        'remember' => env('DARKROOM_REVISION_MEMORY', true),
        // Google keeps a stored conversation for up to 55 days. Older ones
        // are not tried; the round starts fresh instead.
        'remember_days' => 50,
        // When a revised image is saved, the original and every round that
        // led to it are saved too, at full size, in this folder beside it, so
        // its story in History keeps its pictures.
        'history' => [
            'save' => env('DARKROOM_SAVE_REVISION_HISTORY', true),
            'folder' => 'revisions',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Alt text
    |--------------------------------------------------------------------------
    |
    | Written by one of Google's text models, which can see images, using the
    | same API key. A few tenths of a cent each; the prices below are per
    | million tokens and only used for the Spend tab.
    |
    */

    'alt_text' => [
        'model' => env('DARKROOM_ALT_TEXT_MODEL', 'gemini-3.5-flash-lite'),
        'label' => 'Gemini 3.5 Flash-Lite',
        'input_price' => 0.30,
        'output_price' => 2.50,
        'timeout' => 60,
        'prompt' => "Write alt text for this image, for a web page. One sentence, under 125 characters, in British English. Describe what is actually shown, including any words in the image that matter. Do not start with 'Image of', 'Picture of' or similar. Reply with the alt text only.",
    ],

    /*
    |--------------------------------------------------------------------------
    | History and spend
    |--------------------------------------------------------------------------
    |
    | History lists the assets Darkroom has saved, newest first, and can be
    | searched by prompt, filename, alt text or system instruction. The prompt
    | and settings are stored on each asset, so there is nothing to configure
    | here. How many show a page is chosen with the Per Page menu, from the
    | same sizes as every other Control Panel listing (statamic.cp's
    | pagination_size and pagination_size_options).
    |
    | Images taken out of History wait in the trash for "retention_days" and
    | are then deleted, unless they are still used on the site, in which case
    | Darkroom just stops listing them. Deleting from the Trash tab is
    | immediate. The asset stays in place and keeps working until then.
    |
    | The usage log records every image Google returns, saved or not, with its
    | list price at the time. It is kept outside the temporary storage above
    | so pruning never touches it.
    |
    */

    'trash' => [
        'retention_days' => 30,
    ],

    'usage' => [
        'disk' => 'local',
        'path' => 'statamic-darkroom/usage',
    ],

    // Milliseconds between status checks while a batch is generating.
    'poll_interval' => 2000,

];
