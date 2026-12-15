<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;

class VideoMetadataFetcher
{
    public static function fetch(string $url, bool $fresh = false): array
    {
        $url = trim($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => 'Format URL tidak valid.'];
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return ['ok' => false, 'error' => 'URL harus menggunakan http atau https.'];
        }

        // Anti-SSRF: blokir localhost dan IP privat/reserved
        $ip = gethostbyname($host);
        if ($host === 'localhost' || ($ip !== $host && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            return ['ok' => false, 'error' => 'Host URL tidak diizinkan.'];
        }

        $cacheKey = 'video_meta_' . md5($url);
        if (!$fresh && ($cached = Cache::get($cacheKey))) {
            return $cached;
        }

        $script = base_path('scripts/fetch_video_meta.py');
        $python = is_executable('/opt/homebrew/bin/python3') ? '/opt/homebrew/bin/python3' : 'python3';

        $result = Process::timeout(15)->run([$python, $script, $url]);
        if (!$result->successful()) {
            return [
                'ok' => false,
                'error' => 'Gagal menjalankan scraper Python: ' . trim($result->errorOutput()),
            ];
        }

        $decoded = json_decode(trim($result->output()), true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => 'Respon scraper tidak valid.'];
        }

        if (!empty($decoded['ok'])) {
            Cache::put($cacheKey, $decoded, 600);
        }

        return $decoded;
    }
}
