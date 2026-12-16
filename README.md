# VideoEmbed

Embed YouTube and Vimeo videos in **Winter.Blog** posts with one line of Markdown.

## Usage

### Rich editor (WYSIWYG)

When the blog is set to use the rich editor (Settings → Blog → *Use the rich editor for blog
content*), use the editor's **Video** button (or paste the URL into its URL field). Winter stores
that as a `<figure data-video="…">` block, which VideoEmbed renders as a responsive 16:9 player.

### Markdown

In a Markdown post, put the video URL in an image tag whose alt text is `video`:

```
![video](https://youtu.be/dQw4w9WgXcQ)
```

That renders as a responsive 16:9 player, in the front end and in the editor preview.
A post can contain several videos; text around a video is left alone.

### Supported URLs

| Provider | URLs |
|---|---|
| YouTube | `youtu.be/ID`, `youtube.com/watch?v=ID`, `youtube.com/embed/ID`, `youtube.com/shorts/ID`, `youtube.com/live/ID` (also `m.` and `music.`) — `?t=90` / `&start=90` is honoured |
| Vimeo | `vimeo.com/ID`, `player.vimeo.com/video/ID`, `vimeo.com/channels/<name>/ID`, unlisted `vimeo.com/ID/HASH` or `?h=HASH` |

Anything that is not a YouTube or Vimeo link is left as a normal image tag.

### Videos in a listing

The blog listing shows a post's **excerpt** and **featured image**. A post that is
just a video should get a short one-line excerpt and its featured image set — there is
no text in the body to generate a summary from.

## How it works

`Winter.Blog` renders Markdown (or takes rich-editor HTML as-is) and then passes the HTML
through `Html::clean()`, which strips `<iframe>`. Its `TagProcessor` callbacks run **after**
cleaning, so VideoEmbed registers one there: it matches the `![video](…)` placeholder (an
`<img alt="video">` after Markdown) and the rich editor's `<figure data-video="…">` block,
and replaces either with the player markup.

Requires Winter CMS 1.2+ and the `Winter.Blog` plugin. No database tables, no settings,
no backend UI, no JavaScript. If Winter.Blog is not installed the plugin does nothing.

## Install

```
composer require niainteractive/wn-videoembed-plugin
php artisan winter:up
```

Or copy the plugin folder to `plugins/niainteractive/videoembed/` and run
`php artisan winter:up`.

## Privacy

The player loads directly from `youtube-nocookie.com` / `player.vimeo.com` when the post
renders — the visitor's browser contacts the provider on page view. YouTube's
`youtube-nocookie` mode defers cookies until playback, but it is still a request to Google.

## License

GPL-3.0-or-later.
