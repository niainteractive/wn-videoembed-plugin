<?php namespace NiaInteractive\VideoEmbed;

use System\Classes\PluginBase;
use NiaInteractive\VideoEmbed\Classes\VideoEmbed;

/**
 * VideoEmbed — embed YouTube and Vimeo videos in Winter.Blog posts.
 *
 * Usage (in a blog post, Markdown):
 *     ![video](https://youtu.be/VIDEO_ID)
 *     ![video](https://vimeo.com/VIDEO_ID)
 *
 * The blog plugin renders post content as Markdown and then strips <iframe>
 * (Html::clean) unless a backend user has the unsafe-markdown permission.
 * Its TagProcessor callbacks run *after* that cleaning, so the placeholder
 * is swapped for the embed there.
 */
class Plugin extends PluginBase
{
    public function pluginDetails()
    {
        return [
            'name'        => 'VideoEmbed',
            'description' => 'Embed YouTube and Vimeo videos in Winter.Blog posts using a simple Markdown tag.',
            'author'      => 'Nia Interactive',
            'icon'        => 'icon-play-circle',
            'homepage'    => 'https://niainteractive.com',
            'license'     => 'GPL-3.0-or-later',
        ];
    }

    public function register()
    {
        $this->registerBlogTagProcessor();
    }

    /**
     * Hook into Winter.Blog after its Markdown + sanitation pipeline.
     */
    protected function registerBlogTagProcessor()
    {
        $tagProcessor = \Winter\Blog\Classes\TagProcessor::class;

        if (!class_exists($tagProcessor)) {
            return;
        }

        $tagProcessor::instance()->registerCallback(function ($markup, $preview) {
            return VideoEmbed::processHtml((string) $markup);
        });
    }
}
