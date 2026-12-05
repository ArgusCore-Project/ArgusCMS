<a class="ag-post" href="{{ route('news.show', $post) }}">
    @if ($post->coverUrl())
        <img class="ag-post__cover" src="{{ $post->coverUrl() }}" alt="" loading="lazy">
    @endif
    <span class="ag-post__meta">{{ $post->published_at?->isoFormat('LL') }}@if ($post->pinned) · {{ __('Pinned') }}@endif</span>
    <span class="ag-post__title">{{ $post->title }}</span>
    <span class="ag-post__text">{{ $post->summary() }}</span>
    <span class="ag-post__foot">{{ $post->author?->name ?? setting('site.name') }} · {{ trans_choice(':n comment|:n comments', $post->comments_count ?? 0, ['n' => $post->comments_count ?? 0]) }}</span>
</a>
