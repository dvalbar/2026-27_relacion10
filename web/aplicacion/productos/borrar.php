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
            "nombre" => "Productos",
            "enlace" => "/aplicacion/productos/index.php"
        ],
        [
            "nombre" => "Borrar producto"
        ]
    ];

$bd = conectarBD();
$id = intval($_GET["id"] ?? 0);

$stmt = mysqli_prepare($bd, "select * from cons_productos where cod_producto = ? and borrado = 0");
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

// Borrado lógico, solo tras confirmar
if (isset($_POST["confirmar"])) {
    $stmt = mysqli_prepare($bd, "update productos set borrado = 1 where cod_producto = ?");
    if (!$stmt) {
        paginaError("Error al borrar el producto", []);
        exit;
    }
    mysqli_stmt_bind_param($stmt, "i", $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$ok) {
        paginaError("Error al borrar el producto", []);
        exit;
    }

    header("Location: /aplicacion/productos/index.php");
    exit;
}

// Dibuja la plantilla de la vista
inicioCabecera("BORRAR PRODUCTO");
cabecera();
finCabecera();
inicioCuerpo("BORRAR PRODUCTO", $barraUbi);
cuerpo($producto);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $producto)
{
?>
    <br>
    <h3>Borrar producto</h3>
    <p>Nombre: <?php echo htmlspecialchars($producto["nombre"]); ?></p>
    <p>Fabricante: <?php echo htmlspecialchars($producto["fabricante"]); ?></p>
    <p>Categoría: <?php echo htmlspecialchars($producto["nombre_categoria"]); ?></p>

    <p>¿Seguro que quieres borrar este producto?</p>
    <form action="" method="post">
        <button type="submit" name="confirmar">Sí, borrar</button>
        <a href="/aplicacion/productos/index.php">Cancelar</a>
    </form>
<?php
}
