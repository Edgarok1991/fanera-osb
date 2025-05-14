<?
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

session_start();

$_SESSION["CUSTOM_SAWED"][$_POST["product_id"]] = $_POST;