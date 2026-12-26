<?php
if(!defined('RUCP')) die("Hacking attempt!");
require(ROOT_DIR . "/config/names.php");

$directory = realpath(dirname(__FILE__));
$document_root = $_SERVER['DOCUMENT_ROOT'];
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on' ? 'https' : 'http' ) . '://' . $_SERVER['HTTP_HOST'];
if(strpos($directory, $document_root) === 0) 
{
	$base_url .= str_replace(DIRECTORY_SEPARATOR, '/', substr($directory, strlen($document_root)));
}
defined("APP_URL") ? null : define ("APP_URL", str_replace("/config", "", $base_url));
$url = APP_URL;

$page = array();
$query_string = str_replace("param=","",trim($_SERVER['QUERY_STRING']));
$query_string = urldecode($query_string);
$query_params = explode("/",$query_string);
foreach ($query_params as $query_param)
{
	if ($query_param != "") $page[] = $query_param;
	else $page[] = "";
}
$name = isset($_SESSION['name']) 	? $_SESSION['name'] : false;


require("nav/config.ui.php");