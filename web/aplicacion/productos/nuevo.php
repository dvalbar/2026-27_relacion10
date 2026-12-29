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
            "nombre" => "Nuevo producto"
        ]
    ];

$bd = conectarBD();
$categorias = obtenerCategorias($bd);

$valores = valoresProductoPorDefecto();
$errores = [];

if (isset($_POST["guardar"])) {
    $validacion = validarProducto($bd, $_POST, $categorias, 0);
    $errores = $validacion["errores"];
    $valores = $validacion["valores"];

    // Si los datos son correctos, subo la foto (opcional)
    if (empty($errores)) {
        $errorFoto = "";
        $foto = subirFoto($_FILES["foto"] ?? [], $errorFoto);

        if ($errorFoto !== "") {
            $errores["foto"] = $errorFoto;
        } else {
            if ($foto === "") {
                $foto = "sin_foto.png";
            }

            if (!insertarProducto($bd, $validacion["datos"], $foto)) {
                paginaError("Error al guardar el producto", []);
                exit;
            }

            header("Location: /aplicacion/productos/index.php");
            exit;
        }
    }
}

// Dibuja la plantilla de la vista
inicioCabecera("NUEVO PRODUCTO");
cabecera();
finCabecera();
inicioCuerpo("NUEVO PRODUCTO", $barraUbi);
cuerpo($valores, $errores, $categorias);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $valores, array $errores, array $categorias)
{
?>
    <br>
    <h3>Nuevo producto</h3>
    <?php formularioProducto($valores, $errores, $categorias, "Guardar"); ?>
<?php
}
