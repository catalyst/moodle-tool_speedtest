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
 * Serves random data for the LibreSpeed download test.
 *
 * @package    tool_speedtest
 * @copyright  Federico Dossena (LibreSpeed)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Disable compression.
// phpcs:ignore moodle.Files.MoodleInternal.MoodleInternalGlobalState -- Do not bootstrap Moodle for timing requests.
@ini_set('zlib.output_compression', 'Off');
@ini_set('output_buffering', 'Off');
@ini_set('output_handler', '');
// Response headers.
header('HTTP/1.1 200 OK');
if (isset($_GET["cors"])) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST');
}
// Download follows...
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename=random.dat');
header('Content-Transfer-Encoding: binary');
// Prevent caching.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, s-maxage=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
// Generate data.
$data = openssl_random_pseudo_bytes(1048576);
// Deliver chunks of 1048576 bytes.
$chunks = isset($_GET['ckSize']) ? intval($_GET['ckSize']) : 4;
if (empty($chunks)) {
    $chunks = 4;
}
if ($chunks > 1024) {
    $chunks = 1024;
}
for ($i = 0; $i < $chunks; $i++) {
    echo $data;
    flush();
}
