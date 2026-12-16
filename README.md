# VideoEmbed

Embed YouTube and Vimeo videos in **Winter.Blog** posts — works in both blog editors:
the WYSIWYG rich editor and the Markdown editor.

## Which editor am I using?

The blog's editor is switched in **Settings → Blog → "Use the rich editor for blog content"**.

- **On** → the post body is edited in Winter's rich editor (WYSIWYG). Use the steps in
  [Rich editor (WYSIWYG)](#rich-editor-wysiwyg) below.
- **Off** → the post body is edited in Markdown. Use the steps in
  [Markdown editor](#markdown-editor) below.

The two placeholders do not cross over: `![video](…)` only works when the Markdown editor is
on, and the Video button only exists in the rich editor. See
[Switching editors](#switching-editors).

## Rich editor (WYSIWYG)

1. Go to **Blog → Posts** and create or edit a post.
2. Put the cursor where the video should go.
3. Click the **Video** button (video-camera icon) on the formatting toolbar.
4. Paste the YouTube or Vimeo URL into the URL field and insert it.
5. Save the post.

The editor shows a video block; the post's page (and preview) shows the responsive
16:9 player. Multiple videos in one post are fine, text around them is left alone.

Under the hood the editor stores a block like
`<figure data-video="https://youtu.be/ID" data-label="…">`, and VideoEmbed replaces it
with the player when the post is rendered.

> **Note:** pasting a bare URL as plain text — or via the Link button — will not embed.
> Use the Video button.

## Markdown editor

Put the video URL in a Markdown image tag whose alt text is `video`:

```
![video](https://youtu.be/dQw4w9WgXcQ)
```

Or with Vimeo:

```
![video](https://vimeo.com/76979871)
```

That renders as a responsive 16:9 player, in the front end and in the editor preview.
The alt text must be exactly `video` (any other alt text leaves a normal image).
A post can contain several videos and video tags can sit inline with text.

## Supported URLs

| Provider | URL forms accepted |
|---|---|
| YouTube | `youtu.be/ID`, `youtube.com/watch?v=ID`, `youtube.com/embed/ID`, `youtube.com/shorts/ID`, `youtube.com/live/ID` (also `m.` and `music.` subdomains) — `?t=90` / `&start=90` starts playback at that many seconds |
| Vimeo | `vimeo.com/ID`, `player.vimeo.com/video/ID`, `vimeo.com/channels/<name>/ID`, unlisted `vimeo.com/ID/HASH` or `?h=HASH` |

Anything that is not a YouTube or Vimeo link is left alone — a normal image in Markdown, an
untouched block in the rich editor.

## Posts that are only a video

The blog listing shows a post's **excerpt** and **featured image**. A video-only post has no
body text to build a summary from, so give it a short one-line excerpt and set a featured
image (e.g. the video's thumbnail) on the Manage tab.

## Switching editors

Turning "Use the rich editor for blog content" on or off **does not convert existing posts**:

- Markdown posts opened in the rich editor are saved as HTML — leftover Markdown markers
  (`**bold**`, `*italic*`) will show literally until edited.
- Rich-editor posts contain HTML and need the rich editor on to keep working as intended.

If you switch an existing blog, open each old post in the new editor once and re-save it, and
replace any `![video](…)` line with the Video button (or the other way round for
`<figure data-video>` blocks).

## How it works

`Winter.Blog` renders Markdown (or takes rich-editor HTML as-is) and then passes the HTML
through `Html::clean()`, which strips `<iframe>`. Its `TagProcessor` callbacks run **after**
cleaning, so VideoEmbed registers one there. It matches:

- the Markdown placeholder — `![video](…)` becomes `<img alt="video">` after Markdown, or
- the rich editor's video block — `<figure data-video="…">`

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
