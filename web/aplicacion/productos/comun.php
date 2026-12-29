<?php

// Funciones comunes al CRUD de productos (se incluye después de cabecera.php)

/**
 * Filtro por defecto del listado de productos
 *
 * @return array
 */
function filtroPorDefecto(): array
{
    return ["nombre" => "", "categoria" => 0, "borrado" => "0"];
}

/**
 * Devuelve el filtro guardado en la sesión (o el de por defecto)
 *
 * @return array
 */
function filtroProductos(): array
{
    return $_SESSION["filtro_productos"] ?? filtroPorDefecto();
}

/**
 * Devuelve las categorías no borradas como array [cod_categoria => descripcion]
 *
 * @param mysqli $bd Conexión abierta
 * @return array
 */
function obtenerCategorias(mysqli $bd): array
{
    $categorias = [];

    $consulta = mysqli_query($bd, "select cod_categoria, descripcion from categorias where borrado = 0 order by descripcion");
    if (!$consulta) {
        paginaError("Error al buscar las categorías", []);
        exit;
    }

    while ($fila = mysqli_fetch_assoc($consulta)) {
        $categorias[$fila["cod_categoria"]] = $fila["descripcion"];
    }

    return $categorias;
}

/**
 * Consulta los productos aplicando el filtro indicado
 *
 * @param mysqli $bd Conexión abierta
 * @param array $filtro Claves: nombre, categoria, borrado
 * @return mysqli_result|false
 */
