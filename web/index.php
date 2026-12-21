<?php

include_once(dirname(__FILE__) . "/cabecera.php");

// Controlador
$barraUbi =
    [
        [
            "nombre" => "Inicio",
        ]
    ];

// Abrir conexión a la BD
$bd = conectarBD();

// Generar la consulta para la tabla
$sentSelect = "*";
$sentFrom = " cons_productos";
$sentWhere = "borrado = 0";
$sentOrder = "nombre";

// Construir sentencia SQL
$sentencia = "SELECT $sentSelect " .
    " from $sentFrom ";

// WHERE
if ($sentWhere) {
    $sentencia .= " where $sentWhere ";
}

// ORDER BY
if ($sentOrder) {
    $sentencia .= " order by $sentOrder ";
}

$consulta = mysqli_query($bd, $sentencia); // mysqli_query es para ejecutar las consultas

// Si la consulta falla -> Error
if (!$consulta) {
    paginaError("Error al buscar los datos", []);
    exit;
}

$productos = [];

// Recoger consulta como array asociativo
while ($fila = mysqli_fetch_assoc($consulta)) {
    $productos[] = $fila; // Guardar cada fila de la tabla
}

// Dibuja la plantilla de la vista
inicioCabecera("INICIO");
cabecera();
finCabecera();
inicioCuerpo("INICIO", $barraUbi);
cuerpo($acceso, $productos);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(Acceso $acceso, array $productos)
{
?>
    <br>
    <h3>Bienvenido.</h3>
    <p>Productos de la tienda</p>
    <br>
    <div>
        <?php
        foreach ($productos as $producto) {
        ?>
            <article>
                <img src="/imagenes/productos/<?php echo htmlspecialchars($producto["foto"]); ?>" alt="<?php echo htmlspecialchars($producto["nombre"]); ?>">
                <h4><?php echo htmlspecialchars($producto["nombre"]); ?></h4>
                <p><?php echo htmlspecialchars($producto["fabricante"]); ?></p>
                <p><?php echo htmlspecialchars($producto["nombre_categoria"]); ?></p>
                <p><?php echo htmlspecialchars(number_format((float)$producto["precio_venta"], 2, ",", ".")); ?> €</p>
                <?php if ($acceso->hayUsuario() && $acceso->puedePermiso(8)) { ?>
                    <form action="/aplicacion/cesta/index.php" method="post">
                        <input type="hidden" value="<?php echo htmlspecialchars($producto["cod_producto"]); ?>" name="cod_producto">
                        <label for="">Unidades: </label>
                        <input type="text" value="1" name="unidades">
                        <button type="submit" name="comprar">Comprar</button>
                    </form>
                <?php } ?>
            </article>
            <br><br>
        <?php
        }
        ?>
    </div>
<?php
}
