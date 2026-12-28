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
            "nombre" => "Borrar categoría"
        ]
    ];

$bd = conectarBD();
$id = intval($_GET["id"] ?? 0);

// Cargo la categoría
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

// No se puede borrar si tiene productos
$stmt = mysqli_prepare($bd, "select count(*) from productos where cod_categoria = ? and borrado = 0");
if (!$stmt) {
    paginaError("Error al comprobar los productos", []);
    exit;
}
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $numProductos);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

$error = "";
if ($numProductos > 0) {
    $error = "No se puede borrar: hay " . $numProductos . " producto(s) en esta categoría";
}

// Borrado lógico, solo tras confirmar
if (isset($_POST["confirmar"]) && $error === "") {
    $stmt = mysqli_prepare($bd, "update categorias set borrado = 1 where cod_categoria = ?");
    if (!$stmt) {
        paginaError("Error al borrar la categoría", []);
        exit;
    }
    mysqli_stmt_bind_param($stmt, "i", $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$ok) {
        paginaError("Error al borrar la categoría", []);
        exit;
    }

    header("Location: /aplicacion/categorias/index.php");
    exit;
}

// Dibuja la plantilla de la vista
inicioCabecera("BORRAR CATEGORÍA");
cabecera();
finCabecera();
inicioCuerpo("BORRAR CATEGORÍA", $barraUbi);
cuerpo($categoria, $error);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $categoria, string $error)
{
?>
    <br>
    <h3>Borrar categoría</h3>
    <p>Descripción: <?php echo htmlspecialchars($categoria["descripcion"]); ?></p>

    <?php if ($error !== "") { ?>
        <p><?php echo htmlspecialchars($error); ?></p>
        <a href="/aplicacion/categorias/index.php">Volver al listado</a>
    <?php } else { ?>
        <p>¿Seguro que quieres borrar esta categoría?</p>
        <form action="" method="post">
            <button type="submit" name="confirmar">Sí, borrar</button>
            <a href="/aplicacion/categorias/index.php">Cancelar</a>
        </form>
    <?php } ?>
<?php
}
