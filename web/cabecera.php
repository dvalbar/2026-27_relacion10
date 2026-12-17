<?php
error_reporting(0);

date_default_timezone_set("Europe/Madrid");

define("RUTABASE", dirname(__FILE__));
//define("MODO_TRABAJO","produccion"); //en "produccion o en desarrollo
define("MODO_TRABAJO", "desarrollo"); //en "produccion o en desarrollo

if (MODO_TRABAJO == "produccion")
    error_reporting(0);
else
    error_reporting(E_ALL);

// Autoloader unificado
spl_autoload_register(function ($clase) {
    $rutas = [
        RUTABASE . '/scripts/clases/',
        RUTABASE . '/aplicacion/clases/'
    ];

    foreach ($rutas as $ruta) {
        $fichero = $ruta . $clase . '.php';
        if (file_exists($fichero)) {
            require_once($fichero);
            return; // Detiene la función en cuanto encuentra y carga la clase
        }
    }

    // Solo lanza la excepción si ha buscado en todas las rutas y no está
    throw new Exception("La clase $clase no se ha encontrado.");
});

include(RUTABASE . "/aplicacion/plantilla/plantilla.php");

// Creo todos los objetos que necesita mi aplicación

include_once(RUTABASE . "/scripts/librerias/validacion.php");

// Acceso a la Base de Datos
include(dirname(__FILE__) . "/aplicacion/config/acceso_bd.php");

// Para consultar los colores posibles se crearán dos constantes (COLORESTEXTO y
// COLORESFONDO) en cabecera.php. Cada constante contendrá un array de los colores posibles para
// el texto y el fondo. Con cada color guardaremos una cadena que representa su valor en CSS (nombre
// en inglés o para la función RGB). 

// Constantes para los colores de fondo y de texto de la Relación 8

const COLORESTEXTO = [
    "black" => ["nombre" => "negro",  "rgb" => [0, 0, 0]],
    "white" => ["nombre" => "blanco",  "rgb" => [255, 255, 255]],
    "red"   => ["nombre" => "rojo",   "rgb" => [255, 0, 0]],
    "green" => ["nombre" => "verde", "rgb" => [0, 255, 0]],
    "blue"  => ["nombre" => "azul",   "rgb" => [0, 0, 255]],
];

const COLORESFONDO = [
    "white" => ["nombre" => "blanco",  "rgb" => [255, 255, 255]],
    "black" => ["nombre" => "negro",  "rgb" => [0, 0, 0]],
    "red"   => ["nombre" => "rojo",   "rgb" => [255, 0, 0]],
    "green" => ["nombre" => "verde", "rgb" => [0, 255, 0]],
    "blue"  => ["nombre" => "azul",   "rgb" => [0, 0, 255]],
];

// Abrir la sesión
session_start();

// ACLBD Y Acceso
$acl = new ACLBD($servidor, $usuario, $password, $baseDatos);
$acceso = new Acceso();

/**
 * Cread al menos tres roles: Para un comprador (puede realizar compras), un administrativo
 * (puede realizar compras, acceso a CRUDS, salvo el de usuarios) y un administrador
 * (acceso a todos los CRUDS, no puede realizar compras)
 */

// Roles y usuarios de la ACLBD

// Roles
$acl->anadirRole("comprador", [8 => true]);                 // Permiso 8: Puede realizar una compra.
$acl->anadirRole("administrativo", [8 => true, 9 => true]); // Permiso 9: puede configurar elementos (puede acceder al CRUD (modificar, borrar, añadir) de los elementos, como productos, compras, etc, excepto a usuarios, que tiene su permiso propio)
$acl->anadirRole("administrador", [9 => true, 10 => true]); // Permiso 10: puede ver y configurar los usuarios (modificar, borrar, etc).

// Usuarios
$acl->anadirUsuario("Administrativo", "administrativo", "administrativo", $acl->getCodRole("administrativo"));
$acl->anadirUsuario("Administrador", "admin", "admin", $acl->getCodRole("administrador"));
$acl->anadirUsuario("Usuario", "usuario", "usuario", $acl->getCodRole("comprador"));
