<?php
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('~(?:^|/)storage(?:/|$)~i', $path) || str_contains($path, '..')) { http_response_code(404); exit; }
return false
?>