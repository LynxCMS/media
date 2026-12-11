<?php

declare(strict_types=1);

namespace LynxCms\Media\Embeds;

/**
 * A video on YouTube, Vimeo, Dailymotion or Loom, read from its address (ADR-0168), with the
 * rules of the editor's preview (the admin's video-embeds.js): the player's address is built from
 * the video's id alone, checked against the site's id format, so nothing else from the address
 * reaches an iframe. tests/Fixtures/VideoAddresses.php holds the addresses both read alike.
 *
 * @internal
 */
final readonly class VideoEmbed
{
    /** Hosts by site, without "www." and "m.". */
    private const array HOSTS = [
        'youtube' => ['youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'youtu.be'],
        'vimeo' => ['vimeo.com', 'player.vimeo.com'],
        'dailymotion' => ['dailymotion.com', 'dai.ly'],
        'loom' => ['loom.com'],
    ];

    private function __construct(
        public string $site,
        public string $id,
        public string $address,
        private string $hash = '',
        private int $start = 0,
    ) {}

    /** The video an address names, or null when it is no video of a known site. */
    public static function parse(?string $address): ?self
    {
        $address = trim((string) $address);
        $parts = parse_url($address);

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        $host = (string) preg_replace('/^(www|m)\./', '', strtolower($parts['host'] ?? ''));
        $path = array_values(array_filter(explode('/', $parts['path'] ?? ''), fn (string $part): bool => $part !== ''));
        parse_str($parts['query'] ?? '', $query);
        $site = array_find_key(self::HOSTS, fn (array $hosts): bool => in_array($host, $hosts, true));

        return match ($site) {
            'youtube' => self::youtube($address, $host, $path, $query),
            'vimeo' => self::vimeo($address, $host, $path, $query),
            'dailymotion' => self::dailymotion($address, $host, $path),
            'loom' => self::loom($address, $path),
            default => null,
        };
    }

    /** The address of the site's player, starting to play at once in a dialog with $autoplay. */
    public function player(bool $autoplay = false): string
    {
        $query = match ($this->site) {
            'youtube' => $this->start > 0 ? ['start' => $this->start] : [],
            'vimeo' => ['dnt' => 1] + ($this->hash !== '' ? ['h' => $this->hash] : []),
            default => [],
        };
        $query += $autoplay ? ['autoplay' => 1] : [];
        $base = match ($this->site) {
            'youtube' => "https://www.youtube-nocookie.com/embed/{$this->id}",
            'vimeo' => "https://player.vimeo.com/video/{$this->id}",
            'dailymotion' => "https://www.dailymotion.com/embed/video/{$this->id}",
            default => "https://www.loom.com/embed/{$this->id}",
        };

        return $base.($query === [] ? '' : '?'.http_build_query($query));
    }

    /** Where the video's thumbnail is stored on the public media disk. */
    public function thumbnailFile(): string
    {
        return "embeds/{$this->site}-{$this->id}.jpg";
    }

    /**
     * Where the site keeps the video's thumbnail, best first: an image's address, or an oEmbed
     * answer whose thumbnail_url names it.
     *
     * @return list<array{0: 'image'|'oembed', 1: string}>
     */
    public function thumbnailSources(): array
    {
        $vimeo = "https://vimeo.com/{$this->id}".($this->hash !== '' ? "/{$this->hash}" : '');

        return match ($this->site) {
            'youtube' => [['image', "https://i.ytimg.com/vi/{$this->id}/maxresdefault.jpg"], ['image', "https://i.ytimg.com/vi/{$this->id}/hqdefault.jpg"]],
            'vimeo' => [['oembed', 'https://vimeo.com/api/oembed.json?'.http_build_query(['url' => $vimeo, 'width' => 1920])]],
            'dailymotion' => [['image', "https://www.dailymotion.com/thumbnail/video/{$this->id}"]],
            default => [['oembed', 'https://www.loom.com/v1/oembed?'.http_build_query(['url' => "https://www.loom.com/share/{$this->id}"])]],
        };
    }

    /**
     * @param  list<string>  $path
     * @param  array<array-key, mixed>  $query
     */
    private static function youtube(string $address, string $host, array $path, array $query): ?self
    {
        $id = match (true) {
            $host === 'youtu.be' => $path[0] ?? null,
            in_array($path[0] ?? '', ['embed', 'shorts', 'live', 'v'], true) => $path[1] ?? null,
            ($path[0] ?? '') === 'watch' => $query['v'] ?? null,
            default => null,
        };

        if (! is_string($id) || preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) !== 1) {
            return null;
        }

        $start = $query['t'] ?? $query['start'] ?? '';

        return new self('youtube', $id, $address, start: self::seconds(is_string($start) ? $start : ''));
    }

    /** "90", "90s" or "1h2m30s" in seconds; 0 when it is none of these. */
    private static function seconds(string $value): int
    {
        if (preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$/D', $value, $parts) !== 1) {
            return 0;
        }

        return ((int) ($parts[1] ?? 0)) * 3600 + ((int) ($parts[2] ?? 0)) * 60 + (int) ($parts[3] ?? 0);
    }

    /**
     * vimeo.com/76979871, vimeo.com/76979871/8272103f6e (unlisted), vimeo.com/channels/staffpicks/76979871,
     * player.vimeo.com/video/76979871?h=8272103f6e.
     *
     * @param  list<string>  $path
     * @param  array<array-key, mixed>  $query
     */
    private static function vimeo(string $address, string $host, array $path, array $query): ?self
    {
        $at = array_find_key($path, fn (string $part): bool => ctype_digit($part));

        if (! is_int($at)) {
            return null;
        }

        $hash = $query['h'] ?? ($host === 'vimeo.com' ? $path[$at + 1] ?? '' : '');
        $hash = is_string($hash) && preg_match('/^[0-9a-f]+$/D', $hash) === 1 ? $hash : '';

        return new self('vimeo', $path[$at], $address, $hash);
    }

    /** @param  list<string>  $path */
    private static function dailymotion(string $address, string $host, array $path): ?self
    {
        $id = match (true) {
            $host === 'dai.ly' => $path[0] ?? '',
            ($path[0] ?? '') === 'video' => $path[1] ?? '',
            ($path[0] ?? '') === 'embed' && ($path[1] ?? '') === 'video' => $path[2] ?? '',
            default => '',
        };
        // Older links add the title after the id: /video/x8abc12_some-title.
        $id = explode('_', $id)[0];

        return preg_match('/^x[A-Za-z0-9]+$/D', $id) === 1 ? new self('dailymotion', $id, $address) : null;
    }

    /** @param  list<string>  $path */
    private static function loom(string $address, array $path): ?self
    {
        $id = $path[1] ?? '';

        return in_array($path[0] ?? '', ['share', 'embed'], true) && preg_match('/^[0-9a-f]{32}$/D', $id) === 1 ? new self('loom', $id, $address) : null;
    }
}
