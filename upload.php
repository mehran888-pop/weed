<?php
$config=require __DIR__.'/config.php';require_once __DIR__.'/database.php';try{$config['upload']['max_bytes']=(int)setting_get('upload_max_bytes',(string)$config['upload']['max_bytes']);$config['upload']['max_files']=(int)setting_get('upload_max_files',(string)$config['upload']['max_files']);$config['bale']['token']=decrypt_secret(setting_get('bale_token',''));$config['bale']['chat_id']=setting_get('bale_chat_id','');}catch(Throwable $e){http_response_code(503);header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'message'=>'سامانه هنوز نصب نشده است.']);exit;}
header('Content-Type: application/json; charset=utf-8');
function reply($status,$data){http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST') reply(405,['ok'=>false,'message'=>'درخواست معتبر نیست.']);
if(empty($_POST['consent'])) reply(422,['ok'=>false,'message'=>'لطفاً اجازه‌ی بررسی فایل‌ها را تأیید کن.']);
$guest=trim($_POST['guest']??'');$count=(int)($_POST['count']??0);
if($guest===''||mb_strlen($guest)>100||$count<1||$count>10) reply(422,['ok'=>false,'message'=>'اسم یا تعداد همراهان را بررسی کن.']);
if(empty($_FILES['files'])||!is_array($_FILES['files']['name'])) reply(422,['ok'=>false,'message'=>'حداقل یک فایل انتخاب کن.']);
$files=$_FILES['files'];$n=count($files['name']);if($n>$config['upload']['max_files'])reply(422,['ok'=>false,'message'=>'حداکثر '.$config['upload']['max_files'].' فایل در هر بار می‌توانی بفرستی.']);
$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','video/mp4'=>'mp4','video/quicktime'=>'mov'];$finfo=new finfo(FILEINFO_MIME_TYPE);$saved=[];
$dir=__DIR__.'/uploads';if(!is_dir($dir)&&!mkdir($dir,0750,true))reply(500,['ok'=>false,'message'=>'فضای ذخیره‌سازی در دسترس نیست.']);
for($i=0;$i<$n;$i++){
 if($files['error'][$i]!==UPLOAD_ERR_OK)reply(422,['ok'=>false,'message'=>'یکی از فایل‌ها کامل بارگذاری نشد.']);
 if($files['size'][$i]>$config['upload']['max_bytes'])reply(413,['ok'=>false,'message'=>'حجم هر فایل باید کمتر از '.(int)($config['upload']['max_bytes']/1048576).' مگابایت باشد.']);
 $mime=$finfo->file($files['tmp_name'][$i]);if(!isset($allowed[$mime]))reply(415,['ok'=>false,'message'=>'فقط عکس JPG/PNG/WebP و ویدئوی MP4/MOV مجاز است.']);
 $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];if(!move_uploaded_file($files['tmp_name'][$i],$dir.'/'.$name))reply(500,['ok'=>false,'message'=>'ذخیره‌ی فایل انجام نشد.']);$saved[]=['path'=>$dir.'/'.$name,'name'=>$name,'mime'=>$mime];
}
// Optional Bale delivery. Files are sent privately to the configured chat; no public URLs.
$token=$config['bale']['token'];$chat=$config['bale']['chat_id'];$delivery=[];
if($token!==''&&$chat!==''){
 foreach($saved as $file){$method=str_starts_with($file['mime'],'video/')?'sendVideo':'sendPhoto';$field=$method==='sendVideo'?'video':'photo';
  $ch=curl_init('https://tapi.bale.ai/bot'.rawurlencode($token).'/'.$method);
  curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>60,CURLOPT_POSTFIELDS=>['chat_id'=>$chat,'caption'=>'خاطره از '.$guest.' | همراهان: '.$count,$field=>new CURLFile($file['path'],$file['mime'],$file['name'])]]);
  $response=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$delivery[]=($response!==false&&$code>=200&&$code<300);
 }
}
// Keep uploads private: deny direct web access in uploads/. Owner can review files on server.
$q=app_db()->prepare('INSERT INTO submissions(payload_enc) VALUES(?)');$payload=json_encode(['guest'=>$guest,'count'=>$count,'files'=>array_column($saved,'name'),'bale_sent'=>$delivery,'status'=>'pending','time'=>date(DATE_ATOM)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$q->execute([encrypt_secret($payload)]);
reply(200,['ok'=>true,'message'=>'خاطره‌هات با موفقیت رسید! بعد از بررسی، برای دریافت هدیه باهات هماهنگ می‌کنیم.']);
