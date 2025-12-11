<?php

session_start();

require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/fn_common.php';
if (version_compare(PHP_VERSION, '5.5.0', '>=')) {
    require_once __DIR__ . '/../tools/html2pdf.php';
} else {
    require_once __DIR__ . '/../tools/html2pdf080.php';
}

require_once __DIR__ . '/../func/fn_route.php';
require_once __DIR__ . '/../tools/statistic/statistic.php';
require_once __DIR__ . '/../tools/statistic/statistic_data.php';

require_once __DIR__ . '/../tools/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

require_once __DIR__ . '/../tools/phpoffice/phpspreadsheet/vendor/autoload.php';

require_once __DIR__ . '/../tools/ar-php-master/src/Arabic.php';

use ArPHP\I18N\Arabic;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;

// checkUserSession();

loadLanguage($_SESSION['language'], $_SESSION['units']);
global $la;

// if ($_SESSION['privileges'] === 'subuser') {
// $user_id = $_SESSION['manager_id'];
// } else {
// $user_id = $_SESSION['user_id'];
// }

$postData = json_decode(file_get_contents('php://input'), true);

if (!isset($postData['type']) || !in_array($postData['type'], ['pdf', 'xls'])) {
    fn_statistic_download_error_response_bad_request('Malformed request: missing or invalid parameters provided');
}

if (!isset($postData['user_id'])) {
    fn_statistic_download_error_response_bad_request('Malformed request: missing or invalid parameters provided');
}

$user_id = isset($postData['user_id']) ? trim($postData['user_id']) : null;
if (!statistic_validate_user_id($user_id)) {
    fn_statistic_download_error_response_bad_request('Malformed request: missing or invalid parameters provided');
}

function fn_statistic_download_error_response_bad_request(string $message, string $error = 'Bad Request'): void
{
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: application/json');
    echo json_encode(['error' => $error, 'message' => $message], JSON_THROW_ON_ERROR);
    exit(0);
}

function fn_statistic_download_error_response_not_found(string $message, string $error = 'Not Found'): void
{
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: application/json');
    echo json_encode(['error' => $error, 'message' => $message], JSON_THROW_ON_ERROR);
    exit(0);
}

function fn_statistic_download_success_response(string $content): void
{
    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json');
    echo $content;
    exit(0);
}

$date_to = date('Y-m-d H:i:s');
$date_from = date('Y-m-d H:i:s', strtotime('-12 month'));
$language_direction = isset($_SESSION['language']) && $_SESSION['language'] === 'arabic' ? 'rtl' : 'ltr';

$data = statistic_find_status_data_by_user_id($user_id, $date_from, $date_to, $language_direction, $postData['type']);

if ($postData['type'] === 'xls') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setRightToLeft($language_direction === 'rtl');

    $sheet->setCellValue('A1', $la['STATISTIC_IMEI']);
    $sheet->setCellValue('B1', $la['REPORT_TIME_SHEET_VEHICLE_NAME']);
    $sheet->setCellValue('C1', $la['STATISTIC_STATUS']);
    $sheet->setCellValue('D1', $la['STATISTIC_STATUS_LABEL']);
    $sheet->setCellValue('E1', $la['STATISTIC_DATE_FROM']);
    $sheet->setCellValue('F1', $la['STATISTIC_DATE_TO']);

    $headerStyle = [
        'font' => [
            'bold' => true,
        ],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'startColor' => [
                'rgb' => 'CCCCCC',
            ],
        ],
        'alignment' => [
            'horizontal' => $language_direction === 'rtl' ?
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT :
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
        ],
    ];
    $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);

    $dataStyle = [
        'alignment' => [
            'horizontal' => $language_direction === 'rtl' ?
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT :
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
        ],
    ];

    $row = 2;
    foreach ($data as $imei => $details) {
        $dateFrom = $details['location'][0][0] ?? '';
        $dateTo = $details['location'][0][1] ?? '';

        $sheet->setCellValue('A' . $row, $imei);
        $sheet->setCellValue('B' . $row, $details['vehicle_name']);
        $sheet->setCellValue('C' . $row, $details['status']);
        $sheet->setCellValue('D' . $row, $details['status_label']);
        $sheet->setCellValue('E' . $row, $dateFrom);
        $sheet->setCellValue('F' . $row, $dateTo);

        $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($dataStyle);

        $row++;
    }

    foreach (range('A', 'E') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xls($spreadsheet);

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="status_report.xls"');
    header('Cache-Control: max-age=0');

    $writer->save('php://output');
    exit(0);
}

