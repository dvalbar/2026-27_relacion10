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
$sentFrom = " cons_productos"; // Vista de la BD
$sentWhere = "borrado = 0";
$sentOrder = "";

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
inicioCabecera("LEGO STORE");
cabecera();
finCabecera();
inicioCuerpo("LEGO STORE", $barraUbi);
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
    <h3>Bienvenidos a LEGO STORE</h3>
    <p>Descubre nuestro catálogo de sets para todas las edades</p>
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
