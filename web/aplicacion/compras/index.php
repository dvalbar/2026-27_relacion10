<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay usuario validado, mando al login
if (!$acceso->hayUsuario()) {
    $_SESSION["destino"] = $_SERVER["REQUEST_URI"];  // Guardo la página que quería ver
    header("Location: /aplicacion/acceso/login.php");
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
            "nombre" => "Mis compras"
        ]
    ];

$bd = conectarBD();
$nick = $acceso->getNick(); // El nick sale siempre de la sesión, nunca de la URL

// Compra seleccionada (0 si no hay ninguna)
$codCompra = intval($_GET["cod"] ?? 0);

// Lista de compras del usuario validado
$compras = [];
$stmt = mysqli_prepare($bd, "select * from cons_compras where nick = ? order by fecha desc");
if (!$stmt) {
    paginaError("Error al buscar las compras", []);
    exit;
}
mysqli_stmt_bind_param($stmt, "s", $nick);
if (!mysqli_stmt_execute($stmt)) {
    paginaError("Error al buscar las compras", []);
    exit;
}
$resultado = mysqli_stmt_get_result($stmt);
while ($fila = mysqli_fetch_assoc($resultado)) {
    $compras[] = $fila;
}
mysqli_stmt_close($stmt);

// Compra seleccionada: solo se acepta si está entre las del usuario
$compra = null;
$lineas = [];

if ($codCompra > 0) {
    foreach ($compras as $c) {
        if (intval($c["cod_compra"]) === $codCompra) {
            $compra = $c;
        }
    }

    if ($compra !== null) {
        $consulta = mysqli_query(
            $bd,
            "select * from cons_compra_lineas where cod_compra = {$codCompra} order by orden"
        );
        if (!$consulta) {
            paginaError("Error al buscar las líneas de la compra", []);
            exit;
        }
        while ($fila = mysqli_fetch_assoc($consulta)) {
            $lineas[] = $fila;
        }
    }
}

// Dibuja la plantilla de la vista
inicioCabecera("MIS COMPRAS");
cabecera();
finCabecera();
inicioCuerpo("MIS COMPRAS", $barraUbi);
cuerpo($compras, $compra, $lineas, $codCompra);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $compras, ?array $compra, array $lineas, int $codCompra)
{
?>
    <br>
    <h3>Mis compras</h3>

    <?php if (empty($compras)) { ?>
        <p>Todavía no has realizado ninguna compra.</p>
        <a href="/index.php">Ver productos</a>
    <?php } else { ?>

        <section>
            <h4>Listado</h4>
            <table>
                <tr>
                    <th>Fecha</th>
                    <th>Forma de pago</th>
                    <th>Total</th>
                    <th>Detalle</th>
                </tr>
                <?php foreach ($compras as $c) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($c["fecha"]))); ?></td>
                        <td><?php echo htmlspecialchars($c["modo_pago"]); ?></td>
                        <td><?php echo number_format((float)$c["importe_total"], 2, ",", "."); ?> €</td>
                        <td><a href="/aplicacion/compras/index.php?cod=<?php echo intval($c["cod_compra"]); ?>">Ver</a></td>
                    </tr>
                <?php } ?>
            </table>
        </section>

        <section>
            <h4>Detalle de la compra</h4>
            <?php if ($compra === null) { ?>
                <p>
                    <?php echo $codCompra > 0 ? "La compra indicada no existe." : "Selecciona una compra del listado."; ?>
                </p>
            <?php } else { ?>
                <p>Fecha: <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($compra["fecha"]))); ?></p>
                <p>Forma de pago: <?php echo htmlspecialchars($compra["modo_pago"]); ?></p>
                <p>Datos de pago: <?php echo htmlspecialchars($compra["datos_pago"]); ?></p>
                <p>Base imponible: <?php echo number_format((float)$compra["importe_base"], 2, ",", "."); ?> €</p>
                <p>IVA: <?php echo number_format((float)$compra["importe_iva"], 2, ",", "."); ?> €</p>
                <p>Total: <?php echo number_format((float)$compra["importe_total"], 2, ",", "."); ?> €</p>

                <table>
                    <tr>
                        <th>Producto</th>
                        <th>Unidades</th>
                        <th>Precio unidad</th>
                        <th>IVA</th>
                        <th>Importe</th>
                    </tr>
                    <?php foreach ($lineas as $l) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($l["nombre_producto"]); ?></td>
                            <td><?php echo intval($l["unidades"]); ?></td>
                            <td><?php echo number_format((float)$l["precio_unidad"], 2, ",", "."); ?> €</td>
                            <td><?php echo number_format((float)$l["iva"], 0, ",", "."); ?> %</td>
                            <td><?php echo number_format((float)$l["importe_total"], 2, ",", "."); ?> €</td>
                        </tr>
                    <?php } ?>
                </table>
            <?php } ?>
        </section>

    <?php } ?>
<?php
}
