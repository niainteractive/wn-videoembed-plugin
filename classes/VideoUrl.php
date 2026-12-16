<?php namespace NiaInteractive\VideoEmbed\Classes;

/**
 * Parses a YouTube or Vimeo URL into a provider, video id and optional
 * playback options. Anything that is not a recognised provider URL returns null.
 */
class VideoUrl
{
    public const YOUTUBE = 'youtube';
    public const VIMEO = 'vimeo';

    /** @var string 'youtube' or 'vimeo' */
    public $provider;

    /** @var string */
    public $id;

    /** @var string|null Vimeo unlisted hash ("h" parameter, or the hash path segment) */
    public $hash;

    /** @var int|null Start offset in seconds (YouTube t / start) */
    public $start;

    public function __construct(string $provider, string $id, ?string $hash = null, ?int $start = null)
    {
        $this->provider = $provider;
        $this->id = $id;
        $this->hash = $hash;
        $this->start = $start;
    }

    /**
     * Parse a URL into a VideoUrl, or null when the URL is not a
     * supported YouTube or Vimeo video link.
     */
    public static function parse(string $url): ?self
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? 'http');
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $host = preg_replace('/^(?:www|m|music)\./', '', $host);
        $path = $parts['path'] ?? '';

        $query = [];
        parse_str($parts['query'] ?? '', $query);

        if (in_array($host, ['youtube.com', 'youtu.be', 'youtube-nocookie.com'], true)) {
            return self::parseYouTube($host, $path, $query);
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            return self::parseVimeo($host, $path, $query);
        }

        return null;
    }

    protected static function parseYouTube(string $host, string $path, array $query): ?self
    {
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
        $id = null;

        if ($host === 'youtu.be') {
            $id = $segments[0] ?? null;
        } elseif (in_array(strtolower($segments[0] ?? ''), ['embed', 'shorts', 'live', 'v'], true)) {
            $id = $segments[1] ?? null;
        } elseif (($segments[0] ?? '') === 'watch') {
            $id = $query['v'] ?? null;
        }

        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return null;
        }

        $start = null;
        foreach (['t', 'start'] as $key) {
            if (isset($query[$key]) && preg_match('/^\d+$/', (string) $query[$key])) {
                $start = (int) $query[$key];
                break;
            }
        }

        return new self(self::YOUTUBE, $id, null, $start);
    }

    protected static function parseVimeo(string $host, string $path, array $query): ?self
    {
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
        $id = null;
        $hash = null;

        if ($host === 'player.vimeo.com') {
            if (($segments[0] ?? '') !== 'video') {
                return null;
            }
            $id = $segments[1] ?? null;
        } else {
            // vimeo.com/ID, vimeo.com/ID/hash, vimeo.com/channels/<name>/ID,
            // vimeo.com/groups/<name>/videos/ID, vimeo.com/showcase/<name>/video/ID
            foreach ($segments as $i => $segment) {
                if (!preg_match('/^\d{6,12}$/', $segment)) {
                    continue;
                }
                $id = $segment;
                $next = $segments[$i + 1] ?? null;
                if ($next !== null && preg_match('/^[A-Za-z0-9]{6,}$/', $next)) {
                    $hash = $next;
                }
                break;
            }
        }

        if (!is_string($id) || !preg_match('/^\d{6,12}$/', $id)) {
            return null;
        }

        if ($hash === null && isset($query['h']) && preg_match('/^[A-Za-z0-9]{6,}$/', (string) $query['h'])) {
            $hash = (string) $query['h'];
        }

        return new self(self::VIMEO, $id, $hash, null);
    }

    /**
     * The URL for the provider's player iframe.
     */
    public function embedUrl(): string
    {
        if ($this->provider === self::YOUTUBE) {
            $url = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($this->id);
            if ($this->start) {
                $url .= '?start=' . $this->start;
            }

            return $url;
        }

        $url = 'https://player.vimeo.com/video/' . rawurlencode($this->id);
        if ($this->hash) {
            $url .= '?h=' . rawurlencode($this->hash);
        }

        return $url;
    }
}