function consultarProductos(mysqli $bd, array $filtro): mysqli_result|false
{
    $where = [];
    $tipos = "";
    $params = [];

    if ($filtro["nombre"] !== "") {
        $where[] = "nombre like ?";
        $tipos .= "s";
        $params[] = "%" . $filtro["nombre"] . "%";
    }
    if ($filtro["categoria"] > 0) {
        $where[] = "cod_categoria = ?";
        $tipos .= "i";
        $params[] = $filtro["categoria"];
    }
    if ($filtro["borrado"] !== "") {
        $where[] = "borrado = ?";
        $tipos .= "i";
        $params[] = intval($filtro["borrado"]);
    }

    $sentencia = "select * from cons_productos";
    if ($where) {
        $sentencia .= " where " . implode(" and ", $where);
    }
    $sentencia .= " order by nombre";

    $stmt = mysqli_prepare($bd, $sentencia);
    if (!$stmt) {
        return false;
    }
    if ($params) {
        mysqli_stmt_bind_param($stmt, $tipos, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        return false;
    }

    return mysqli_stmt_get_result($stmt);
}

/**
 * Valores iniciales del formulario de un producto nuevo
 *
 * @return array
 */
function valoresProductoPorDefecto(): array
{
    return [
        "nombre" => "",
        "fabricante" => "",
        "cod_categoria" => "",
        "fecha" => date("d/m/Y"),
        "unidades" => "0",
        "precio_base" => "0",
        "iva" => "21"
    ];
}

/**
 * Valida los datos de un producto (formulario o línea de fichero)
 *
 * @param mysqli $bd Conexión abierta
 * @param array $valores Datos recibidos (nombre, fabricante, cod_categoria, fecha, unidades, precio_base, iva)
 * @param array $categorias Categorías posibles [cod_categoria => descripcion]
 * @param integer $excluir Código del producto que se modifica (0 si es nuevo), para la comprobación del nombre
 * @return array ["errores" => [...], "datos" => [...tipos apropiados...], "valores" => [...limpios para el formulario...]]
 */
function validarProducto(mysqli $bd, array $valores, array $categorias, int $excluir): array
{
    $errores = [];
    $datos = [];

    // Nombre: obligatorio, máximo 60 y no repetido
    $nombre = trim((string)($valores["nombre"] ?? ""));
    $copia = $nombre;
    if ($nombre === "") {
        $errores["nombre"] = "El nombre es obligatorio";
    } elseif (!validaCadena($copia, 60, "")) {
        $errores["nombre"] = "El nombre no puede superar los 60 caracteres";
    } else {
        $stmt = mysqli_prepare($bd, "select count(*) from productos where nombre = ? and borrado = 0 and cod_producto <> ?");
        if (!$stmt) {
            paginaError("Error al comprobar el nombre del producto", []);
            exit;
        }
        mysqli_stmt_bind_param($stmt, "si", $nombre, $excluir);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $repetidos);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if ($repetidos > 0) {
            $errores["nombre"] = "Ya existe un producto con ese nombre";
        } else {
            $datos["nombre"] = $nombre;
        }
    }

    // Fabricante: obligatorio, máximo 60
    $fabricante = trim((string)($valores["fabricante"] ?? ""));
    $copia = $fabricante;
    if ($fabricante === "") {
        $errores["fabricante"] = "El fabricante es obligatorio";
    } elseif (!validaCadena($copia, 60, "")) {
        $errores["fabricante"] = "El fabricante no puede superar los 60 caracteres";
    } else {
        $datos["fabricante"] = $fabricante;
    }

    // Categoría: una de las existentes
    $codCategoria = trim((string)($valores["cod_categoria"] ?? ""));
    if (!validaRango($codCategoria, $categorias, 2)) {
        $errores["cod_categoria"] = "Elige una categoría de la lista";
    } else {
        $datos["cod_categoria"] = intval($codCategoria);
    }

    // Fecha: dd/mm/aaaa, mayor que 28/02/2010 y no superior a hoy
    $fecha = trim((string)($valores["fecha"] ?? ""));
    $copia = $fecha;
    if (!validaFecha($copia, "")) {
        $errores["fecha"] = "La fecha no es válida (formato dd/mm/aaaa)";
    } else {
        $fecha = $copia;
        $fechaBd = DateTime::createFromFormat("d/m/Y", $copia)->format("Y-m-d");
        if ($fechaBd <= "2010-02-28" || $fechaBd > date("Y-m-d")) {
            $errores["fecha"] = "La fecha debe ser posterior al 28/02/2010 y no superior a hoy";
        } else {
            $datos["fecha_alta"] = $fechaBd;
        }
    }

    // Unidades: entero mayor o igual a 0
    $unidades = trim((string)($valores["unidades"] ?? ""));
    $numero = filter_var($unidades, FILTER_VALIDATE_INT);
    if ($numero === false || !validaEntero($numero, 0, 1000000, 0)) {
        $errores["unidades"] = "Las unidades deben ser un número entero mayor o igual a 0";
    } else {
        $datos["unidades"] = $numero;
    }

    // Precio base: real mayor o igual a 0 (admite coma decimal)
    $precioBase = trim((string)($valores["precio_base"] ?? ""));
    $texto = str_replace(",", ".", $precioBase);
    if (!is_numeric($texto)) {
        $errores["precio_base"] = "El precio debe ser un número";
    } else {
        $numero = (float)$texto;
        if (!validaReal($numero, 0, 9999999, 0)) {
            $errores["precio_base"] = "El precio no puede ser negativo";
        } else {
            $datos["precio_base"] = $numero;
        }
    }

    // IVA: real entre 0 y 100
    $iva = trim((string)($valores["iva"] ?? ""));
    $texto = str_replace(",", ".", $iva);
    if (!is_numeric($texto)) {
        $errores["iva"] = "El IVA debe ser un número";
    } else {
        $numero = (float)$texto;
        if (!validaReal($numero, 0, 100, 0)) {
            $errores["iva"] = "El IVA debe estar entre 0 y 100";
        } else {
            $datos["iva"] = $numero;
        }
    }

    // Si todo es correcto, calculo los precios en el programa
    if (empty($errores)) {
        $datos["precio_iva"] = round($datos["precio_base"] * $datos["iva"] / 100, 2);
        $datos["precio_venta"] = round($datos["precio_base"] + $datos["precio_iva"], 2);
    }

    $limpios = [
        "nombre" => $nombre,
        "fabricante" => $fabricante,
        "cod_categoria" => $codCategoria,
        "fecha" => $fecha,
        "unidades" => $unidades,
        "precio_base" => $precioBase,
        "iva" => $iva
    ];

    return ["errores" => $errores, "datos" => $datos, "valores" => $limpios];
}

/**
 * Inserta un producto en la tabla productos
 *
 * @param mysqli $bd Conexión abierta
 * @param array $datos Datos validados (resultado["datos"] de validarProducto)
 * @param string $foto Nombre del fichero de la foto
 * @return boolean true si se ha insertado
 */
