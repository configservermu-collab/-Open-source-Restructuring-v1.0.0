<?php
////////////////////////////////////////////////////////////
//--------------Powered by SilentDevs © 2026--------------//
////////////////////////////////////////////////////////////
//--------------CATEGORIAS DE NOTICIAS Y ICONOS-----------//
//"EVENT":  "🔥"
//"UPDATE": "⚙️"
//"PVP":    "⚔️"
//"INFO":   "ℹ️"
//-------------------------------------------------------//
header('Content-Type: application/json; charset=utf-8');

$news = [

//    [
//        "Title" => "🔥 Evento de Fin de Semana",
//        "Description" => "Drop x2 activo durante todo el fin de semana.",
//        "Date" => "2026-10-29",
//        "Category" => "EVENT",
//        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/images/event1.jpg",
//        "Url" => "https://mitologiamu.site/"
//    ],


    [
        "Title" => "Parche Launcher AutoUpdate Actualizado",
        "Description" => "Descarga el parche del launcher haciendo clic aqui 👈  para poder visualizar las nuevas funciones (extraer el updateLauncher.rar dentro de la carpeta del cliente).",
        "Date" => "2026-10-29",
        "Category" => "UPDATE",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/images/update.jpg",
        "Url" => "https://mitologiamu.site/"
    ],

    [
        "Title" => "⚙️ Nuevo Update",
        "Description" => "Mejoras de estabilidad y optimización del cliente.",
        "Date" => "2026-10-29",
        "Category" => "UPDATE",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/images/update.jpg",
        "Url" => "https://mitologiamu.site/"
    ],

    [
        "Title" => "⚔ Castle Siege",
        "Description" => "El Castle Siege iniciará este viernes.",
        "Date" => "2026-10-29",
        "Category" => "PVP",
        "Image" => "https://mitologiamu.site/SilentDevUpdate/News/images/castle.jpg",
        "Url" => "https://mitologiamu.site/"
    ]

];

echo json_encode($news, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);