<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/comun.php");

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
            "nombre" => "Productos"
        ]
    ];

$bd = conectarBD();
$categorias = obtenerCategorias($bd);

// Borrar filtro: elimino los valores de la sesión
if (isset($_POST["borrar_filtro"])) {
    unset($_SESSION["filtro_productos"]);
    header("Location: /aplicacion/productos/index.php");
    exit;
}

// Aplicar filtro: guardo los valores en la sesión
if (isset($_POST["filtrar"])) {
    $nombre = mb_substr(trim($_POST["nombre"] ?? ""), 0, 60);

    $categoria = trim($_POST["categoria"] ?? "");
    if ($categoria === "" || !validaRango($categoria, $categorias, 2)) {
        $categoria = 0;
    }

    $borrado = trim($_POST["borrado"] ?? "0");
    if (!validaRango($borrado, ["", "0", "1"])) {
        $borrado = "0";
    }

    $_SESSION["filtro_productos"] = [
        "nombre" => $nombre,
        "categoria" => intval($categoria),
        "borrado" => (string)$borrado
    ];
    header("Location: /aplicacion/productos/index.php");
    exit;
}

// Cargar fichero de productos
if (isset($_POST["cargar"])) {
    $resultado = ["insertados" => 0, "rechazados" => [], "error" => ""];

    if (!isset($_FILES["fichero"]) || $_FILES["fichero"]["error"] !== UPLOAD_ERR_OK) {
        $resultado["error"] = "No se ha podido subir el fichero";
    } elseif ($_FILES["fichero"]["size"] > 1024 * 1024) {
        $resultado["error"] = "El fichero no puede superar 1 MB";
    } else {
        $manejador = fopen($_FILES["fichero"]["tmp_name"], "r");
        $numLinea = 0;

        while (($campos = fgetcsv($manejador, 0, ";", '"', "")) !== false) {
            $numLinea++;

            // Línea en blanco
            if ($campos === [null]) {
                continue;
            }

            // Codificación: si no es UTF-8 se supone ISO-8859-1
            foreach ($campos as $i => $campo) {
                $campo = (string)$campo;
                if (!mb_check_encoding($campo, "UTF-8")) {
                    $campo = mb_convert_encoding($campo, "UTF-8", "ISO-8859-1");
                }
                $campos[$i] = $campo;
            }
            $campos[0] = preg_replace('/^\xEF\xBB\xBF/', '', $campos[0]);

            // Fila de cabecera
            if ($numLinea === 1 && mb_strtolower(trim($campos[0])) === "nombre") {
                continue;
            }

            if (count($campos) !== 7) {
                $resultado["rechazados"][] = "Línea $numLinea: debe tener 7 campos separados por ;";
                continue;
            }

            $valores = [
                "nombre" => $campos[0],
                "fabricante" => $campos[1],
                "cod_categoria" => $campos[2],
                "fecha" => $campos[3],
                "unidades" => $campos[4],
                "precio_base" => $campos[5],
                "iva" => $campos[6]
            ];

            $validacion = validarProducto($bd, $valores, $categorias, 0);
            if (!empty($validacion["errores"])) {
                $resultado["rechazados"][] = "Línea $numLinea: " . implode(". ", $validacion["errores"]);
                continue;
            }

            if (insertarProducto($bd, $validacion["datos"], "sin_foto.png")) {
                $resultado["insertados"]++;
            } else {
                $resultado["rechazados"][] = "Línea $numLinea: error al guardar en la base de datos";
            }
        }
        fclose($manejador);
    }

    $_SESSION["carga_productos"] = $resultado;
    header("Location: /aplicacion/productos/index.php");
    exit;
}

// Resultado de la última carga (se muestra una sola vez)
$resultadoCarga = $_SESSION["carga_productos"] ?? null;
unset($_SESSION["carga_productos"]);

// Listado con el filtro guardado en la sesión
$filtro = filtroProductos();

$consulta = consultarProductos($bd, $filtro);
if (!$consulta) {
    paginaError("Error al buscar los datos", []);
    exit;
}

$productos = [];

while ($fila = mysqli_fetch_assoc($consulta)) {
    $productos[] = $fila;
}

