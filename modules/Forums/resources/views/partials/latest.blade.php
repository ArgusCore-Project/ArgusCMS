@php($latest = \Modules\Forums\Models\Topic::with('lastUser')->orderByDesc('last_post_at')->limit(5)->get())
<section class="ag-panel" aria-labelledby="forum-latest">
    <h2 id="forum-latest" class="ag-label">{{ __('In the forums') }}</h2>
    @forelse ($latest as $topic)
        <p class="ag-item"><a href="{{ route('forums.topic', $topic) }}">{{ $topic->title }}</a><br>
            <span class="ag-dim ag-small">{{ $topic->lastUser?->name }} · {{ $topic->last_post_at?->diffForHumans() }}</span></p>
    @empty
        <p class="ag-dim">{{ __('No topics yet.') }}</p>
    @endforelse
</section>
