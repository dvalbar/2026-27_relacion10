<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay usuario validado, mando al login (cualquier usuario validado puede ver su perfil)
if (!$acceso->hayUsuario()) {
    $_SESSION["destino"] = $_SERVER["REQUEST_URI"];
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
            "nombre" => "Mi perfil"
        ]
    ];

$bd = conectarBD();

// El usuario sale siempre de la sesión, nunca de la URL ni de un campo del formulario
$nick = $acceso->getNick();

// Cargo los datos actuales del usuario
$stmt = mysqli_prepare($bd, "select nombre, direccion from usuarios where nick = ? and borrado = 0");
if (!$stmt) {
    paginaError("Error al buscar tus datos", []);
    exit;
}
mysqli_stmt_bind_param($stmt, "s", $nick);
mysqli_stmt_execute($stmt);
$usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$codAcl = $acl->getCodUsuario($nick);

if (!$usuario || $codAcl === false) {
    paginaError("No se han encontrado tus datos", []);
    exit;
}

$valores = [
    "nombre" => $usuario["nombre"],
    "direccion" => $usuario["direccion"]
];
$errores = [];

if (isset($_POST["guardar"])) {
    $nombre = trim($_POST["nombre"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");
    $actual = $_POST["contrasena_actual"] ?? "";
    $nueva = $_POST["contrasena_nueva"] ?? "";
    $repetida = $_POST["contrasena_repetida"] ?? "";

    $valores = ["nombre" => $nombre, "direccion" => $direccion];

    // Nombre: obligatorio, máximo 50 (valido sobre una copia para no perder lo escrito)
    $copia = $nombre;
    if ($nombre === "") {
        $errores["nombre"] = "El nombre es obligatorio";
    } elseif (!validaCadena($copia, 50, "")) {
        $errores["nombre"] = "El nombre no puede superar los 50 caracteres";
    }

    // Dirección: máximo 50
    $copia = $direccion;
    if (!validaCadena($copia, 50, "")) {
        $errores["direccion"] = "La dirección no puede superar los 50 caracteres";
    }

    // Contraseña: opcional. Si se escribe una nueva, hay que indicar la actual y repetirla
    if ($nueva !== "") {
        $copia = $nueva;
        if (!validaExpresion($copia, '/^.{4,50}$/u', "")) {
            $errores["contrasena_nueva"] = "La contraseña debe tener entre 4 y 50 caracteres";
        } elseif ($nueva !== $repetida) {
            $errores["contrasena_repetida"] = "Las contraseñas no coinciden";
        }

        if (!$acl->esValido($nick, $actual)) {
            $errores["contrasena_actual"] = "La contraseña actual no es correcta";
        }
    }

    // Si todo es correcto, actualizo en usuarios y en la ACL
    if (empty($errores)) {
        $stmt = mysqli_prepare($bd, "update usuarios set nombre = ?, direccion = ? where nick = ?");
        if (!$stmt) {
            paginaError("Error al guardar tus datos", []);
            exit;
        }
        mysqli_stmt_bind_param($stmt, "sss", $nombre, $direccion, $nick);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if (!$ok || !$acl->setNombre($codAcl, $nombre)) {
            paginaError("Error al guardar tus datos", []);
            exit;
        }

        if ($nueva !== "" && !$acl->setContrasenia($codAcl, $nueva)) {
            paginaError("Error al cambiar la contraseña", []);
            exit;
        }

        // El nombre de la sesión también cambia
        $_SESSION["acceso"]["nombre"] = $nombre;

        $_SESSION["mensaje_perfil"] = "Datos actualizados correctamente";
        header("Location: /aplicacion/perfil/index.php");
        exit;
    }
}

// Mensaje de la última actualización (se muestra una sola vez)
$mensaje = $_SESSION["mensaje_perfil"] ?? "";
unset($_SESSION["mensaje_perfil"]);

// Dibuja la plantilla de la vista
inicioCabecera("MI PERFIL");
cabecera();
finCabecera();
inicioCuerpo("MI PERFIL", $barraUbi);
cuerpo($nick, $valores, $errores, $mensaje);  // Llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo(string $nick, array $valores, array $errores, string $mensaje)
{
?>
    <br>
    <h3>Mi perfil</h3>

    <?php if ($mensaje !== "") { ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php } ?>

    <p>Usuario: <?php echo htmlspecialchars($nick); ?></p>

    <form action="" method="post">
        <p>
            <label>Nombre:
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($valores["nombre"]); ?>">
            </label>
            <?php if (isset($errores["nombre"])) { ?>
                <span><?php echo htmlspecialchars($errores["nombre"]); ?></span>
            <?php } ?>
        </p>

        <p>
            <label>Dirección:
                <input type="text" name="direccion" value="<?php echo htmlspecialchars($valores["direccion"]); ?>">
            </label>
            <?php if (isset($errores["direccion"])) { ?>
                <span><?php echo htmlspecialchars($errores["direccion"]); ?></span>
            <?php } ?>
        </p>

        <h4>Cambiar contraseña (déjalo en blanco para no cambiarla)</h4>

        <p>
            <label>Contraseña actual:
                <input type="password" name="contrasena_actual">
            </label>
            <?php if (isset($errores["contrasena_actual"])) { ?>
                <span><?php echo htmlspecialchars($errores["contrasena_actual"]); ?></span>
            <?php } ?>
        </p>

        <p>
            <label>Contraseña nueva:
                <input type="password" name="contrasena_nueva">
            </label>
            <?php if (isset($errores["contrasena_nueva"])) { ?>
                <span><?php echo htmlspecialchars($errores["contrasena_nueva"]); ?></span>
            <?php } ?>
        </p>

        <p>
            <label>Repite la contraseña nueva:
                <input type="password" name="contrasena_repetida">
            </label>
            <?php if (isset($errores["contrasena_repetida"])) { ?>
                <span><?php echo htmlspecialchars($errores["contrasena_repetida"]); ?></span>
            <?php } ?>
        </p>

        <button type="submit" name="guardar">Guardar cambios</button>
        <a href="/index.php">Cancelar</a>
    </form>
<?php
}
