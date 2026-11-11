--TEST--
sni_server
--SKIPIF--
<?php
if (!extension_loaded("openssl")) die("skip openssl not loaded");
--FILE--
<?php
$caFile = __DIR__ . DIRECTORY_SEPARATOR . 'sni_server_ca.pem.tmp';
$domain1File = __DIR__ . DIRECTORY_SEPARATOR . 'sni_server_domain1.pem.tmp';
$domain2File = __DIR__ . DIRECTORY_SEPARATOR . 'sni_server_domain2.pem.tmp';
$domain3File = __DIR__ . DIRECTORY_SEPARATOR . 'sni_server_domain3.pem.tmp';

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveCaCert($caFile);
$certificateGenerator->saveNewCertAsFileWithKey('domain1.com', $domain1File);
$certificateGenerator->saveNewCertAsFileWithKey('domain2.com', $domain2File);
$certificateGenerator->saveNewCertAsFileWithKey('domain3.com', $domain3File);

$serverCode = <<<'CODE'
    $flags = STREAM_SERVER_BIND|STREAM_SERVER_LISTEN;
    $ctx = stream_context_create(['ssl' => [
        'local_cert' => __DIR__ . '/domain1.pem',
        'SNI_server_certs' => [
            "domain1.com" => '%s',
            "domain2.com" => '%s',
            "domain3.com" => '%s'
        ]
    ]]);

    $server = stream_socket_server('tlsv1.2://127.0.0.1:64321', $errno, $errstr, $flags, $ctx);
    phpt_notify();

    for ($i=0; $i < 3; $i++) {
        @stream_socket_accept($server, 3);
    }
CODE;
$serverCode = sprintf($serverCode, $domain1File, $domain2File, $domain3File);

$clientCode = <<<'CODE'
    $flags = STREAM_CLIENT_CONNECT;
    $ctxArr = [
        'verify_peer'  => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true,
        'cafile' => '%s',
        'capture_peer_cert' => true
    ];

    phpt_wait();

    $ctxArr['peer_name'] = 'domain1.com';
    $ctx = stream_context_create(['ssl' => $ctxArr]);
    $client = stream_socket_client("tlsv1.2://127.0.0.1:64321", $errno, $errstr, 1, $flags, $ctx);
    $cert = stream_context_get_options($ctx)['ssl']['peer_certificate'];
    var_dump(openssl_x509_parse($cert)['subject']['CN']);

    $ctxArr['peer_name'] = 'domain2.com';
    $ctx = stream_context_create(['ssl' => $ctxArr]);
    $client = @stream_socket_client("tlsv1.2://127.0.0.1:64321", $errno, $errstr, 1, $flags, $ctx);
    $cert = stream_context_get_options($ctx)['ssl']['peer_certificate'];
    var_dump(openssl_x509_parse($cert)['subject']['CN']);

    $ctxArr['peer_name'] = 'domain3.com';
    $ctx = stream_context_create(['ssl' => $ctxArr]);
    $client = @stream_socket_client("tlsv1.2://127.0.0.1:64321", $errno, $errstr, 1, $flags, $ctx);
    $cert = stream_context_get_options($ctx)['ssl']['peer_certificate'];
    var_dump(openssl_x509_parse($cert)['subject']['CN']);
CODE;
$clientCode = sprintf($clientCode, $caFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'sni_server_ca.pem.tmp');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'sni_server_domain1.pem.tmp');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'sni_server_domain2.pem.tmp');
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'sni_server_domain3.pem.tmp');
?>
--EXPECTF--
string(%d) "domain1.com"
string(%d) "domain2.com"
string(%d) "domain3.com"
