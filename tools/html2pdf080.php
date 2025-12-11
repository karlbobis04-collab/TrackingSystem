<?php

use Dompdf\Dompdf;
use Dompdf\Options;

require_once '../tools/dompdf080/autoload.inc.php';

function html2pdf($html, ?string $direction = null)
{
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('dpi', '128');
    $options->set('enable_html5_parser', true);

    if ($direction === 'rtl') {
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultFont', 'Amiri');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isUnicodeEnabled', true);
    }

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    return $dompdf->output();
}
