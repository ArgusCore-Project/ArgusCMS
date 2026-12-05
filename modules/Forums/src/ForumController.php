<?php

namespace Modules\Forums;

use App\Http\Controllers\Controller;
use App\Support\Markdown;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Forums\Models\Board;
use Modules\Forums\Models\Post;
use Modules\Forums\Models\Topic;

class ForumController extends Controller
{
    public function index()
    {
        Seo::describe(__('The forums of :site: questions, guides, guilds and everything players talk about.', ['site' => setting('site.name')]));
        $boards = Board::orderBy('sort')->orderBy('id')->withCount('topics')
            ->with(['topics' => fn ($q) => $q->orderByDesc('last_post_at')->limit(1)->with('lastUser')])->get();

        return view('forums::index', ['groups' => $boards->groupBy(fn (Board $board) => (string) $board->group)]);
    }

    public function board(Board $board)
    {
        Seo::describe(filled($board->description) ? $board->name.': '.$board->description : __('The board :board in the forums of :site.', ['board' => $board->name, 'site' => setting('site.name')]));

        return view('forums::board', [
            'board'  => $board,
            'topics' => $board->topics()->with(['user', 'lastUser'])->orderByDesc('pinned')->orderByDesc('last_post_at')->paginate(25),
        ]);
    }

    public function topic(Topic $topic)
    {
        $first = $topic->posts()->whereNull('hidden_at')->with('user')->orderBy('id')->first();
        $summary = $first ? Markdown::plain($first->body, 180) : $topic->title;
        Seo::describe($summary);
        Seo::article($topic->created_at, $topic->last_post_at, $first?->user?->name);
        Seo::schema(array_filter([
            '@type' => 'DiscussionForumPosting', 'headline' => $topic->title, 'text' => $summary, 'url' => route('forums.topic', $topic),
            'datePublished' => $topic->created_at?->toIso8601String(), 'dateModified' => $topic->last_post_at ? \Illuminate\Support\Carbon::parse($topic->last_post_at)->toIso8601String() : null,
            'author' => ['@type' => 'Person', 'name' => $first?->user?->name ?? __('A player')],
            'interactionStatistic' => ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/CommentAction', 'userInteractionCount' => (int) $topic->replies],
        ]));

        return view('forums::topic', [
            'topic' => $topic->load('board'),
            'posts' => $topic->posts()->whereNull('hidden_at')->with('user')->orderBy('id')->paginate(20),
        ]);
    }

    private function mayWrite(Request $request): ?string
    {
        $user = $request->user();
        return $user->writeBlock();
    }

    public function create(Request $request, Board $board)
    {
        abort_if($board->team_only && ! $request->user()->isStaff(), 403);
        return view('forums::create', ['board' => $board]);
    }

    public function store(Request $request, Board $board)
    {
        abort_if($board->team_only && ! $request->user()->isStaff(), 403);
        if ($error = $this->mayWrite($request)) {
            return back()->withInput()->withErrors(['body' => $error]);
        }
        $data = $request->validate(['title' => ['required', 'string', 'min:4', 'max:140'], 'body' => ['required', 'string', 'min:2', 'max:20000']]);

        $topic = DB::transaction(function () use ($board, $request, $data) {
            $topic = $board->topics()->create(['user_id' => $request->user()->id, 'title' => $data['title'], 'last_user_id' => $request->user()->id, 'last_post_at' => now()]);
            $topic->posts()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
            return $topic;
        });

        return redirect()->route('forums.topic', $topic);
    }

    public function reply(Request $request, Topic $topic)
    {
        abort_if($topic->locked && ! $request->user()->isStaff(), 403);
        if ($error = $this->mayWrite($request)) {
            return back()->withInput()->withErrors(['body' => $error]);
        }
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:20000']]);

        DB::transaction(function () use ($topic, $request, $data) {
            $topic->posts()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
            $topic->update(['replies' => $topic->posts()->whereNull('hidden_at')->count() - 1, 'last_user_id' => $request->user()->id, 'last_post_at' => now()]);
        });
        $last = (int) ceil($topic->posts()->whereNull('hidden_at')->count() / 20);

        return redirect()->to(route('forums.topic', [$topic, 'page' => $last]).'#last');
    }

    /** The team pins, locks and deletes topics. */
    public function moderate(Request $request, Topic $topic, string $what)
    {
        abort_unless($request->user()->isStaff(), 403);
        if ($what === 'delete') {
            $board = $topic->board_id;
            $topic->delete();
            return redirect()->route('forums.board', $board)->with('status', __('The topic is deleted.'));
        }
        $field = $what === 'pin' ? 'pinned' : 'locked';
        $topic->update([$field => ! $topic->$field]);

        return back();
    }

    /** A writer removes their own reply; the team hides anyone's. A topic's first post goes with the topic only. */
    public function removePost(Request $request, Post $post)
    {
        $user = $request->user();
        abort_unless($user->id === $post->user_id || $user->isStaff(), 403);
        $topic = $post->topic;
        abort_if($topic->posts()->orderBy('id')->value('id') === $post->id, 422, __('The first post is removed with its topic.'));

        $post->update(['hidden_at' => now()]);
        $topic->update(['replies' => max(0, $topic->posts()->whereNull('hidden_at')->count() - 1)]);

        return back()->with('status', __('The reply is gone.'));
    }
}
