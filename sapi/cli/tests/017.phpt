--TEST--
CLI -a and libedit 
--SKIPIF--
<?php 
include "skipif.inc"; 
if (!extension_loaded('readline') || readline_info('done') !== NULL) {
	die ("skip need readline support using libedit");
}
?>
--FILE--
<?php
$php = getenv('TEST_PHP_EXECUTABLE');
$ini = "-n";
if (file_exists(ini_get("extension_dir") . "/readline." . PHP_SHLIB_SUFFIX)) {
	$ini .= " -d extension_dir=" . ini_get("extension_dir") . " -d extension=readline." . PHP_SHLIB_SUFFIX;
}

$codes = array();

$codes[1] = <<<EOT
echo 'Hello world';
exit
EOT;

$codes[] = <<<EOT
echo 'multine
single
quote';
exit
EOT;

$codes[] = <<<EOT
echo <<<HEREDOC
Here
comes
the
doc
HEREDOC;
EOT;

$codes[] = <<<EOT
if (0) {
    echo "I'm not there";
}
echo "Done";
EOT;

$codes[] = <<<EOT
function a_function_with_some_name() {
    echo "I was called!";
}
a_function_w	);
EOT;

foreach ($codes as $key => $code) {
	echo "\n--------------\nSnippet no. $key:\n--------------\n";
	$code = escapeshellarg($code);
	echo `echo $code | "$php" $ini -a`, "\n";
}

echo "\nDone\n";
?>
--EXPECTF--
--------------
Snippet no. 1:
--------------
Interactive %s

Hello world


--------------
Snippet no. 2:
--------------
Interactive %s

multine
single
quote


--------------
Snippet no. 3:
--------------
Interactive %s

Here
comes
the
doc


--------------
Snippet no. 4:
--------------
Interactive %s

Done


--------------
Snippet no. 5:
--------------
Interactive %s


Parse error: syntax error, unexpected ')' in php shell code on line 1


Done
