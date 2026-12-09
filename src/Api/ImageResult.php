<?php

namespace D3Creative\Darkroom\Api;

final readonly class ImageResult
{
    /**
     * @param  string  $binary  The decoded image bytes, exactly as Google sent them.
     * @param  array<string, mixed>  $meta
     * @param  ?string  $interaction  The stored conversation turn this came from, if any.
     */
    public function __construct(
        public string $binary,
        public string $mimeType,
        public string $model,
        public array $meta = [],
        public ?string $interaction = null,
    ) {}

    /**
     * Tokens the model spent thinking before it drew, which Google bills at
     * its text rate on top of the image. Interactions and generateContent
     * name the count differently; 0 when the response has none.
     */
    public function thoughtTokens(): int
    {
        return (int) ($this->meta['total_thought_tokens'] ?? $this->meta['thoughtsTokenCount'] ?? 0);
    }

    public function extension(): string
    {
        return match ($this->mimeType) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }
}
