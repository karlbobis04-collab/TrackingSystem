<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_expenses_generate($imeis, $dtf, $dtt, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '';

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    if (in_array("date", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DATE'], $format) . '</th>';
    }

    if (in_array("name", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['NAME'], $format) . '</th>';
    }

    if (in_array("object", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';
    }

    if (in_array("quantity", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['QUANTITY'], $format) . '</th>';
    }

    if (in_array("cost", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['COST'], $format) . '</th>';
    }

    if (in_array("supplier", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['SUPPLIER'], $format) . '</th>';
    }

    if (in_array("buyer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['BUYER'], $format) . '</th>';
    }

    if (in_array("odometer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ODOMETER'], $format) . '</th>';
    }

    if (in_array("engine_hours", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_HOURS'], $format) . '</th>';
    }

    if (in_array("description", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DESCRIPTION'], $format) . '</th>';
    }

    $result .= '</tr>';

    $imeis_str = '';
    for ($i = 0; $i < count($imeis); ++$i) {
        $imeis_str .= '"' . $imeis[$i] . '",';
    }
    $imeis_str = rtrim($imeis_str, ',');

    $q = "SELECT * FROM `gs_user_expenses` WHERE `imei` IN (" . $imeis_str . ") AND dt_expense BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_expense DESC";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

    if ($count == 0) {
        $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '" align="center" colspan="10">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr>';
    }

    $total_quantity = 0;
    $total_cost = 0;

    while ($row = mysqli_fetch_array($r)) {
        $dt_expense = convUserTimezone($row['dt_expense']);
        $name = $row['name'];
        $imei = $row['imei'];
        $quantity = $row["quantity"];
        $cost = $quantity * $row["cost"] . ' ' . $_SESSION["currency"];
        $supplier = $row["supplier"];
        $buyer = $row["buyer"];
        $desc = $row["desc"];

        // odometer and engine hours
        $odometer = floor(convDistanceUnits($row['odometer'], 'km', $_SESSION["unit_distance"]));

        $engine_hours = floor($row['engine_hours'] / 60 / 60);

        $total_quantity += $quantity;
        $total_cost += $cost;

        $object_name = getObjectName($imei);

        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("date", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $dt_expense . '</td>';
        }

        if (in_array("name", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $name . '</td>';
        }

        if (in_array("object", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $object_name . '</td>';
        }

        if (in_array("quantity", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $quantity . '</td>';
        }

        if (in_array("cost", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $cost . '</td>';
        }

        if (in_array("supplier", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $supplier . '</td>';
        }

        if (in_array("buyer", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $buyer . '</td>';
        }

        if (in_array("odometer", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $odometer . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("engine_hours", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $engine_hours . ' ' . get_language_translation($la['UNIT_H'], $format) . '</td>';
        }

        if (in_array("description", $data_items)) {
            $result .= '<td dir="' . $direction . '" style="max-width: 250px;">' . $desc . '</td>';
        }

        $result .= '</tr>';
    }

    if (in_array("total", $data_items)) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("date", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("name", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("object", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("quantity", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $total_quantity . '</td>';
        }

        if (in_array("cost", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $total_cost . ' ' . $_SESSION["currency"] . '</td>';
        }

        if (in_array("supplier", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("buyer", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("odometer", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("engine_hours", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("description", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
    }

    $result .= '</table>';

    return $result;
}
