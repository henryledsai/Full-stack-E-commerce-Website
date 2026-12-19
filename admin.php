<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/mvc/Bridge.php';
$email=strtolower(trim($argv[1]??''));
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) exit("Usage: php admin.php email\n");
$q=database()->prepare('UPDATE users SET admin=1 WHERE email=?');
$q->execute([$email]);
echo $q->rowCount()?"Admin enabled\n":"Register first\n";
