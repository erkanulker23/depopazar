<?php
header('Content-Type: text/plain; charset=utf-8');
$ok = function_exists('opcache_reset') ? opcache_reset() : false;
echo $ok ? "onbellek-temizlendi\n" : "onbellek-yok\n";
@unlink(__FILE__);
