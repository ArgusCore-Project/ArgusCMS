<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Support\Seo;
use App\Support\Settings;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index()
    {
        Seo::describe(__('News from :site: patches, events and everything that changes on the server.', ['site' => Settings::get('site.name')]));

        return view('news.index', [
            'posts' => Post::published()->newest()->with('author')->withCount(['comments' => fn ($q) => $q->shown()])->paginate(9),
        ]);
    }

    public function show(Request $request, Post $post)
    {
        // A draft is for the team only
        abort_unless(($post->published_at && $post->published_at->isPast()) || $request->user()?->isAdmin(), 404);

        $published = $post->published_at && $post->published_at->isPast();
        $published ? Seo::article($post->published_at, $post->updated_at, $post->author?->name) : Seo::noindex();
        Seo::image($post->coverUrl());
        Seo::schema(array_filter([
            '@type' => 'NewsArticle', 'headline' => $post->title, 'description' => $post->summary(200), 'url' => route('news.show', $post),
            'image' => $post->coverUrl() ? url($post->coverUrl()) : null,
            'datePublished' => $post->published_at?->toIso8601String(), 'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $post->author?->name ?? Settings::get('site.name')],
            'publisher' => ['@type' => 'Organization', 'name' => Settings::get('site.name')],
        ]));

        return view('news.show', [
            'post'     => $post->load('author'),
            'comments' => $post->comments()->shown()->with('user')->oldest()->get(),
            'open'     => (bool) Settings::get('site.comments'),
        ]);
    }

    public function comment(Request $request, Post $post)
    {
        abort_unless(Settings::get('site.comments') && $post->published_at?->isPast(), 404);
        $user = $request->user();
        if ($block = $user->writeBlock()) {
            return back()->withErrors(['body' => $block]);
        }
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);
        $post->comments()->create(['user_id' => $user->id, 'body' => $data['body']]);

        return redirect()->to(route('news.show', $post).'#comments')->with('status', __('Your comment is posted.'));
    }

    /** The writer removes their comment; staff hide anyone's. */
    public function removeComment(Request $request, Comment $comment)
    {
        $user = $request->user();
        abort_unless($user->id === $comment->user_id || $user->isStaff(), 403);
        $user->id === $comment->user_id ? $comment->delete() : $comment->update(['hidden_at' => now()]);

        return back()->with('status', __('The comment is gone.'));
    }
}
