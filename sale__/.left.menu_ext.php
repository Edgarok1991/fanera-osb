<?
if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$aMenuLinksExt = array();

$aMenuLinksExt = Array(
	Array(
		"тест 1", 
		"/", 
		Array(), 
		Array("ONLY_MOBILE"=>"Y"), 
		"" 
	),
	Array(
		"тест 2", 
		"", 
		Array(), 
		Array(), 
		"" 
	),
);

$aMenuLinks = array_merge($aMenuLinks, $aMenuLinksExt);
?>