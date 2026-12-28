<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay usuario validado, mando al login
if (!$acceso->hayUsuario()) {
    $_SESSION["destino"] = $_SERVER["REQUEST_URI"];  // Guardo la página que quería ver
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// Con usuario pero sin el permiso 8 redirecciono a la página de error
if (!$acceso->puedePermiso(8)) {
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
            "nombre" => "Cesta de la compra"
        ]
    ];

// Si no existe $_SESSION["cesta"], créala como array vacío. No hace falta session_start(), que
// ya está en cabecera.php.
if (!isset($_SESSION["cesta"])) {
    $_SESSION["cesta"] = [];
}

// Comprueba si ha llegado $_POST["comprar"].
// Si ha llegado, recoge cod_producto y unidades y conviértelos a entero con intval().

if (isset($_POST["comprar"])) {
    $codProducto = intval($_POST["cod_producto"]);
    $unidades = intval($_POST["unidades"]);

    // Conectar a la BD
    $bd = conectarBD();

    // Consultar en cons_productos el producto con ese código y sin borrar
    $sentSelect = "*";
    $sentFrom = " cons_productos";
    $sentWhere = "borrado = 0 and cod_producto = {$codProducto}";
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

    $producto = [];

    // Recoger la fila
    while ($fila = mysqli_fetch_assoc($consulta)) {
        $producto[] = $fila;
    }

    // Valida que las unidades sean mayores que 0 y que el producto exista y no esté borrado
    if ($unidades > 0 && count($producto) > 0) {
        if (isset($_SESSION["cesta"][$codProducto])) {
            $_SESSION["cesta"][$codProducto] += $unidades;
        } else {
            $_SESSION["cesta"][$codProducto] = $unidades;
        }
    }

    // Redirigir y exit
    header("Location: /aplicacion/cesta/index.php");
    exit;
}

// Quitar un producto de la cesta
if (isset($_POST["quitar"])) {
    $codProducto = intval($_POST["cod_producto"]);

    // Quito esa posición de la cesta
    unset($_SESSION["cesta"][$codProducto]);

    header("Location: /aplicacion/cesta/index.php");
    exit;
}

// Cambiar las unidades de un producto
if (isset($_POST["cambiar"])) {
    $codProducto = intval($_POST["cod_producto"]);
    $unidades = intval($_POST["unidades"]);

    // Asigno (no sumo) si las unidades son válidas y el producto está en la cesta
    if ($unidades > 0 && isset($_SESSION["cesta"][$codProducto])) {
        $_SESSION["cesta"][$codProducto] = $unidades;
    }

    header("Location: /aplicacion/cesta/index.php");
    exit;
}

// Valores por defecto del formulario de pago
$errorPago = "";
$modoPago = "tarjeta";
$datosPago = "";

