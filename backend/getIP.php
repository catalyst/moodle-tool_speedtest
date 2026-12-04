<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Reports the client's IP address and optional ISP information for LibreSpeed.
 *
 * The JSON response contains processedString for display and rawIspInfo for the
 * data returned by IPinfo, if available.
 *
 * @package    tool_speedtest
 * @copyright  Federico Dossena (LibreSpeed)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState -- Standalone LibreSpeed endpoint.
error_reporting(0);
$ip = "";
header('Content-Type: application/json; charset=utf-8');
if (isset($_GET["cors"])) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST');
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, s-maxage=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
} else if (!empty($_SERVER['X-Real-IP'])) {
    $ip = $_SERVER['X-Real-IP'];
} else if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    $ip = preg_replace("/,.*/", "", $ip); // Hosts are comma-separated, with the client first.
} else {
    $ip = $_SERVER['REMOTE_ADDR'];
}

$ip = preg_replace("/^::ffff:/", "", $ip);

// IPv6 loopback is a single address.
if ($ip == "::1") {
    echo json_encode(['processedString' => "localhost IPv6 access", 'rawIspInfo' => ""]);
    die();
}
// Simplified check for IPv6 link-local addresses (fe80::/10).
if (stripos($ip, 'fe80:') === 0) {
    echo json_encode(['processedString' => "link-local IPv6 access", 'rawIspInfo' => ""]);
    die();
}
// IPv4 loopback covers the entire 127/8 range.
if (strpos($ip, '127.') === 0) {
    echo json_encode(['processedString' => "localhost IPv4 access", 'rawIspInfo' => ""]);
    die();
}
if (strpos($ip, '10.') === 0) {
    echo json_encode(['processedString' => "private IPv4 access", 'rawIspInfo' => ""]);
    die();
}
if (preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $ip) === 1) {
    echo json_encode(['processedString' => "private IPv4 access", 'rawIspInfo' => ""]);
    die();
}
if (strpos($ip, '192.168.') === 0) {
    echo json_encode(['processedString' => "private IPv4 access", 'rawIspInfo' => ""]);
    die();
}
if (strpos($ip, '169.254.') === 0) {
    echo json_encode(['processedString' => "link-local IPv4 access", 'rawIspInfo' => ""]);
    die();
}

/**
 * Optimized algorithm from http://www.codexworld.com
 *
 * @param float $latitudefrom Origin latitude in degrees.
 * @param float $longitudefrom Origin longitude in degrees.
 * @param float $latitudeto Destination latitude in degrees.
 * @param float $longitudeto Destination longitude in degrees.
 *
 * @return float Distance in kilometres.
 */
function distance($latitudefrom, $longitudefrom, $latitudeto, $longitudeto) {
    $rad = M_PI / 180;
    $theta = $longitudefrom - $longitudeto;
    $dist = sin($latitudefrom * $rad) * sin($latitudeto * $rad)
        + cos($latitudefrom * $rad) * cos($latitudeto * $rad) * cos($theta * $rad);
    return acos($dist) / $rad * 60 * 1.853;
}

/**
 * Returns the optional token query string for IPinfo requests.
 *
 * @return string Token query string, or an empty string if no token is configured.
 */
function get_ipinfo_token_string() {
    $apikeyfile = "getIP_ipInfo_apikey.php";
    if (!file_exists($apikeyfile)) {
        return "";
    }
    require($apikeyfile);
    // phpcs:ignore moodle.NamingConventions.ValidVariableName -- Preserve compatibility with existing LibreSpeed configuration.
    $apikey = $IPINFO_APIKEY ?? '';
    if (empty($apikey)) {
        return "";
    }
    return "?token=" . $apikey;
}

if (isset($_GET["isp"])) {
    $isp = "";
    $rawispinfo = null;
    try {
        $json = file_get_contents("https://ipinfo.io/" . $ip . "/json" . get_ipinfo_token_string());
        $details = json_decode($json, true);
        $rawispinfo = $details;
        if (array_key_exists("org", $details)) {
            $isp .= $details["org"];
            $isp = preg_replace("/AS\d{1,}\s/", "", $isp); // Remove AS##### from the ISP name, if present.
        } else {
            $isp .= "Unknown ISP";
        }
        if (array_key_exists("country", $details)) {
            $isp .= ", " . $details["country"];
        }
        $clientloc = null;
        $serverloc = null;
        if (array_key_exists("loc", $details)) {
            $clientloc = $details["loc"];
        }
        if (isset($_GET["distance"])) {
            if ($clientloc) {
                $locfile = "getIP_serverLocation.php";
                if (file_exists($locfile)) {
                    require($locfile);
                    // phpcs:ignore moodle.NamingConventions.ValidVariableName -- Read the existing LibreSpeed cache format.
                    $serverloc = $serverLoc ?? null;
                } else {
                    $json = file_get_contents("https://ipinfo.io/json" . get_ipinfo_token_string());
                    $details = json_decode($json, true);
                    if (array_key_exists("loc", $details)) {
                        $serverloc = $details["loc"];
                    }
                    if ($serverloc) {
                        $lf = fopen($locfile, "w");
                        fwrite($lf, chr(60) . "?php\n");
                        fwrite($lf, '$serverLoc="' . addslashes($serverloc) . '";');
                        fwrite($lf, "\n");
                        fwrite($lf, "?" . chr(62));
                        fclose($lf);
                    }
                }
                if ($serverloc) {
                    try {
                        $clientloc = explode(",", $clientloc);
                        $serverloc = explode(",", $serverloc);
                        $dist = distance($clientloc[0], $clientloc[1], $serverloc[0], $serverloc[1]);
                        if ($_GET["distance"] == "mi") {
                            $dist /= 1.609344;
                            $dist = round($dist, -1);
                            if ($dist < 15) {
                                $dist = "<15";
                            }
                            $isp .= " (" . $dist . " mi)";
                        } else if ($_GET["distance"] == "km") {
                            $dist = round($dist, -1);
                            if ($dist < 20) {
                                $dist = "<20";
                            }
                            $isp .= " (" . $dist . " km)";
                        }
                        // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
                    } catch (Exception $e) {
                        // Keep the ISP description without the optional distance.
                    }
                }
            }
        }
    } catch (Exception $ex) {
        $isp = "Unknown ISP";
    }
    echo json_encode(['processedString' => $ip . " - " . $isp, 'rawIspInfo' => $rawispinfo]);
} else {
    echo json_encode(['processedString' => $ip, 'rawIspInfo' => ""]);
}
