# Writing a theme

A theme is a folder in `themes/` with a `theme.json`:

```json
{
    "slug": "frost",
    "name": "Frost",
    "description": "Cold blue.",
    "version": "1.0.0",
    "author": "You",
    "parent": "argus",
    "styles": ["frost.css"],
    "scripts": [],
    "options": {
        "accent": { "label": "Accent colour", "type": "color", "default": "#7fd4ff" }
    }
}
```

```
themes/frost/
  theme.json
  assets/                     stylesheets, scripts, pictures, fonts: served at /theme/frost/...
  views/                      any of the site's views, under the same name
  views/modules/<slug>/       a module's views
```

**The smallest theme** names a `parent` and ships one stylesheet that changes the parent's variables. The parent's
stylesheets are linked first, the theme's last:

```json
{ "slug": "ember", "name": "Ember", "version": "1.0.0", "parent": "argus", "styles": ["ember.css"] }
```

```css
/* themes/ember/assets/ember.css */
:root { --ag-accent: #ff8a3d; --ag-ground: #0e0a08; --ag-panel: #17110d; }
```

**A whole new look** leaves `parent` out, brings its own stylesheet and replaces the views it wants to change: copy a
file from `resources/views/` (or a module's `resources/views/`) to the same path under the theme's `views/` and edit
it. Whatever the theme does not hold comes from its parent, then from the site. `layouts/site.blade.php` is the frame
of every page.

In views: `theme_asset('logo.svg')` gives a file's address (the theme's, else its parent's); `setting('site.name')`
a setting; `@hook('place')` lets modules add to the page, so keep the hooks of a view you replace.

**Options** are values the owner sets in Admin -> Site -> Settings. Each arrives in the page as a CSS variable
`--opt-<key>`; use it with a fallback: `--ag-accent: var(--opt-accent, #7fd4ff);`. Types: `color`, `text`.

Serve fonts and pictures from the theme itself, so visitors' browsers ask no other site.

## The picture of a link preview

`assets/social.jpg` (or `.png`), 1200 x 630: what Discord and social media show for a link to the site, unless the page
has a picture of its own (a news post's cover) or the owner set another in Admin -> Site -> Search engines and bots.

## Scripts and the browser's rules

Every page of the site is sent with a Content-Security-Policy (`app/Http/Middleware/SecurityHeaders.php`): scripts,
fonts, video and connections come from the site itself only. So:

- no inline `<script>` and no `onclick=`-style attributes: put the script in a file of your assets folder and link it;
- nothing loaded from another site (a CDN, a font service, an analytics script); pictures over https are allowed;
- inline `style=` and `<style>` work.
