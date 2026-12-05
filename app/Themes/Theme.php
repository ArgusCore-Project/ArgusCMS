<?php

namespace App\Themes;

/** One theme as its theme.json describes it. */
class Theme
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $description,
        public readonly string $version,
        public readonly string $author,
        public readonly ?string $parent,
        /** @var string[] stylesheets in assets/, in the order they are linked */
        public readonly array $styles,
        /** @var string[] scripts in assets/ */
        public readonly array $scripts,
        /** @var array<string, array{label: string, type: string, default: string}> values the owner can change in the admin */
        public readonly array $options,
        public readonly string $dir,
    ) {}

    public static function read(string $dir): ?self
    {
        $data = json_decode((string) @file_get_contents($dir.'/theme.json'), true);
        if (! is_array($data) || ! preg_match('/^[a-z][a-z0-9-]{1,39}$/', (string) ($data['slug'] ?? ''))) {
            return null;
        }
        $files = fn ($list) => array_values(array_filter((array) $list, fn ($f) => is_string($f) && preg_match('#^[A-Za-z0-9_./-]+$#', $f) && ! str_contains($f, '..')));
        $options = [];
        foreach ((array) ($data['options'] ?? []) as $key => $option) {
            if (preg_match('/^[a-z][a-z0-9-]*$/', (string) $key) && is_array($option)) {
                $options[$key] = [
                    'label'   => (string) ($option['label'] ?? $key),
                    'type'    => in_array($option['type'] ?? '', ['color', 'text'], true) ? $option['type'] : 'text',
                    'default' => (string) ($option['default'] ?? ''),
                ];
            }
        }

        return new self(
            slug: $data['slug'],
            name: (string) ($data['name'] ?? $data['slug']),
            description: (string) ($data['description'] ?? ''),
            version: (string) ($data['version'] ?? '1.0.0'),
            author: (string) ($data['author'] ?? ''),
            parent: isset($data['parent']) && is_string($data['parent']) ? $data['parent'] : null,
            styles: $files($data['styles'] ?? []),
            scripts: $files($data['scripts'] ?? []),
            options: $options,
            dir: $dir,
        );
    }

    public function path(string $relative = ''): string
    {
        return $this->dir.($relative === '' ? '' : '/'.ltrim($relative, '/'));
    }
}
