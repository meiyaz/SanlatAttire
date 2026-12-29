<?php
// Only for running on your own PC: php -S localhost:8000 router.php
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#(^|/)(\.|app(/|$)|api(/|$)|tools(/|$)|config)#i', $path)) {
    http_response_code(404);
    exit('Not found');
}
return false;
