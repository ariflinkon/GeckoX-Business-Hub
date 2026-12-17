<?php

namespace App\Support;

/**
 * Length and SMS parts of a text. Plain English fits GSM-7 (160 characters in one SMS, 153 per part after that);
 * any other character, such as Bangla or an emoji, makes the whole text Unicode (70 in one SMS, 67 per part).
 * GSM-7 extension characters (^ { } \ [ ] ~ | €) take two places.
 */
class SmsText
{
    /** One-SMS limits that SMS templates are held to (Outreach → Templates → SMS). */
    public const GSM_LIMIT = 160;

    public const UNICODE_LIMIT = 70;

    protected const GSM_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    protected const GSM_EXTENDED = '^{}\\[~]|€';

    /** @return array{encoding: string, label: string, chars: int, limit: int, segments: int, single: bool} */
    public static function analyze(string $text): array
    {
        $text = str_replace("\r\n", "\n", $text);
        $chars = mb_str_split($text);
        $gsm = true;
        $length = 0;
        foreach ($chars as $c) {
            if (mb_strpos(self::GSM_BASIC, $c) !== false) {
                $length++;
            } elseif (mb_strpos(self::GSM_EXTENDED, $c) !== false) {
                $length += 2;
            } else {
                $gsm = false;
                break;
            }
        }
        if (! $gsm) {
            $length = count($chars);
        }
        [$single, $multi] = $gsm ? [self::GSM_LIMIT, 153] : [self::UNICODE_LIMIT, 67];

        return [
            'encoding' => $gsm ? 'gsm' : 'unicode',
            'label' => $gsm ? 'English (GSM-7)' : 'Unicode (Bangla)',
            'chars' => $length,
            'limit' => $single,
            'segments' => $length === 0 ? 0 : ($length <= $single ? 1 : (int) ceil($length / $multi)),
            'single' => $length <= $single,
        ];
    }

    public static function parts(string $text): int
    {
        return max(1, self::analyze($text)['segments']);
    }

    /** "52 / 70 characters · Unicode (Bangla) · 1 SMS" */
    public static function counter(?string $text): string
    {
        $a = self::analyze((string) $text);

        return $a['chars'].' / '.$a['limit'].' characters · '.$a['label'].' · '.$a['segments'].' SMS'
            .($a['single'] ? '' : ' — too long for one SMS');
    }
}
