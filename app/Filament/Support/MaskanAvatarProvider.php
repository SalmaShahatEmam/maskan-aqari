<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class MaskanAvatarProvider implements AvatarProvider
{
    public function get(Model | Authenticatable $record): string
    {
        $name = (string) Filament::getNameForDefaultAvatar($record);

        return self::monogramDataUri($name, '#0f766e', '#ffffff');
    }

    public static function monogramDataUri(?string $name, string $bg = '#0f766e', string $fg = '#ffffff'): string
    {
        $initials = self::extractInitials($name);
        $safeInitials = htmlspecialchars($initials, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80">
  <defs>
    <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$bg}" />
      <stop offset="100%" stop-color="#115e59" />
    </linearGradient>
  </defs>
  <rect width="80" height="80" rx="40" fill="url(#g)" />
  <text x="50%" y="52%" dominant-baseline="central" text-anchor="middle" fill="{$fg}" font-family="IBM Plex Sans Arabic, Segoe UI, Tahoma, sans-serif" font-size="30" font-weight="700">{$safeInitials}</text>
</svg>
SVG;

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private static function extractInitials(?string $name): string
    {
        $clean = trim((string) $name);

        if ($clean === '') {
            return 'M';
        }

        $parts = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // If the text is Arabic, a single clean character reads much sharper inside a circular avatar.
        if (preg_match('/\p{Arabic}/u', $clean)) {
            $firstWord = $parts[0] ?? $clean;

            if (count($parts) > 1 && in_array($firstWord, ['شركة', 'مؤسسة', 'مكتب', 'مجموعة'], true)) {
                $secondWord = $parts[1];
                $stripped = preg_replace('/^ال/u', '', $secondWord) ?: $secondWord;

                return mb_substr($stripped, 0, 1);
            }

            return mb_substr($firstWord, 0, 1);
        }

        $letters = array_map(
            static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)),
            array_slice($parts, 0, 2),
        );

        return implode('', $letters) ?: 'M';
    }
}
