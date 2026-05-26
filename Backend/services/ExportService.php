<?php
// ============================================================
// File: backend/services/ExportService.php
// Purpose: CSV and basic PDF export helpers
// ============================================================

class ExportService
{
    // ── Stream CSV ─────────────────────────────────────────────
    public static function streamCsv(array $rows, string $filename): void
    {
        if (empty($rows)) {
            Response::success([], 'Sem dados para exportar.');
        }

        // Clear any output buffer
        while (ob_get_level()) ob_end_clean();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        // UTF-8 BOM for Excel
        echo "\xEF\xBB\xBF";

        $handle = fopen('php://output', 'w');

        // Header row
        fputcsv($handle, array_keys($rows[0]), ';');

        // Data rows
        foreach ($rows as $row) {
            fputcsv($handle, array_values($row), ';');
        }

        fclose($handle);
        exit;
    }

    // ── Generate simple HTML→PDF (pure PHP, no lib required) ──
    public static function streamSimplePdf(array $rows, string $title, string $filename): void
    {
        if (empty($rows)) {
            Response::success([], 'Sem dados para exportar.');
        }

        while (ob_get_level()) ob_end_clean();

        $headers = array_keys($rows[0]);
        $date    = date('d/m/Y H:i');

        $html  = '<!DOCTYPE html><html><head><meta charset="UTF-8">';
        $html .= '<title>' . htmlspecialchars($title) . '</title>';
        $html .= '<style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
            h1   { font-size: 18px; color: #FF6B35; margin-bottom: 4px; }
            .meta { font-size: 10px; color: #888; margin-bottom: 16px; }
            table { width: 100%; border-collapse: collapse; }
            th { background: #FF6B35; color: #fff; padding: 6px 10px; text-align: left; font-size: 10px; text-transform: uppercase; }
            td { padding: 5px 10px; border-bottom: 1px solid #eee; }
            tr:nth-child(even) td { background: #f9f9f9; }
            @page { margin: 15mm; }
        </style></head><body>';

        $html .= '<h1>' . htmlspecialchars($title) . '</h1>';
        $html .= '<p class="meta">Exportado em ' . $date . ' &nbsp;|&nbsp; ' . count($rows) . ' registo(s)</p>';
        $html .= '<table><thead><tr>';

        foreach ($headers as $h) {
            $html .= '<th>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $h))) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>' . htmlspecialchars((string)$cell) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        // Return as HTML file that the browser can print-to-PDF
        header('Content-Type: text/html; charset=UTF-8');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        echo $html;
        exit;
    }
}