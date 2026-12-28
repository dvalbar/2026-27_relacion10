<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");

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
            "nombre" => "Categorías",
            "enlace" => "/aplicacion/categorias/index.php"
        ],
        [
            "nombre" => "Ver categoría"
        ]
    ];

$bd = conectarBD();
$id = intval($_GET["id"] ?? 0);

$stmt = mysqli_prepare($bd, "select * from categorias where cod_categoria = ? and borrado = 0");
if (!$stmt) {
    paginaError("Error al buscar la categoría", []);
    exit;
}
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$categoria = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$categoria) {
    paginaError("La categoría indicada no existe", []);
    exit;
}

// Dibuja la plantilla de la vista
inicioCabecera("VER CATEGORÍA");
cabecera();
finCabecera();
inicioCuerpo("VER CATEGORÍA", $barraUbi);
cuerpo($categoria);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $categoria)
{
?>
    <br>
    <h3>Categoría</h3>
    <p>Código: <?php echo intval($categoria["cod_categoria"]); ?></p>
    <p>Descripción: <?php echo htmlspecialchars($categoria["descripcion"]); ?></p>

    <a href="/aplicacion/categorias/modificar.php?id=<?php echo intval($categoria["cod_categoria"]); ?>">Modificar</a>
    <a href="/aplicacion/categorias/index.php">Volver al listado</a>
<?php
}