if (isset($_POST["finalizar"])) {
    $modoPago = $_POST["modo_pago"] ?? "";
    $datosPago = trim($_POST["datos_pago"] ?? "");

    if (empty($_SESSION["cesta"])) {
        $errorPago = "La cesta está vacía";
    } elseif (!in_array($modoPago, ["tarjeta", "transferencia"], true)) {
        $errorPago = "Forma de pago no válida";
    } elseif ($datosPago === "") {
        $errorPago = "Indica los datos de pago";
    } else {
        // Comprar
        $bd = conectarBD();
        mysqli_begin_transaction($bd);

        $ok = true;
        $lineasCompra = [];
        $importeBase = 0;
        $importeIva = 0;

        // 1. Compruebo stock y calculo cada línea (bloqueando las filas con for update)
        foreach ($_SESSION["cesta"] as $codProducto => $unidades) {
            $consulta = mysqli_query(
                $bd,
                "select * from productos where cod_producto = " . intval($codProducto) . " and borrado = 0 for update"
            );
            if (!$consulta) {
                $errorPago = "Error al comprobar los productos";
                $ok = false;
                break;
            }

            $p = mysqli_fetch_assoc($consulta);
            if (!$p) {
                $errorPago = "Un producto de la cesta ya no está disponible";
                $ok = false;
                break;
            }
            if (intval($p["unidades"]) < $unidades) {
                $errorPago = "No hay stock suficiente de " . $p["nombre"] . " (quedan " . $p["unidades"] . ")";
                $ok = false;
                break;
            }

            $precioUnidad = floatval($p["precio_base"]);
            $iva = floatval($p["iva"]);
            $base = round($precioUnidad * $unidades, 2);
            $impIva = round($base * $iva / 100, 2);

            $lineasCompra[] = [
                "cod_producto" => intval($codProducto),
                "unidades" => $unidades,
                "precio_unidad" => $precioUnidad,
                "iva" => $iva,
                "importe_base" => $base,
                "importe_iva" => $impIva,
                "importe_total" => round($base + $impIva, 2)
            ];
            $importeBase += $base;
            $importeIva += $impIva;
        }

        // 2. Inserto la compra
        if ($ok) {
            $nick = $acceso->getNick();

            $stmt = mysqli_prepare($bd, "select cod_usuario from usuarios where nick = ?");
            mysqli_stmt_bind_param($stmt, "s", $nick);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $codUsuario);
            if (!mysqli_stmt_fetch($stmt)) {
                $errorPago = "No se ha encontrado tu usuario";
                $ok = false;
            }
            mysqli_stmt_close($stmt);
        }

        if ($ok) {
            $fecha = date("Y-m-d H:i:s");
            $importeBase = round($importeBase, 2);
            $importeIva = round($importeIva, 2);
            $importeTotal = round($importeBase + $importeIva, 2);

            $stmt = mysqli_prepare(
                $bd,
                "insert into compras (cod_usuario, fecha, importe_base, importe_iva, importe_total, modo_pago, datos_pago)
             values (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "isdddss", $codUsuario, $fecha, $importeBase, $importeIva, $importeTotal, $modoPago, $datosPago);
            if (!mysqli_stmt_execute($stmt)) {
                $errorPago = "Error al guardar la compra";
                $ok = false;
            }
            $codCompra = mysqli_insert_id($bd);
            mysqli_stmt_close($stmt);
        }

        // 3. Inserto las líneas y resto el stock
        if ($ok) {
            $orden = 1;
            foreach ($lineasCompra as $l) {
                $stmt = mysqli_prepare(
                    $bd,
                    "insert into compra_lineas (cod_compra, cod_producto, orden, unidades, precio_unidad, iva, importe_base, importe_iva, importe_total)
                 values (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    "iiiiddddd",
                    $codCompra,
                    $l["cod_producto"],
                    $orden,
                    $l["unidades"],
                    $l["precio_unidad"],
                    $l["iva"],
                    $l["importe_base"],
                    $l["importe_iva"],
                    $l["importe_total"]
                );
                $okLinea = mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $okStock = $okLinea && mysqli_query(
                    $bd,
                    "update productos set unidades = unidades - " . intval($l["unidades"]) .
                        " where cod_producto = " . intval($l["cod_producto"])
                );

                if (!$okLinea || !$okStock) {
                    $errorPago = "Error al guardar las líneas de la compra";
                    $ok = false;
                    break;
                }
                $orden++;
            }
        }

        // 4. Confirmo o deshago todo
        if ($ok) {
            mysqli_commit($bd);
            $_SESSION["cesta"] = [];
            header("Location: /aplicacion/compras/index.php?cod=" . $codCompra);
            exit;
        } else {
            mysqli_rollback($bd);
        }
    }
}

$lineas = [];
$total = 0;

// Conectar a la BD
$bd = conectarBD();

foreach ($_SESSION["cesta"] as $codProducto => $unidades) {
    // Consultar en cons_productos el producto con ese código y sin borrar
    $sentSelect = "*";
    $sentFrom = " cons_productos";
    $sentWhere = "borrado = 0 and cod_producto = {$codProducto}";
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

    // Recoger la fila
    $fila = mysqli_fetch_assoc($consulta);

    if ($fila) {
        $fila["cantidad"] = $unidades;
        $fila["importe"] = floatval($fila["precio_venta"]) * $fila["cantidad"];
        $total += floatval($fila["precio_venta"]) * $fila["cantidad"];
        $lineas[] = $fila;
    }
}

// Dibuja la plantilla de la vista
inicioCabecera("CESTA");
cabecera();
finCabecera();
inicioCuerpo("CESTA", $barraUbi);
cuerpo($lineas, $total, $errorPago, $modoPago, $datosPago);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $lineas, float $total, string $errorPago, string $modoPago, string $datosPago)
{
?>
    <br>
    <h3>Cesta de la compra.</h3>

    <?php

    // Si no hay nada en el carrito
    if (empty($lineas)) {
        echo "<p>La cesta está vacía</p>" . PHP_EOL;
        echo "<a href='/index.php'>Ver productos</a>" . PHP_EOL;
    } else { // Si hay productos en el carrito
        echo "<div>";
        foreach ($lineas as $linea) {
            echo "<article>";
            echo '<img src="/imagenes/productos/' . htmlspecialchars($linea["foto"]) . '" alt="' . htmlspecialchars($linea["nombre"]) . '">';
            echo "<p>" . htmlspecialchars($linea["nombre"]) . "</p>";
            echo "<p>Precio de venta: " . htmlspecialchars(number_format((float)$linea["precio_venta"], 2, ",", ".")) . " €</p>";

            echo "<p>Importe: " . htmlspecialchars(number_format($linea["importe"], 2, ",", ".")) . " €</p>";

    ?>
            <form action="" method="post">
                <input type="hidden" name="cod_producto" value="<?php echo htmlspecialchars($linea["cod_producto"]); ?>">
                <label>Unidades: <input type="text" name="unidades" value="<?php echo htmlspecialchars($linea["cantidad"]); ?>"></label>
                <button type="submit" name="cambiar">Cambiar</button>
                <button type="submit" name="quitar">Quitar</button>
            </form>
        <?php

            echo "</article>";
            echo "<br>";
        }
        echo "<p>Total: " . number_format($total, 2, ",", ".") . " €</p>";
        ?>
        <?php if ($errorPago !== "") { ?>
            <p><?php echo htmlspecialchars($errorPago); ?></p>
        <?php } ?>
        <form action="" method="post">
            <!-- Forma de pago -->
            <label><input type="radio" name="modo_pago" value="tarjeta" <?php echo $modoPago === "tarjeta" ? "checked" : ""; ?>> Tarjeta</label>
            <label><input type="radio" name="modo_pago" value="transferencia" <?php echo $modoPago === "transferencia" ? "checked" : ""; ?>> Transferencia</label>

            <!-- Datos de la tarjeta o cuenta -->
            <label>Datos de pago: <input type="text" name="datos_pago" value="<?php echo htmlspecialchars($datosPago); ?>"></label>

            <!-- Botón finalizar -->
            <button type="submit" name="finalizar">Finalizar compra</button>
        </form>
<?php

        echo "</div>";
    }
}
