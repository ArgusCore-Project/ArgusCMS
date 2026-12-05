<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Realm;
use Illuminate\Support\Str;
use App\Support\Seo;
use App\Support\Settings;

class HomeController extends Controller
{
    public function index()
    {
        Seo::schema(['@type' => 'WebSite', 'name' => Settings::get('site.name'), 'url' => url('/'), 'description' => Settings::get('seo.description') ?: Settings::get('site.tagline')]);

        return view('home', [
            'posts'  => Post::published()->newest()->with('author')->withCount(['comments' => fn ($q) => $q->shown()])->limit(6)->get(),
            'realms' => Realm::shown()->get(),
        ]);
    }

    public function page(Page $page)
    {
        abort_unless($page->published, 404);
        Seo::describe(Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $page->html()))), 160));
        return view('page', ['page' => $page]);
    }

    /** The visitor picks a language. */
    public function locale(string $locale)
    {
        if (isset(\App\Http\Middleware\SetLocale::available()[$locale])) {
            session(['locale' => $locale]);
        }
        return back();
    }
}
