<?php
use Dompdf\Dompdf;
use Dompdf\Options;

require_once __DIR__ . '/../vendor/autoload.php';

class PdfHelper {
    /**
     * Generate PDF from HTML content using DomPDF
     * 
     * @param string $htmlContent The HTML structure of the payslip
     * @param string $filename The name of the file to output
     * @param bool $stream If true, render in browser. If false, return binary output.
     */
    public static function generate($htmlContent, $filename = 'payslip.pdf', $stream = true, $forceDownload = false) {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true); // Allows external assets/images
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($htmlContent);
        
        // Setup paper layout
        $dompdf->setPaper('A4', 'portrait');
        
        // Render HTML to PDF
        $dompdf->render();
        
        if ($stream) {
            // Attachment = true forces browser to download; false = inline display
            $dompdf->stream($filename, ["Attachment" => $forceDownload]);
            exit();
        } else {
            // Returns binary string (for attachment/saving)
            return $dompdf->output();
        }
    }
}
?>
