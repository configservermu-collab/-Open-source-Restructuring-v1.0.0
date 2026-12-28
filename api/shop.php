<?php
header('Content-Type: application/json');

$shop = [
    [
        "Name" => "Sword of Power",
        "Price" => 100,
        "Description" => "Espada poderosa para PvP",
        "Icon" => "https://mitologiamu.site/SilentDevUpdate/News/Shop/sword.png",
        "IsNew" => false
    ],
    [
        "Name" => "Dragon Armor set",
        "Price" => 250,
        "Description" => "Set completo defensa alta",
        "Icon" => "https://mitologiamu.site/SilentDevUpdate/News/Shop/dragonset.png",
        "IsNew" => true
    ],
    [
        "Name" => "Wings Storm Level 3",
        "Price" => 500,
        "Description" => "Alas evolutivas",
        "Icon" => "https://mitologiamu.site/SilentDevUpdate/News/Shop/wingsStorm.png",
        "IsNew" => true
    ]
];

echo json_encode($shop, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>