<?php

/** 
 * Configuración básica de WordPress.
 *
 * Este archivo contiene las siguientes configuraciones: ajustes de MySQL, prefijo de tablas,
 * claves secretas, idioma de WordPress y ABSPATH. Para obtener más información,
 * visita la página del Codex{@link http://codex.wordpress.org/Editing_wp-config.php Editing
 * wp-config.php} . Los ajustes de MySQL te los proporcionará tu proveedor de alojamiento web.
 *
 * This file is used by the wp-config.php creation script during the
 * installation. You don't have to use the web site, you can just copy this file
 * to "wp-config.php" and fill in the values.
 *
 * @package WordPress
 */

// ** Ajustes de MySQL. Solicita estos datos a tu proveedor de alojamiento web. ** //
/** El nombre de tu base de datos de WordPress */
//define('DB_NAME', 'wp_genda');
define('DB_NAME', 'genda_gendawp');

/** Tu nombre de usuario de MySQL */
//define('DB_USER', 'wp_genda_user');
define('DB_USER', 'genda_dbuser');

/** Tu contraseña de MySQL */
//define('DB_PASSWORD', '63nD4+Vb3');
define('DB_PASSWORD', '#VRT53sH{1@g');

/** Host de MySQL (es muy probable que no necesites cambiarlo) */
define('DB_HOST', 'localhost');

/** Codificación de caracteres para la base de datos. */
define('DB_CHARSET', 'utf8');

/** Cotejamiento de la base de datos. No lo modifiques si tienes dudas. */
define('DB_COLLATE', '');

/**#@+
 * Claves únicas de autentificación.
 *
 * Define cada clave secreta con una frase aleatoria distinta.
 * Puedes generarlas usando el {@link https://api.wordpress.org/secret-key/1.1/salt/ servicio de claves secretas de WordPress}
 * Puedes cambiar las claves en cualquier momento para invalidar todas las cookies existentes. Esto forzará a todos los usuarios a volver a hacer login.
 *
 * @since 2.6.0
 */
define('AUTH_KEY', 'F?Q|5d`vHPo1zca;3uMs5S*hARV/h+75(<(JIx9LTL3XuVM!vXRYLsus;[oDcgzr');
define('SECURE_AUTH_KEY', 'Ja$}[JuW&v0}z<?w&V~zfTt$!)e<@~gegwTcHXaSFESz HdrR_j|2]@a[XJR5-ny');
define('LOGGED_IN_KEY', '7Y0HW)@$)nT*[J@Y+Cvx;_~hCM<[Bx#&$/9>2 uz1MXYPnI>^qvLX8H,?w4Wh_Js');
define('NONCE_KEY', 'Ofa:C),,+^qOX{q.{5]}97B)@LVOb?cKsFAUzT7W.5g<s@KGUBr*b0t_iF|:WB6F');
define('AUTH_SALT', '(uC;0aT*ismT|9ij0@]y9O;@l0edP~F)(W9U$-92)0(@,%PkFfSj0B0POkZE4/VY');
define('SECURE_AUTH_SALT', '{Sxs>`/_3K$W(=)j}}pZ>Ms?/QUxGuBKoa0`J76]@jLQ)QfXI[RwD(M7b#H&HL}B');
define('LOGGED_IN_SALT', 'S5JXnAdT%1w_O_in{H32w_;sro74oHWg6v/B>E);X%_qraN!^oJ z;/@]wG}fq>{');
define('NONCE_SALT', 'GH$z+~~K?~w7+)oX5<-x;e+WH@E<xKoS2YG!)8Dc{H@jdm}en}U v:M<w>3RQ?gf');

/**#@-*/

/**
 * Prefijo de la base de datos de WordPress.
 *
 * Cambia el prefijo si deseas instalar multiples blogs en una sola base de datos.
 * Emplea solo números, letras y guión bajo.
 */
$table_prefix  = 'wp_';


/**
 * Para desarrolladores: modo debug de WordPress.
 *
 * Cambia esto a true para activar la muestra de avisos durante el desarrollo.
 * Se recomienda encarecidamente a los desarrolladores de temas y plugins que usen WP_DEBUG
 * en sus entornos de desarrollo.
 */
define('WP_DEBUG', false);

/* ¡Eso es todo, deja de editar! Feliz blogging */

/** WordPress absolute path to the Wordpress directory. */
if ( !defined('ABSPATH') )
	define('ABSPATH', dirname(__FILE__) . '/');

/** Sets up WordPress vars and included files. */
require_once(ABSPATH . 'wp-settings.php');
define( 'WP_AUTO_UPDATE_CORE', true );


