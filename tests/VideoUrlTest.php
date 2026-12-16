<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use NiaInteractive\VideoEmbed\Classes\VideoEmbed;
use NiaInteractive\VideoEmbed\Classes\VideoUrl;

class VideoUrlTest extends TestCase
{
    public static function youtubeProvider(): array
    {
        return [
            'short link'              => ['https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'watch'                   => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'watch with time'         => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=90', 'dQw4w9WgXcQ', 90],
            'watch with start'        => ['https://youtube.com/watch?start=42&v=dQw4w9WgXcQ', 'dQw4w9WgXcQ', 42],
            'embed'                   => ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'shorts'                  => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'live'                    => ['https://www.youtube.com/live/dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'mobile'                  => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'music'                   => ['https://music.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'protocol relative'       => ['//www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ', null],
            'extra query'             => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&list=PL123&index=2', 'dQw4w9WgXcQ', null],
        ];
    }

    #[DataProvider('youtubeProvider')]
    public function testParsesYouTube(string $url, string $id, ?int $start): void
    {
        $video = VideoUrl::parse($url);
        $this->assertNotNull($video, $url);
        $this->assertSame(VideoUrl::YOUTUBE, $video->provider);
        $this->assertSame($id, $video->id);
        $this->assertSame($start, $video->start);
    }

    public static function vimeoProvider(): array
    {
        return [
            'plain'               => ['https://vimeo.com/76979871', '76979871', null],
            'player'              => ['https://player.vimeo.com/video/76979871', '76979871', null],
            'channels'            => ['https://vimeo.com/channels/staffpicks/76979871', '76979871', null],
            'unlisted hash query' => ['https://vimeo.com/76979871?h=abc123def4', '76979871', 'abc123def4'],
            'unlisted hash path'  => ['https://vimeo.com/76979871/abc123def4', '76979871', 'abc123def4'],
            'www'                 => ['https://www.vimeo.com/76979871', '76979871', null],
        ];
    }

    #[DataProvider('vimeoProvider')]
    public function testParsesVimeo(string $url, string $id, ?string $hash): void
    {
        $video = VideoUrl::parse($url);
        $this->assertNotNull($video, $url);
        $this->assertSame(VideoUrl::VIMEO, $video->provider);
        $this->assertSame($id, $video->id);
        $this->assertSame($hash, $video->hash);
    }

    public static function rejectedProvider(): array
    {
        return [
            'empty'           => [''],
            'not a url'       => ['hello world'],
            'unknown host'    => ['https://example.com/watch?v=dQw4w9WgXcQ'],
            'bad scheme'      => ['javascript:alert(1)'],
            'youtube no id'   => ['https://www.youtube.com/watch?v=short'],
            'youtube bare'    => ['https://www.youtube.com/'],
            'vimeo no id'     => ['https://vimeo.com/channels/staffpicks'],
            'vimeo junk id'   => ['https://vimeo.com/abc'],
            'ftp scheme'      => ['ftp://youtu.be/dQw4w9WgXcQ'],
        ];
    }

    #[DataProvider('rejectedProvider')]
    public function testRejectsNonVideoUrls(string $url): void
    {
        $this->assertNull(VideoUrl::parse($url));
    }

    public function testEmbedUrls(): void
    {
        $yt = VideoUrl::parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=90');
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?start=90', $yt->embedUrl());

        $vm = VideoUrl::parse('https://vimeo.com/76979871?h=abc123def4');
        $this->assertSame('https://player.vimeo.com/video/76979871?h=abc123def4', $vm->embedUrl());
    }

    public function testReplacesWholeParagraphPlaceholder(): void
    {
        $html = '<p><img src="https://youtu.be/dQw4w9WgXcQ" alt="video" /></p>';
        $out = VideoEmbed::processHtml($html);

        $this->assertStringStartsWith('<div class="videoembed"', $out);
        $this->assertStringNotContainsString('<img', $out);
        $this->assertStringNotContainsString('<p>', $out);
        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $out);
    }

    public function testReplacesInlinePlaceholderKeepingText(): void
    {
        $html = '<p>Before <img src="https://vimeo.com/76979871" alt="video" /> after.</p>';
        $out = VideoEmbed::processHtml($html);

        $this->assertStringContainsString('<p>Before <div class="videoembed"', $out);
        $this->assertStringContainsString(' after.</p>', $out);
        $this->assertStringContainsString('https://player.vimeo.com/video/76979871', $out);
    }

    public function testMultipleVideos(): void
    {
        $html = '<p><img src="https://youtu.be/dQw4w9WgXcQ" alt="video" /></p>'
            . '<p><img src="https://vimeo.com/76979871" alt="video" /></p>';
        $out = VideoEmbed::processHtml($html);

        $this->assertSame(2, substr_count($out, 'class="videoembed"'));
    }

    public function testLeavesOtherImagesAndUnknownVideoHostsAlone(): void
    {
        $photo = '<p><img src="https://example.com/photo.jpg" alt="photo" /></p>';
        $this->assertSame($photo, VideoEmbed::processHtml($photo));

        $other = '<p><img src="https://example.com/video.mp4" alt="video" /></p>';
        $this->assertSame($other, VideoEmbed::processHtml($other));
    }

    public function testReplacesRichEditorVideoBlock(): void
    {
        $html = '<figure data-video="https://youtu.be/dQw4w9WgXcQ" data-label="My video">&nbsp;</figure>';
        $out = VideoEmbed::processHtml($html);

        $this->assertStringStartsWith('<div class="videoembed"', $out);
        $this->assertStringNotContainsString('<figure', $out);
        $this->assertStringContainsString('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $out);
    }

    public function testReplacesRichEditorVimeoBlockAmongParagraphs(): void
    {
        $html = '<p>Intro</p><figure data-video="https://vimeo.com/76979871" data-label="Clip">x</figure><p>After</p>';
        $out = VideoEmbed::processHtml($html);

        $this->assertStringContainsString('https://player.vimeo.com/video/76979871', $out);
        $this->assertSame(1, substr_count($out, 'class="videoembed"'));
        $this->assertStringContainsString('<p>Intro</p>', $out);
        $this->assertStringContainsString('<p>After</p>', $out);
    }

    public function testLeavesUnknownRichEditorVideoBlockAlone(): void
    {
        $html = '<figure data-video="https://example.com/clip.mp4" data-label="Local">&nbsp;</figure>';
        $this->assertSame($html, VideoEmbed::processHtml($html));
    }

    public function testEscapesAttributeValues(): void
    {
        $video = new VideoUrl(VideoUrl::YOUTUBE, 'dQw4w9WgXcQ');
        $html = VideoEmbed::html($video);
        $this->assertStringNotContainsString('" onload=', $html);
        $this->assertStringContainsString('allowfullscreen', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
    }
}
