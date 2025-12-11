<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_temperature_graph_generate($imei, $dtf, $dtt, $sensors, ?string $format = null)
{
    global $gsValues, $la, $user_id;

    $direction = get_language_direction();

    $result = '';

    $accuracy = getObjectAccuracy($imei);

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);

    if ((count($route) == 0) || ($sensors == false)) {
        return false;
    }

    usort($sensors, function ($a, $b) {
        return strcmp($a["name"], $b["name"]);
    });

    // loop per sensors
    for ($i = 0; $i < count($sensors); ++$i) {
        $graph = [];
        $graph['data'] = [];
        $graph['data_index'] = [];

        // prepare graph plot id
        $graph_plot_id = $imei . '_' . $i;

        // prepare data
        $sensor = $sensors[$i];

        for ($j = 0; $j < count($route); ++$j) {
            $dt_tracker = $route[$j][0];
            $dt_tracker_timestamp = strtotime($dt_tracker) * 1000;

            if ($sensor['type'] == 'speed') {
                $value = $route[$j][5];
            } else if ($sensor['type'] == 'altitude') {
                $value = $route[$j][3];
            } else {
                if ($sensor['type'] == 'fuelsumup') {
                    $data = [];
                    $data['value'] = 0;
                    $data['value_full'] = '';

                    if (!isset($fuel_sensors)) {
                        $fuel_sensors = getSensorFromType($imei, 'fuel');
                    }

                    for ($k = 0; $k < count($fuel_sensors); ++$k) {
                        if ($fuel_sensors[$k]['result_type'] == 'value') {
                            $sensor_data = getSensorValue($route[$j][6], $fuel_sensors[$k]);
                            $data['value'] += $sensor_data['value'];
                        }
                    }

                    $data['value'] = round($data['value'] * 100) / 100;

                    $data['value_full'] = $sensor['units'];
                    $data['value_full'] .= ' ' . $sensor['units'];
                } else {
                    $data = getSensorValue($route[$j][6], $sensor);
                }

                if ($sensor['type'] == 'engh') {
                    $data['value'] = $data['value'] / 60 / 60;
                    $data['value'] = round($data['value'] * 100) / 100;
                }

                $value = $data['value'];
            }

            $graph['data'][] = [$dt_tracker_timestamp, $value];
            $graph['data_index'][$dt_tracker_timestamp] = $j;
        }

        // set units
        if ($sensor['type'] == 'odo') {
            $graph['units'] = get_language_translation($la['UNIT_DISTANCE'], $format);
            $graph['result_type'] = $sensor['result_type'];
        } else if ($sensor['type'] == 'engh') {
            $graph['units'] = get_language_translation($la['UNIT_H'], $format);
            $graph['result_type'] = $sensor['result_type'];
        } else {
            $graph['units'] = $sensor['units'];
            $graph['result_type'] = $sensor['result_type'];
        }

        $result .= '<script type="text/javascript">$(document).ready(function () {var graph = ' . json_encode($graph) . ';initGraph("' . $graph_plot_id . '", graph);})</script>';

        $result .= '<div dir="' . $direction . '" class="graph-controls">';

        if (($sensor['type'] != 'speed') && ($sensor['type'] != 'altitude')) {
            $result .= '<div dir="' . $direction . '" class="graph-controls-left"><b>' . get_language_translation($la['SENSOR'], $format) . ':</b> ' . $sensor['name'] . '</div>';
        }

        $result .= '<div dir="' . $direction . '" class="graph-controls-right">
					<div id="graph_label_' . $graph_plot_id . '" class="graph-label"></div>
					
					<a href="#" onclick="graphPanLeft(\'' . $graph_plot_id . '\');">
						<div class="panel-button" title="' . get_language_translation($la['PAN_LEFT'], $format) . '">
							<img src="' . $gsValues['URL_ROOT'] . '/theme/images/arrow-left.svg" width="12px" border="0"/>
						</div>
					</a>
					
					<a href="#" onclick="graphPanRight(\'' . $graph_plot_id . '\');">
						<div class="panel-button" title="' . get_language_translation($la['PAN_RIGHT'], $format) . '">
							<img src="' . $gsValues['URL_ROOT'] . '/theme/images/arrow-right.svg" width="12px" border="0"/>
						</div>
					</a>
					  
					<a href="#" onclick="graphZoomIn(\'' . $graph_plot_id . '\');">
						<div class="panel-button" title="' . get_language_translation($la['ZOOM_IN'], $format) . '">
							<img src="' . $gsValues['URL_ROOT'] . '/theme/images/plus.svg" width="12px" border="0"/>
						</div>
					</a>
					
					<a href="#" onclick="graphZoomOut(\'' . $graph_plot_id . '\');">
						<div class="panel-button" title="' . get_language_translation($la['ZOOM_OUT'], $format) . '">
							<img src="' . $gsValues['URL_ROOT'] . '/theme/images/minus.svg" width="12px" border="0"/>
						</div>
					</a>
				</div>
			</div>
			<div dir="' . $direction . '" id="graph_plot_' . $graph_plot_id . '" style="height: 150px; width:100%;"></div>';
    }

    return $result;
}
