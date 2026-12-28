<?php
header('Content-Type: application/json; charset=utf-8');
////////////////////////////////////////////////////////////
//--------------Powered by SilentDevs © 2026--------------//
////////////////////////////////////////////////////////////
//--------------CATEGORIAS DE NOTICIAS Y ICONOS-----------//
//"EVENT":  "🔥"
//"UPDATE": "⚙️"
//"PVP":    "⚔️"
//"INFO":   "ℹ️"
//-------------------------------------------------------//

$inicio = [

    // ---------------- SERVER STATUS ----------------
    [
        "Title" => "Servidor Activo",
        "Description" => "mitologiamu\n EXP 50x\n Drop 30%\n Max IP: 3\n Gameplay Clasico y competitivo\n VIP Bronce\n VIP Plata\n VIP Oro",
        "Date" => date("Y-m-d"),
        "Category" => "INFO",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/mitologiamu-logo.png",
        "Url" => "#"
    ],

    // ---------------- EVENTOS ACTIVOS ----------------
    [
        "Title" => "Blood Castle",
        "Description" => "Horario: 18:00 - 19:00",
        "Date" => date("Y-m-d"),
        "Category" => "EVENT",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/blood_castle.png",
        "Url" => "#"
    ],
    [
        "Title" => "Chaos Castle",
        "Description" => "Horario: 19:30 - 20:30",
        "Date" => date("Y-m-d"),
        "Category" => "PVP",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/chaos_castle.png",
        "Url" => "#"
    ],
    [
        "Title" => "Devil Square",
        "Description" => "Horario: 20:45 - 21:45",
        "Date" => date("Y-m-d"),
        "Category" => "UPDATE",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/devil_square.png",
        "Url" => "#"
    ],
    [
        "Title" => "Golden Invasion",
        "Description" => "Horario: 22:00 - 22:30",
        "Date" => date("Y-m-d"),
        "Category" => "EVENT",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/golden_invasion.png",
        "Url" => "#"
    ],
    [
        "Title" => "Skeleton King",
        "Description" => "Horario: 22:45 - 23:45",
        "Date" => date("Y-m-d"),
        "Category" => "EVENT",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/skeleton_king.png",
        "Url" => "#"
    ],
    [
        "Title" => "Kundun",
        "Description" => "Horario: 23:50 - 00:50",
        "Date" => date("Y-m-d"),
        "Category" => "EVENT",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/kundun.png",
        "Url" => "#"
    ],
    [
        "Title" => "Castle Siege",
        "Description" => "Horario: 18:00 - 20:00",
        "Date" => date("Y-m-d"),
        "Category" => "EVENT",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/castle_siege.png",
        "Url" => "#"
    ],
    [
        "Title" => "Red Dragon",
        "Description" => "Horario: 21:00 - 22:00",
        "Date" => date("Y-m-d"),
        "Category" => "EVENT",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/red_dragon.png",
        "Url" => "#"
    ],

    // ---------------- EXTRA INFO ----------------
    [
        "Title" => "EXTRA INFO",
        "Description" => "Borra Stats : NO\n Máximo Stats : 65.000\n Máximo Master Level : 400\n Monster por Spots: 8-10 (No Dobles)\n Bonus Party Experiencia : 5 Personajes\n Panel de Banco de Jewels Automático\n WCoin por Resets, Eventos, Invasiones, Misiones\n Cliente 100% Optimizado para Jugar en PC Bajos Recursos",
        "Date" => date("Y-m-d"),
        "Category" => "INFO",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/Inicio/event.png",
        "Url" => "#"
    ]

];

function utf8ize($mixed) {
    if (is_array($mixed)) {
        foreach ($mixed as $key => $value) {
            $mixed[$key] = utf8ize($value);
        }
        return $mixed;
    }
    if (is_string($mixed)) {
        // eliminar BOM si existe
        $mixed = preg_replace('/^\x{FEFF}/u', '', $mixed);

        // detectar encoding
        $enc = mb_detect_encoding($mixed, ['UTF-8', 'ISO-8859-1', 'Windows-1252', 'ISO-8859-15'], true);
        if ($enc === false) {
            // intento por defecto
            $enc = 'Windows-1252';
        }

        if (strtoupper($enc) !== 'UTF-8') {
            $mixed = mb_convert_encoding($mixed, 'UTF-8', $enc);
        }

        return $mixed;
    }
    return $mixed;
}

// Convertir todo a UTF-8 antes de json_encode
$inicio = utf8ize($inicio);

echo json_encode($inicio, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);