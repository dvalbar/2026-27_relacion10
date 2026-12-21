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
cuerpo($lineas, $total);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $lineas, float $total)
{
?>
    <br>
    <h3>Cesta de la compra.</h3>

    <?php

    if (empty($lineas)) {
        echo "<p>La cesta está vacía</p>" . PHP_EOL;
        echo "<a href='/index.php'>Ver productos</a>" . PHP_EOL;
    } else {
        echo "<div>";
        foreach ($lineas as $linea) {
            echo "<article>";
            echo '<img src="/imagenes/productos/' . htmlspecialchars($linea["foto"]) . '" alt="' . htmlspecialchars($linea["nombre"]) . '">';
            echo "<p>" . htmlspecialchars($linea["nombre"]) . "</p>";
            echo "<p>Precio de venta: " . htmlspecialchars(number_format((float)$linea["precio_venta"], 2, ",", ".")) . " €</p>";
            echo "<p>" . htmlspecialchars($linea["cantidad"]) . " unidades</p>";
            echo "<p>Importe: " . htmlspecialchars(number_format($linea["importe"], 2, ",", ".")) . " €</p>";

    ?>
            <form action="" method="post">
                <!-- Oculto cod_producto -->
                <input type="hidden" value="">
                <!-- Texto unidades, con la cantidad actual -->
                <p> <?php echo htmlspecialchars($linea["cantidad"]) ?> </p>
                <!-- Botón cambiar -->
                <button>Cambiar</button>
                <!-- Botón quitar -->
                <button>Quitar</button>
            </form>
<?php

            echo "</article>";
            echo "<br>";
        }
        echo "<p>Total: " . number_format($total, 2, ",", ".") . " €</p>";
        echo "</div>";
    }
}
