<?php

include_once(dirname(__FILE__) . "/cabecera.php");

//controlador
$barraUbi =
    [
        [
            "nombre" => "Inicio",
        ]
    ];

//dibuja la plantilla de la vista
inicioCabecera("INICIO");
cabecera();
finCabecera();
inicioCuerpo("INICIO", $barraUbi);
cuerpo($acceso);  //llamo a la vista
finCuerpo();
// **********************************************************


//vista
function cabecera() {}

//vista
function cuerpo(Acceso $acceso)
{
?>
    <br>
    <h3>Bienvenido.</h3>
    <p>Productos de la tienda</p>
<?php
}
