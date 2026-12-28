<?php

header('Content-Type: application/json');

try {

    $cacheFile = __DIR__ . "/../includes/cache/server_info.cache";

    if (!file_exists($cacheFile)) {
        throw new Exception("cache not found");
    }

    $data = file($cacheFile);

    if (!isset($data[1])) {
        throw new Exception("invalid cache");
    }

    $srvInfo = explode("|", trim($data[1]));

    echo json_encode([
        "status" => "online",
        "online" => (int)$srvInfo[3]
    ]);

} catch (Exception $e) {

    echo json_encode([
        "status" => "offline",
        "online" => 0
    ]);
}