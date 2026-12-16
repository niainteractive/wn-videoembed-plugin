<?php namespace NiaInteractive\VideoEmbed\Classes;

/**
 * Replaces the markdown placeholder ![video](url) with a responsive embed.
 *
 * Runs as a Winter.Blog TagProcessor callback, i.e. after Markdown has been
 * parsed and the HTML has passed through Html::clean() (which strips iframes).
 */
class VideoEmbed
{
    public const PLACEHOLDER_ALT = 'video';

    /**
     * Rewrite rendered post HTML: swap every ![video](…) placeholder for its embed.
     * Non-placeholder images and non-video URLs are left untouched.
     */
    public static function processHtml(string $markup): string
    {
        // WYSIWYG video blocks from the Winter 1.3 rich editor:
        // <figure data-video="https://youtu.be/ID" data-label="Title">…</figure>
        $markup = preg_replace_callback(
            '#<figure\b[^>]*\bdata-video=([\x22\x27])([^\x22\x27]+)\1[^>]*>.*?</figure>#is',
            function (array $m) {
                $video = VideoUrl::parse(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
                return $video !== null ? self::html($video) : $m[0];
            },
            $markup
        );

        // Placeholder occupying a whole paragraph: drop the <p> wrapper too.
        $markup = preg_replace_callback('#<p>\s*(<img\b[^>]*>)\s*</p>#i', function (array $m) {
            $embed = self::renderTag($m[1]);
            return $embed !== null ? $embed : $m[0];
        }, $markup);

        // Placeholder inline with other content.
        return preg_replace_callback('#<img\b[^>]*>#i', function (array $m) {
            $embed = self::renderTag($m[0]);
            return $embed !== null ? $embed : $m[0];
        }, $markup);
    }

    /**
     * Return embed HTML for one <img> tag, or null when it is not a video placeholder.
     */
    protected static function renderTag(string $tag): ?string
    {
        if (!preg_match('#\balt=(["\']?)' . self::PLACEHOLDER_ALT . '\1(?=[\s/>])#i', $tag)) {
            return null;
        }

        if (!preg_match('#\bsrc=(["\'])([^"\']+)\1#i', $tag, $m)) {
            return null;
        }

        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        $video = VideoUrl::parse($url);

        if ($video === null) {
            return null;
        }

        return self::html($video);
    }

    /**
     * Responsive 16:9 embed markup. All attribute values are escaped.
     */
    public static function html(VideoUrl $video): string
    {
        $src = htmlspecialchars($video->embedUrl(), ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars(
            $video->provider === VideoUrl::YOUTUBE ? 'YouTube video player' : 'Vimeo video player',
            ENT_QUOTES,
            'UTF-8'
        );

        return '<div class="videoembed" style="position:relative;width:100%;padding-top:56.25%;">'
            . '<iframe src="' . $src . '" loading="lazy" title="' . $title . '"'
            . ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"'
            . ' allowfullscreen'
            . ' style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;"></iframe>'
            . '</div>';
    }
}
