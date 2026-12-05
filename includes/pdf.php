<?php

declare(strict_types=1);

/**
 * Minimal pure-PHP PDF 1.4 generator for single-donor reports (no external dependencies).
 */
final class SimplePdfDocument
{
    private const PAGE_WIDTH = 612.0;
    private const PAGE_HEIGHT = 792.0;
    private const MARGIN_X = 44.0;
    private const MARGIN_TOP = 48.0;
    private const MARGIN_BOTTOM = 48.0;

    /** @var array<int, string> */
    private array $pages = [];
    private string $currentStream = '';
    private float $cursorY = 0.0;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->cursorY = self::PAGE_HEIGHT - self::MARGIN_TOP;
    }

    public function addHeading(string $text, float $fontSize = 16.0): void
    {
        $this->ensureSpace($fontSize + 10.0);
        $this->drawText(self::MARGIN_X, $this->cursorY, $text, 'F2', $fontSize);
        $this->cursorY -= ($fontSize + 8.0);
    }

    public function addSubheading(string $text): void
    {
        $this->cursorY -= 6.0;
        $this->ensureSpace(22.0);
        $this->drawText(self::MARGIN_X, $this->cursorY, $text, 'F2', 11.5);
        $this->cursorY -= 4.0;
        $this->drawLine(self::MARGIN_X, $this->cursorY, self::PAGE_WIDTH - self::MARGIN_X, $this->cursorY);
        $this->cursorY -= 14.0;
    }

    public function addKeyValue(string $label, string $value): void
    {
        $this->ensureSpace(15.0);
        $this->drawText(self::MARGIN_X, $this->cursorY, $label . ':', 'F2', 9.5);
        $this->drawText(self::MARGIN_X + 135.0, $this->cursorY, $value, 'F1', 9.5);
        $this->cursorY -= 14.0;
    }

    public function addLine(string $text, float $fontSize = 9.5, string $font = 'F1'): void
    {
        $this->ensureSpace($fontSize + 5.0);
        $this->drawText(self::MARGIN_X, $this->cursorY, $text, $font, $fontSize);
        $this->cursorY -= ($fontSize + 4.5);
    }

    /**
     * @param array<int, array{text: string, width: float, align?: string}> $columns
     */
    public function addTableRow(array $columns, bool $header = false): void
    {
        $rowHeight = $header ? 17.0 : 14.5;
        $this->ensureSpace($rowHeight);
        $x = self::MARGIN_X;
        $font = $header ? 'F2' : 'F1';
        $fontSize = $header ? 8.5 : 8.5;

        foreach ($columns as $col) {
            $maxChars = max(4, (int) floor($col['width'] / 4.7));
            $cellText = $this->truncate($col['text'], $maxChars);
            $this->drawText($x, $this->cursorY, $cellText, $font, $fontSize);
            $x += $col['width'];
        }

        $this->cursorY -= ($rowHeight - 4.0);
        if ($header) {
            $this->drawLine(self::MARGIN_X, $this->cursorY, self::PAGE_WIDTH - self::MARGIN_X, $this->cursorY);
            $this->cursorY -= 10.0;
        }
    }

    public function render(): string
    {
        $pages = $this->pages;
        if ($this->currentStream !== '') {
            $pages[] = $this->currentStream;
        }
        if ($pages === []) {
            $pages[] = '';
        }

        $objects = [];
        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageRefs = [];
        $nextId = 5;
        foreach ($pages as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageRefs[] = $pageId . ' 0 R';

            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0F %.0F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count " . count($pageRefs) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 " . $count . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . $count . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->cursorY - $needed < self::MARGIN_BOTTOM) {
            $this->addPage();
        }
    }

    private function drawText(float $x, float $y, string $text, string $font, float $size): void
    {
        $escaped = $this->escapePdfText($text);
        $this->currentStream .= sprintf(
            "BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $x,
            $y,
            $escaped
        );
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->currentStream .= sprintf("0.5 w %.2F %.2F m %.2F %.2F l S\n", $x1, $y1, $x2, $y2);
    }

    private function truncate(string $text, int $maxChars): string
    {
        if (strlen($text) <= $maxChars) {
            return $text;
        }

        return substr($text, 0, max(1, $maxChars - 3)) . '...';
    }

    private function escapePdfText(string $text): string
    {
        $normalized = str_replace(["\r", "\n", "\t"], ' ', $text);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalized);
            if (is_string($converted)) {
                $normalized = $converted;
            }
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $normalized);
    }
}

