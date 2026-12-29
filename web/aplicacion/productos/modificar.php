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

// Controlador
$barraUbi =
    [
        [
            "nombre" => "Inicio",
            "enlace" => "/index.php"
        ],
        [
            "nombre" => "Productos",
            "enlace" => "/aplicacion/productos/index.php"
        ],
        [
            "nombre" => "Modificar producto"
        ]
    ];

$bd = conectarBD();
$categorias = obtenerCategorias($bd);
$id = intval($_GET["id"] ?? 0);

// Cargo el producto
$stmt = mysqli_prepare($bd, "select * from productos where cod_producto = ? and borrado = 0");
if (!$stmt) {
    paginaError("Error al buscar el producto", []);
    exit;
}
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$producto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$producto) {
    paginaError("El producto indicado no existe", []);
    exit;
}

$fotoActual = $producto["foto"];

$valores = [
    "nombre" => $producto["nombre"],
    "fabricante" => $producto["fabricante"],
    "cod_categoria" => (string)$producto["cod_categoria"],
    "fecha" => date("d/m/Y", strtotime($producto["fecha_alta"])),
    "unidades" => (string)$producto["unidades"],
    "precio_base" => (string)$producto["precio_base"],
    "iva" => (string)$producto["iva"]
];
$errores = [];

if (isset($_POST["guardar"])) {
    $validacion = validarProducto($bd, $_POST, $categorias, $id);
    $errores = $validacion["errores"];
    $valores = $validacion["valores"];

    if (empty($errores)) {
        $errorFoto = "";
        $fotoNueva = subirFoto($_FILES["foto"] ?? [], $errorFoto);

        if ($errorFoto !== "") {
            $errores["foto"] = $errorFoto;
        } else {
            $foto = $fotoNueva !== "" ? $fotoNueva : $fotoActual;
            $datos = $validacion["datos"];

            $stmt = mysqli_prepare(
                $bd,
                "update productos set cod_categoria = ?, nombre = ?, fabricante = ?, fecha_alta = ?, unidades = ?,
                 precio_base = ?, iva = ?, precio_iva = ?, precio_venta = ?, foto = ? where cod_producto = ?"
            );
            if (!$stmt) {
                paginaError("Error al modificar el producto", []);
                exit;
            }
            mysqli_stmt_bind_param(
                $stmt,
                "isssiddddsi",
                $datos["cod_categoria"],
                $datos["nombre"],
                $datos["fabricante"],
                $datos["fecha_alta"],
                $datos["unidades"],
                $datos["precio_base"],
                $datos["iva"],
                $datos["precio_iva"],
                $datos["precio_venta"],
                $foto,
                $id
            );
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!$ok) {
                paginaError("Error al modificar el producto", []);
                exit;
            }

            // Si se ha cambiado la foto, borro la anterior
            if ($fotoNueva !== "" && $fotoActual !== "sin_foto.png") {
                @unlink(RUTABASE . "/imagenes/productos/" . basename($fotoActual));
            }

            header("Location: /aplicacion/productos/index.php");
            exit;
        }
    }
}

// Dibuja la plantilla de la vista
inicioCabecera("MODIFICAR PRODUCTO");
cabecera();
finCabecera();
inicioCuerpo("MODIFICAR PRODUCTO", $barraUbi);
cuerpo($valores, $errores, $categorias, $fotoActual);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $valores, array $errores, array $categorias, string $fotoActual)
{
?>
    <br>
    <h3>Modificar producto</h3>
    <?php formularioProducto($valores, $errores, $categorias, "Guardar cambios", $fotoActual); ?>
<?php
}
