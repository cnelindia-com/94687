<?php
// DELETE THIS FILE FROM SERVER IMMEDIATELY AFTER USE

echo "OPcache not enabled.<br>";

echo "<br><strong>PHP Extensions:</strong><br>";
echo "class_exists(Imagick): " . (class_exists('Imagick') ? 'YES' : 'NO') . "<br>";
echo "extension_loaded(imagick): " . (extension_loaded('imagick') ? 'YES' : 'NO') . "<br>";
echo "GD available: " . (extension_loaded('gd') ? 'YES' : 'NO') . "<br>";

echo "<br><strong>System commands:</strong><br>";
$execDisabled = in_array('exec', array_map('trim', explode(',', ini_get('disable_functions'))));
$execAvailable = function_exists('exec') && !$execDisabled;
$shellExecDisabled = in_array('shell_exec', array_map('trim', explode(',', ini_get('disable_functions'))));
$shellExecAvailable = function_exists('shell_exec') && !$shellExecDisabled;
echo "exec() available: " . ($execAvailable ? 'YES' : 'NO') . "<br>";
echo "shell_exec() available: " . ($shellExecAvailable ? 'YES' : 'NO') . "<br>";

if ($shellExecAvailable) {
    $convert = trim((string) shell_exec('which convert 2>/dev/null'));
    echo "ImageMagick convert binary: " . ($convert ?: 'NOT FOUND') . "<br>";
    $magick = trim((string) shell_exec('which magick 2>/dev/null'));
    echo "magick binary: " . ($magick ?: 'NOT FOUND') . "<br>";
    $ffmpeg = trim((string) shell_exec('which ffmpeg 2>/dev/null'));
    echo "ffmpeg: " . ($ffmpeg ?: 'NOT FOUND') . "<br>";
}

echo "<br><strong>PHP version:</strong> " . PHP_VERSION . "<br>";
echo "<br><strong>Write temp dir:</strong> " . sys_get_temp_dir() . " — writable: " . (is_writable(sys_get_temp_dir()) ? 'YES' : 'NO') . "<br>";
