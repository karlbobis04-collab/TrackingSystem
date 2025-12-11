<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_image_gallery_generate($imei, $dtf, $dtt, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $ms, $gsValues, $la, $user_id;

    $direction = get_language_direction();

    $result = '';

    $q = "SELECT * FROM `gs_object_img` WHERE `imei`='" . $imei . "' AND dt_server BETWEEN '" . $dtf . "' AND '" . $dtt . "'";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

    if ($count == 0) {
        return false;
    }

    while ($row = mysqli_fetch_array($r)) {
        $img_file = $gsValues['URL_ROOT'] . '/data/img/' . $row['img_file'];

        $result .= '<table dir="' . $direction . '">';
        $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '" colspan="2"><img style="image-orientation: from-image; height: 480px;" src="' . $img_file . '"></td></tr>';

        if (in_array("time", $data_items)) {
            $result .= '<tr dir="' . $direction . '">
						<td dir="' . $direction . '"><strong>' . get_language_translation($la['TIME'], $format) . ':</strong></td>
						<td dir="' . $direction . '">' . convUserTimezone($row['dt_tracker']) . '</td>
					</tr>';
        }

        if (in_array("position", $data_items)) {
            $result .= '<tr dir="' . $direction . '">
						<td dir="' . $direction . '"><strong>' . get_language_translation($la['POSITION'], $format) . ':</strong></td>
						<td dir="' . $direction . '">' . report_get_possition($row['lat'], $row['lng'], $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>
					</tr>';
        }

        $result .= '</table>';
        $result .= '</br>';
    }

    return $result;
}
