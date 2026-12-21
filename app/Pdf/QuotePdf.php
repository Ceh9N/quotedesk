<?php

namespace App\Pdf;

use App\Models\Quote;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

final class QuotePdf
{
    public static function render(Quote $quote): string
    {
        // The page needs no files, scripts or network, so all of them stay off.
        $options = new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            // The bundled font with the widest range of letters.
            'defaultFont' => 'DejaVu Sans',
            // Font metrics are cached here. The app directory is read-only.
            'fontCache' => sys_get_temp_dir(),
            'tempDir' => sys_get_temp_dir(),
        ]);

        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('shared.pdf', ['quote' => $quote, 'totals' => $quote->totals()])->render(), 'UTF-8');
        $pdf->render();
        $pdf->addInfo('Title', $quote->number());
        $pdf->getCanvas()->page_text(
            42, 806, $quote->number().' · Page {PAGE_NUM} of {PAGE_COUNT}',
            $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.33, 0.38, 0.44],
        );

        return (string) $pdf->output();
    }

    public static function download(Quote $quote): Response
    {
        return response(self::render($quote), headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$quote->number()}.pdf\"",
        ]);
    }
}