function insertarProducto(mysqli $bd, array $datos, string $foto): bool
{
    $stmt = mysqli_prepare(
        $bd,
        "insert into productos (cod_categoria, nombre, fabricante, fecha_alta, unidades, precio_base, iva, precio_iva, precio_venta, foto)
         values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "isssidddds",
        $datos["cod_categoria"],
        $datos["nombre"],
        $datos["fabricante"],
        $datos["fecha_alta"],
        $datos["unidades"],
        $datos["precio_base"],
        $datos["iva"],
        $datos["precio_iva"],
        $datos["precio_venta"],
        $foto
    );
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

/**
 * Valida y guarda la foto subida (jpg o png, máximo 2 MB)
 *
 * @param array $fichero Elemento de $_FILES
 * @param string $error Devuelve el mensaje de error si falla
 * @return string Nombre del fichero guardado, o "" si no se ha subido ninguno o ha fallado
 */
function subirFoto(array $fichero, string &$error): string
{
    $error = "";

    if (empty($fichero) || $fichero["error"] === UPLOAD_ERR_NO_FILE) {
        return "";
    }
    if ($fichero["error"] !== UPLOAD_ERR_OK) {
        $error = "No se ha podido subir la foto";
        return "";
    }
    if ($fichero["size"] > 2 * 1024 * 1024) {
        $error = "La foto no puede superar los 2 MB";
        return "";
    }

    $info = @getimagesize($fichero["tmp_name"]);
    $extensiones = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png"];
    if ($info === false || !isset($extensiones[$info[2]])) {
        $error = "La foto debe ser una imagen jpg o png";
        return "";
    }

    $carpeta = RUTABASE . "/imagenes/productos/";
    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
        $error = "No se ha podido guardar la foto";
        return "";
    }

    $nombre = bin2hex(random_bytes(10)) . "." . $extensiones[$info[2]];
    if (!move_uploaded_file($fichero["tmp_name"], $carpeta . $nombre)) {
        $error = "No se ha podido guardar la foto";
        return "";
    }

    return $nombre;
}

/**
 * Vista: formulario de alta/modificación de un producto
 *
 * @param array $valores Valores a mostrar
 * @param array $errores Errores por campo
 * @param array $categorias [cod_categoria => descripcion]
 * @param string $textoBoton Texto del botón de enviar
 * @param string $fotoActual Foto actual (solo al modificar)
 * @return void
 */
function formularioProducto(array $valores, array $errores, array $categorias, string $textoBoton, string $fotoActual = ""): void
{
    $campos = [
        "nombre" => "Nombre",
        "fabricante" => "Fabricante",
        "fecha" => "Fecha de alta (dd/mm/aaaa)",
        "unidades" => "Unidades",
        "precio_base" => "Precio base (€)",
        "iva" => "IVA (%)"
    ];
?>
    <form action="" method="post" enctype="multipart/form-data">
        <?php foreach ($campos as $nombre => $etiqueta) { ?>
            <p>
                <label><?php echo $etiqueta; ?>:
                    <input type="text" name="<?php echo $nombre; ?>" value="<?php echo htmlspecialchars($valores[$nombre]); ?>">
                </label>
                <?php if (isset($errores[$nombre])) { ?>
                    <span><?php echo htmlspecialchars($errores[$nombre]); ?></span>
                <?php } ?>
            </p>
        <?php } ?>

        <p>
            <label>Categoría:
                <select name="cod_categoria">
                    <option value="">-- Elige una categoría --</option>
                    <?php foreach ($categorias as $cod => $descripcion) { ?>
                        <option value="<?php echo intval($cod); ?>" <?php echo (string)$cod === (string)$valores["cod_categoria"] ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($descripcion); ?>
                        </option>
                    <?php } ?>
                </select>
            </label>
            <?php if (isset($errores["cod_categoria"])) { ?>
                <span><?php echo htmlspecialchars($errores["cod_categoria"]); ?></span>
            <?php } ?>
        </p>

        <p>
            <?php if ($fotoActual !== "") { ?>
                <img src="/imagenes/productos/<?php echo htmlspecialchars($fotoActual); ?>" alt="Foto actual" width="100"><br>
            <?php } ?>
            <label>Foto (jpg o png, opcional):
                <input type="file" name="foto">
            </label>
            <?php if (isset($errores["foto"])) { ?>
                <span><?php echo htmlspecialchars($errores["foto"]); ?></span>
            <?php } ?>
        </p>

        <button type="submit" name="guardar"><?php echo htmlspecialchars($textoBoton); ?></button>
        <a href="/aplicacion/productos/index.php">Cancelar</a>
    </form>
<?php
}
