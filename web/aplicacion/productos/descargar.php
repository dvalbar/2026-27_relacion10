<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/comun.php");

if (!$acceso->hayUsuario()) {
    $_SESSION["destino"] = $_SERVER["REQUEST_URI"];
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if (!$acceso->puedePermiso(9)) {
    paginaError("No tienes permisos para acceder a esta página", []);
    exit;
}

// Controlador: descarga los productos con el filtro guardado en la sesión
$bd = conectarBD();
$filtro = filtroProductos();

$consulta = consultarProductos($bd, $filtro);
if (!$consulta) {
    paginaError("Error al buscar los datos", []);
    exit;
}

// Mismo formato que se usa para cargar productos desde fichero
header("Content-Type: text/csv; charset=utf-8");
header('Content-Disposition: attachment; filename="productos.csv"');

$salida = fopen("php://output", "w");
fputcsv($salida, ["nombre", "fabricante", "cod_categoria", "fecha_alta", "unidades", "precio_base", "iva"], ";", '"', "");

while ($fila = mysqli_fetch_assoc($consulta)) {
    fputcsv($salida, [
        $fila["nombre"],
        $fila["fabricante"],
        $fila["cod_categoria"],
        date("d/m/Y", strtotime($fila["fecha_alta"])),
        $fila["unidades"],
        $fila["precio_base"],
        $fila["iva"]
    ], ";", '"', "");
}

fclose($salida);
exit;
