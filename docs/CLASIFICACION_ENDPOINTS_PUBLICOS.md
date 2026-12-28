# Clasificación de endpoints públicos

## `api/guildmark.php`

Este endpoint es público y legítimo: genera un GIF a partir de la marca de 8×8
colores usada por las insignias de gremio. No autentica usuarios, no modifica
datos, no accede a credenciales y no concede privilegios. El parámetro `data`
es contenido visual público de la insignia, no una credencial.

La respuesta admite tamaños enteros de 8 a 512 píxeles y usa 40 como valor
predeterminado para entradas inválidas. El mapa se dibuja en una imagen 8×8 y se
escala con la misma paleta GIF. El caller codifica los parámetros para la URL.

La revisión estática redujo la creación repetida de imágenes temporales por
píxel. No se ejecutó el endpoint ni se verificó la salida gráfica en navegador;
eso queda pendiente de la validación aislada de infraestructura/QA.

## `api/mercadopago/mercadopago.php`

Esta ruta también es pública y legítima. Es un redirect de compatibilidad hacia
`/donation/mercadopago/` y no recibe ni transmite credenciales, no llama a la API
del proveedor y no modifica datos. El flujo de pago y sus credenciales se
gestionan en las rutas y configuración privada del módulo de donaciones.