if ($postData['type'] === 'pdf') {
    $html = '
    <html dir="' . $language_direction . '">
    <head dir="' . $language_direction . '">
        <style>
            ' . get_template_direction_styles($language_direction) . '
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            th, td {
                border-bottom: 1px solid #ddd;
                padding-top: 1px;
                padding-right: 5px;
                padding-bottom: 1px;
                padding-left: 5px;
                line-height: 1.2;
                vertical-align: middle;
                font-size: 10px;
            }
            th {
                background-color: #f2f2f2;
                font-weight: bold;
                padding-top: 5px;
                padding-right: 10px;
                padding-bottom: 5px;
                padding-left: 0px;
            }
            tr {
                page-break-inside: avoid;
            }
            td {
                word-wrap: break-word;
                max-width: 300px;
            }
        </style>
    </head>
    <body dir="' . $language_direction . '">
        <table dir="' . $language_direction . '">
            <tr dir="' . $language_direction . '">
                <th dir="' . $language_direction . '" style="width: 15%;">' . get_language_translation($la['STATISTIC_IMEI'], $language_direction) . '</th>
                <th dir="' . $language_direction . '" style="width: 15%;">' . get_language_translation($la['REPORT_TIME_SHEET_VEHICLE_NAME'], $language_direction) . '</th>
                <th dir="' . $language_direction . '" style="width: 5%;">' . get_language_translation($la['STATISTIC_STATUS'], $language_direction) . '</th>
                <th dir="' . $language_direction . '" style="width: 30%;">' . get_language_translation($la['STATISTIC_STATUS_LABEL'], $language_direction) . '</th>
                <th dir="' . $language_direction . '" style="width: 15%;">' . get_language_translation($la['STATISTIC_DATE_FROM'], $language_direction) . '</th>
                <th dir="' . $language_direction . '" style="width: 15%;">' . get_language_translation($la['STATISTIC_DATE_TO'], $language_direction) . '</th>
            </tr>';

    foreach ($data as $imei => $details) {
        $dateFrom = $details['location'][0][0] ?? '';
        $dateTo = $details['location'][0][1] ?? '';

        $html .= sprintf('
            <tr dir="' . $language_direction . '">
                <td dir="' . $language_direction . '">%s</td>
                <td dir="' . $language_direction . '">%s</td>
                <td dir="' . $language_direction . '">%s</td>
                <td dir="' . $language_direction . '">%s</td>
                <td dir="' . $language_direction . '">%s</td>
                <td dir="' . $language_direction . '">%s</td>
            </tr>',
            htmlspecialchars($imei),
            htmlspecialchars($details['vehicle_name']),
            htmlspecialchars(get_language_translation($details['status'], $language_direction)),
            htmlspecialchars($details['status_label']),
            htmlspecialchars($dateFrom),
            htmlspecialchars($dateTo)
        );
    }

    $html .= '
        </table>
    </body>
    </html>';

    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isPhpEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="status_report.pdf"');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    echo $dompdf->output();
    exit(0);
}

function get_template_direction_styles(string $language_direction): string
{
    $styles = null;

    if ($language_direction === 'ltr') {
        $styles .= "@import url(https://fonts.googleapis.com/css?family=Open+Sans:400,600,300,700&subset=latin,greek,greek-ext,cyrillic,cyrillic-ext,latin-ext,vietnamese);";
        $styles .= "html, body {
					margin: 10px;
					padding: 0px;
					font-size: 11px;
					font-family: 'DejaVu Sans';
					direction: ltr !important;
					text-align: left !important;
					color: #444444;
				}";
        $styles .= "html *{direction: ltr !important; text-align: left !important;}";
        $styles .= "body *{direction: ltr !important; text-align: left !important;}";
    }

    if ($language_direction === 'rtl') {
        $styles .= "@import url('https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400;1,700&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');";
        $styles .= "@font-face {
                    font-family: 'Amiri';
                    src: url('https://iot.alrakeen.sa/fonts/Amiri-Regular.ttf') format('truetype');
                }";
        $styles .= "html, body {
					margin: 10px;
					padding: 0px;
					font-size: 11px;
					font-family: 'DejaVu Sans';
					direction: rtl !important;
					text-align: right !important;
					color: #444444;
				}";
        $styles .= "html *{direction: rtl !important; text-align: right !important;}";
        $styles .= "body *{direction: rtl !important; text-align: right !important;}";
    }

    return $styles;
}

function get_language_translation(?string $string = null, ?string $language_direction = null): ?string
{
    return  $language_direction === 'rtl' ? (new Arabic())->utf8Glyphs($string) : $string;
}

exit(0);
