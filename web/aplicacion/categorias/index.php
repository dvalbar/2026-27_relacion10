<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay usuario validado, mando al login
if (!$acceso->hayUsuario()) {
    $_SESSION["destino"] = $_SERVER["REQUEST_URI"];
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// Sin el permiso 9 -> error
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
            "nombre" => "Categorías"
        ]
    ];

$bd = conectarBD();

$sentSelect = "*";
$sentFrom = " categorias";
$sentWhere = "borrado = 0";
$sentOrder = "descripcion";

$sentencia = "SELECT $sentSelect " .
    " from $sentFrom ";

if ($sentWhere) {
    $sentencia .= " where $sentWhere ";
}

if ($sentOrder) {
    $sentencia .= " order by $sentOrder ";
}

$consulta = mysqli_query($bd, $sentencia);

if (!$consulta) {
    paginaError("Error al buscar los datos", []);
    exit;
}

$categorias = [];

while ($fila = mysqli_fetch_assoc($consulta)) {
    $categorias[] = $fila;
}

// Dibuja la plantilla de la vista
inicioCabecera("CATEGORÍAS");
cabecera();
finCabecera();
inicioCuerpo("CATEGORÍAS", $barraUbi);
cuerpo($categorias);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $categorias)
{
?>
    <br>
    <h3>Categorías</h3>
    <p><a href="/aplicacion/categorias/nuevo.php">Nueva categoría</a></p>

    <?php if (empty($categorias)) { ?>
        <p>No hay categorías.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Descripción</th>
                <th>Acciones</th>
            </tr>
            <?php foreach ($categorias as $c) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($c["descripcion"]); ?></td>
                    <td>
                        <a href="/aplicacion/categorias/ver.php?id=<?php echo intval($c["cod_categoria"]); ?>">Ver</a>
                        <a href="/aplicacion/categorias/modificar.php?id=<?php echo intval($c["cod_categoria"]); ?>">Modificar</a>
                        <a href="/aplicacion/categorias/borrar.php?id=<?php echo intval($c["cod_categoria"]); ?>">Borrar</a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
<?php
}
