<?php

namespace App\Modules;

/** One module as its module.json describes it. */
class Module
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $description,
        public readonly string $version,
        public readonly string $author,
        public readonly string $namespace,
        public readonly ?string $provider,
        /** @var string[] slugs of the modules this one needs */
        public readonly array $requires,
        public readonly string $dir,
        public bool $enabled = false,
    ) {}

    public static function read(string $dir): ?self
    {
        $data = json_decode((string) @file_get_contents($dir.'/module.json'), true);
        if (! is_array($data) || ! preg_match('/^[a-z][a-z0-9-]{1,39}$/', (string) ($data['slug'] ?? ''))) {
            return null;
        }
        $namespace = trim((string) ($data['namespace'] ?? ''), '\\');
        if (! preg_match('/^Modules\\\\[A-Za-z][A-Za-z0-9]*$/', $namespace)) {
            return null;
        }

        return new self(
            slug: $data['slug'],
            name: (string) ($data['name'] ?? $data['slug']),
            description: (string) ($data['description'] ?? ''),
            version: (string) ($data['version'] ?? '1.0.0'),
            author: (string) ($data['author'] ?? ''),
            namespace: $namespace,
            provider: isset($data['provider']) ? $namespace.'\\'.trim((string) $data['provider'], '\\') : null,
            requires: array_values(array_filter((array) ($data['requires'] ?? []), 'is_string')),
            dir: $dir,
        );
    }

    public function path(string $relative = ''): string
    {
        return $this->dir.($relative === '' ? '' : '/'.ltrim($relative, '/'));
    }
}
