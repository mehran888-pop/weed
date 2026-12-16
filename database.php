<?php
function app_db(): PDO {
 static $pdo=null;if($pdo)return $pdo;
 $dir=__DIR__.'/storage';if(!is_dir($dir)||!is_file($dir.'/installed.lock'))throw new RuntimeException('سیستم نصب نشده است. ابتدا install.php را اجرا کنید.');
 $pdo=new PDO('sqlite:'.$dir.'/album.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $pdo->exec('PRAGMA foreign_keys = ON');$pdo->exec('PRAGMA busy_timeout = 5000');return $pdo;
}
function setting_get(string $key,$fallback=null){$q=app_db()->prepare('SELECT value FROM settings WHERE key=?');$q->execute([$key]);$v=$q->fetchColumn();return $v===false?$fallback:$v;}
function setting_set(string $key,string $value):void{$q=app_db()->prepare('INSERT INTO settings(key,value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value');$q->execute([$key,$value]);}
function encrypt_secret(string $plain):string{if($plain==='')return ''; $key=trim((string)@file_get_contents(__DIR__.'/storage/.key'));$iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($plain,'aes-256-gcm',hex2bin($key),OPENSSL_RAW_DATA,$iv,$tag);if($cipher===false)throw new RuntimeException('رمزگذاری تنظیمات امن انجام نشد.');return base64_encode($iv.$tag.$cipher);}
function decrypt_secret(string $enc):string{if($enc==='')return ''; $key=trim((string)@file_get_contents(__DIR__.'/storage/.key'));$raw=base64_decode($enc,true);if($raw===false||strlen($raw)<28)return '';return (string)openssl_decrypt(substr($raw,28),'aes-256-gcm',hex2bin($key),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16));}
function require_admin():void{if(empty($_SESSION['admin_id'])){http_response_code(403);exit('دسترسی غیرمجاز');}}
