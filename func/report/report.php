<?php

require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_get_possition($lat, $lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, ?string $format = null)
{
    global $ms, $_SESSION, $user_id, $markers_addr, $markers_addr_loaded, $zones_addr, $zones_addr_loaded;

    $direction = get_language_direction();

    $lat = sprintf('%0.6f', $lat);
    $lng = sprintf('%0.6f', $lng);

    if ($show_coordinates == 'true') {
        $position = '<a href="https://maps.google.com/maps?q=' . $lat . ',' . $lng . '&t=m" target="_blank">' . get_language_translation($lat . ' &deg;, ' . $lng . ' &deg;', $format) . '</a>';
    } else {
        $position = '';
    }

    if ($markers_addresses == 'true') {
        if ($markers_addr_loaded == false) {
            $q = "SELECT * FROM `gs_user_markers` WHERE `user_id`='" . $user_id . "'";
            $r = mysqli_query($ms, $q);

            while ($row = mysqli_fetch_array($r)) {
                $markers_addr[] = [$row['marker_id'], $row['marker_name'], $row['marker_lat'], $row['marker_lng'], $row['marker_radius']];
            }

            $markers_addr_loaded = true;
        }

        for ($j = 0; $j < count($markers_addr); ++$j) {
            $marker_name = $markers_addr[$j][1];
            $marker_lat = $markers_addr[$j][2];
            $marker_lng = $markers_addr[$j][3];
            $marker_radius = $markers_addr[$j][4];

            $dist = getLengthBetweenCoordinates($lat, $lng, $marker_lat, $marker_lng);
            $dist = convDistanceUnits($dist, 'km', $_SESSION["unit_distance"]);

            if ($dist <= $marker_radius) {
                if ($position == '') {
                    $position = get_language_translation($marker_name, $format);
                } else {
                    $position .= ' - ' . get_language_translation($marker_name, $format);
                }

                return $position;
            }
        }
    }

    if ($zones_addresses == 'true') {
        if ($zones_addr_loaded == false) {
            $q = "SELECT * FROM `gs_user_zones` WHERE `user_id`='" . $user_id . "'";
            $r = mysqli_query($ms, $q);

            while ($row = mysqli_fetch_array($r)) {
                $zones_addr[] = [$row['zone_id'], $row['zone_name'], $row['zone_vertices']];
            }

            $zones_addr_loaded = true;
        }

        for ($j = 0; $j < count($zones_addr); ++$j) {
            $zone_name = $zones_addr[$j][1];
            $zone_vertices = $zones_addr[$j][2];

            $isPointInPolygon = isPointInPolygon($zone_vertices, $lat, $lng);

            if ($isPointInPolygon) {
                if ($position == '') {
                    $position = get_language_translation($zone_name, $format);
                } else {
                    $position .= ' - ' . get_language_translation($zone_name, $format);
                }

                return $position;
            }
        }
    }

    if ($show_addresses == 'true') {
        $address = geocoderGetAddress($lat, $lng);

        if ($address != '') {
            if ($position == '') {
                $position = get_language_translation($address, $format);
            } else {
                $position .= ' - ' . get_language_translation($address, $format);
            }
        }
    }

    return $position;
}