// Dibuja la plantilla de la vista
inicioCabecera("PRODUCTOS");
cabecera();
finCabecera();
inicioCuerpo("PRODUCTOS", $barraUbi);
cuerpo($productos, $categorias, $filtro, $resultadoCarga);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(array $productos, array $categorias, array $filtro, ?array $resultadoCarga)
{
?>
    <br>
    <h3>Productos</h3>
    <p><a href="/aplicacion/productos/nuevo.php">Nuevo producto</a></p>

    <?php if ($resultadoCarga !== null) { ?>
        <section>
            <h4>Resultado de la carga</h4>
            <?php if ($resultadoCarga["error"] !== "") { ?>
                <p><?php echo htmlspecialchars($resultadoCarga["error"]); ?></p>
            <?php } else { ?>
                <p>Productos insertados: <?php echo intval($resultadoCarga["insertados"]); ?></p>
                <?php if (!empty($resultadoCarga["rechazados"])) { ?>
                    <p>Líneas rechazadas: <?php echo count($resultadoCarga["rechazados"]); ?></p>
                    <ul>
                        <?php foreach ($resultadoCarga["rechazados"] as $motivo) { ?>
                            <li><?php echo htmlspecialchars($motivo); ?></li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            <?php } ?>
        </section>
    <?php } ?>

    <section>
        <h4>Filtro</h4>
        <form action="" method="post">
            <label>Nombre: <input type="text" name="nombre" value="<?php echo htmlspecialchars($filtro["nombre"]); ?>"></label>

            <label>Categoría:
                <select name="categoria">
                    <option value="">Todas</option>
                    <?php foreach ($categorias as $cod => $descripcion) { ?>
                        <option value="<?php echo intval($cod); ?>" <?php echo intval($cod) === $filtro["categoria"] ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($descripcion); ?>
                        </option>
                    <?php } ?>
                </select>
            </label>

            <label>Mostrar:
                <select name="borrado">
                    <option value="0" <?php echo $filtro["borrado"] === "0" ? "selected" : ""; ?>>No borrados</option>
                    <option value="1" <?php echo $filtro["borrado"] === "1" ? "selected" : ""; ?>>Borrados</option>
                    <option value="" <?php echo $filtro["borrado"] === "" ? "selected" : ""; ?>>Todos</option>
                </select>
            </label>

            <button type="submit" name="filtrar">Filtrar</button>
            <button type="submit" name="borrar_filtro">Borrar filtro</button>
        </form>
    </section>

    <section>
        <h4>Descargar y cargar</h4>
        <p><a href="/aplicacion/productos/descargar.php">Descargar los productos filtrados</a></p>

        <form action="" method="post" enctype="multipart/form-data">
            <label>Cargar productos desde fichero (CSV separado por ;):
                <input type="file" name="fichero">
            </label>
            <button type="submit" name="cargar">Cargar</button>
        </form>
        <p>Columnas: nombre; fabricante; cod_categoria; fecha (dd/mm/aaaa); unidades; precio_base; iva</p>
    </section>

    <?php if (empty($productos)) { ?>
        <p>No hay productos con ese filtro.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Nombre</th>
                <th>Fabricante</th>
                <th>Categoría</th>
                <th>Unidades</th>
                <th>Precio venta</th>
                <th>Borrado</th>
                <th>Acciones</th>
            </tr>
            <?php foreach ($productos as $p) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($p["nombre"]); ?></td>
                    <td><?php echo htmlspecialchars($p["fabricante"]); ?></td>
                    <td><?php echo htmlspecialchars($p["nombre_categoria"]); ?></td>
                    <td><?php echo intval($p["unidades"]); ?></td>
                    <td><?php echo number_format((float)$p["precio_venta"], 2, ",", "."); ?> €</td>
                    <td><?php echo $p["borrado"] ? "Sí" : "No"; ?></td>
                    <td>
                        <a href="/aplicacion/productos/ver.php?id=<?php echo intval($p["cod_producto"]); ?>">Ver</a>
                        <?php if (!$p["borrado"]) { ?>
                            <a href="/aplicacion/productos/modificar.php?id=<?php echo intval($p["cod_producto"]); ?>">Modificar</a>
                            <a href="/aplicacion/productos/borrar.php?id=<?php echo intval($p["cod_producto"]); ?>">Borrar</a>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
<?php
}
