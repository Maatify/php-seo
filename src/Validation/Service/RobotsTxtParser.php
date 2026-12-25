<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

/** @internal */
final class RobotsTxtParser
{
    /**
     * Returns one record for each line that is not blank or a comment. The name is empty when the line has no colon.
     *
     * @return list<array{name: string, value: string, line: int}>
     */
    public static function parse(string $content): array
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $lines = preg_split('/\r\n|\n|\r/', $content);
        if ($lines === false) {
            return [];
        }

        $records = [];
        foreach ($lines as $lineIndex => $line) {
            $line = explode('#', $line, 2)[0];
            if (trim($line) === '') {
                continue;
            }

            $separator = strpos($line, ':');
            $records[] = [
                'name' => $separator === false ? '' : strtolower(trim(substr($line, 0, $separator))),
                'value' => trim($separator === false ? $line : substr($line, $separator + 1), " \t"),
                'line' => $lineIndex + 1,
            ];
        }

        return $records;
    }
}
