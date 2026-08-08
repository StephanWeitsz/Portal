<?php

namespace Packages\Rules\Services;

use Illuminate\Support\Collection;
use Packages\Rules\Models\HoaRule;

class HoaRulesPdfGenerator
{
    /**
     * @param  Collection<int, HoaRule>  $rules
     */
    public function generate(Collection $rules): string
    {
        $lines = $this->documentLines($rules);
        $pages = array_chunk($lines, 42);
        $objects = [];
        $pageObjectIds = [];

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        $nextObjectId = 4;

        foreach ($pages as $pageLines) {
            $contentObjectId = $nextObjectId++;
            $pageObjectId = $nextObjectId++;
            $pageObjectIds[] = $pageObjectId;

            $stream = $this->pageStream($pageLines);

            $objects[$contentObjectId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
            $objects[$pageObjectId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentObjectId} 0 R >>";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.collect($pageObjectIds)->map(fn (int $id): string => "{$id} 0 R")->join(' ').'] /Count '.count($pageObjectIds).' >>';
        ksort($objects);

        return $this->compile($objects);
    }

    /**
     * @param  Collection<int, HoaRule>  $rules
     * @return array<int, string>
     */
    private function documentLines(Collection $rules): array
    {
        $lines = [
            'HOA Rules',
            'Generated '.now()->format('Y-m-d H:i'),
            '',
        ];

        if ($rules->isEmpty()) {
            return [...$lines, 'No approved rules are currently available.'];
        }

        foreach ($rules->groupBy('category') as $category => $categoryRules) {
            $lines[] = strtoupper((string) $category);

            foreach ($categoryRules as $rule) {
                $effectiveDate = $rule->effective_date?->format('Y-m-d') ?? 'Not set';
                $lines[] = $rule->title.' (effective '.$effectiveDate.')';

                foreach ($this->wrap($rule->description, 92) as $line) {
                    $lines[] = '  '.$line;
                }

                $lines[] = '';
            }
        }

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    private function wrap(string $text, int $width): array
    {
        return explode("\n", wordwrap(preg_replace('/\s+/', ' ', trim($text)), $width));
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function pageStream(array $lines): string
    {
        $stream = "BT\n/F1 11 Tf\n50 742 Td\n14 TL\n";

        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $stream .= "T*\n";
            }

            $stream .= '('.$this->escape($line).") Tj\n";
        }

        return $stream.'ET';
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    /**
     * @param  array<int, string>  $objects
     */
    private function compile(array $objects): string
    {
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= count($objects); $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }
}
