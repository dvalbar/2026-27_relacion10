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
            "nombre" => "Ver producto"
        ]
    ];

$bd = conectarBD();
$id = intval($_GET["id"] ?? 0);

$stmt = mysqli_prepare($bd, "select * from cons_productos where cod_producto = ?");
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

// Dibuja la plantilla de la vista
inicioCabecera("VER PRODUCTO");
cabecera();
finCabecera();
inicioCuerpo("VER PRODUCTO", $barraUbi);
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
    <h3>Producto</h3>
    <img src="/imagenes/productos/<?php echo htmlspecialchars($producto["foto"]); ?>" alt="<?php echo htmlspecialchars($producto["nombre"]); ?>" width="150">
    <p>Código: <?php echo intval($producto["cod_producto"]); ?></p>
    <p>Nombre: <?php echo htmlspecialchars($producto["nombre"]); ?></p>
    <p>Fabricante: <?php echo htmlspecialchars($producto["fabricante"]); ?></p>
    <p>Categoría: <?php echo htmlspecialchars($producto["nombre_categoria"]); ?></p>
    <p>Fecha de alta: <?php echo htmlspecialchars(date("d/m/Y", strtotime($producto["fecha_alta"]))); ?></p>
    <p>Unidades: <?php echo intval($producto["unidades"]); ?></p>
    <p>Precio base: <?php echo number_format((float)$producto["precio_base"], 2, ",", "."); ?> €</p>
    <p>IVA: <?php echo number_format((float)$producto["iva"], 2, ",", "."); ?> %</p>
    <p>Precio IVA: <?php echo number_format((float)$producto["precio_iva"], 2, ",", "."); ?> €</p>
    <p>Precio de venta: <?php echo number_format((float)$producto["precio_venta"], 2, ",", "."); ?> €</p>
    <p>Borrado: <?php echo $producto["borrado"] ? "Sí" : "No"; ?></p>

    <?php if (!$producto["borrado"]) { ?>
        <a href="/aplicacion/productos/modificar.php?id=<?php echo intval($producto["cod_producto"]); ?>">Modificar</a>
    <?php } ?>
    <a href="/aplicacion/productos/index.php">Volver al listado</a>
<?php
}
