<?php
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok'=>false,'message'=>'برای بارگذاری خصوصی، با شماره موبایل وارد پروفایل شوید.','login'=>'portal.php'],JSON_UNESCAPED_UNICODE);
