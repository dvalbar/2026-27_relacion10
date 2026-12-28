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
            "nombre" => "Modificar categoría"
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

$descripcion = $categoria["descripcion"];
$errores = [];

if (isset($_POST["guardar"])) {
    $descripcion = trim($_POST["descripcion"] ?? "");

    // Validaciones
    $copia = $descripcion; // Valido sobre una copia para no perder lo escrito
    if ($descripcion === "") {
        $errores["descripcion"] = "La descripción es obligatoria";
    } elseif (!validaCadena($copia, 40, "")) {
        $errores["descripcion"] = "La descripción no puede superar los 40 caracteres";
    } else {
        // No puede coincidir con otra categoría (distinta de esta)
        $stmt = mysqli_prepare($bd, "select count(*) from categorias where descripcion = ? and borrado = 0 and cod_categoria <> ?");
        if (!$stmt) {
            paginaError("Error al comprobar la categoría", []);
            exit;
        }
        mysqli_stmt_bind_param($stmt, "si", $descripcion, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $repetidas);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if ($repetidas > 0) {
            $errores["descripcion"] = "Ya existe una categoría con esa descripción";
        }
    }

    // Si todo es correcto, actualizo
    if (empty($errores)) {
        $stmt = mysqli_prepare($bd, "update categorias set descripcion = ? where cod_categoria = ?");
        if (!$stmt) {
            paginaError("Error al modificar la categoría", []);
            exit;
        }
        mysqli_stmt_bind_param($stmt, "si", $descripcion, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if (!$ok) {
            paginaError("Error al modificar la categoría", []);
            exit;
        }

        header("Location: /aplicacion/categorias/index.php");
        exit;
    }
}

// Dibuja la plantilla de la vista
inicioCabecera("MODIFICAR CATEGORÍA");
cabecera();
finCabecera();
inicioCuerpo("MODIFICAR CATEGORÍA", $barraUbi);
cuerpo($descripcion, $errores);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(string $descripcion, array $errores)
{
?>
    <br>
    <h3>Modificar categoría</h3>

    <form action="" method="post">
        <label>Descripción: <input type="text" name="descripcion" value="<?php echo htmlspecialchars($descripcion); ?>"></label>
        <?php if (isset($errores["descripcion"])) { ?>
            <span><?php echo htmlspecialchars($errores["descripcion"]); ?></span>
        <?php } ?>
        <br>
        <button type="submit" name="guardar">Guardar cambios</button>
        <a href="/aplicacion/categorias/index.php">Cancelar</a>
    </form>
<?php
}
