<?php
// Defaults for the installer-managed application. Secrets are stored encrypted in the private SQLite database.
return [
 'invitation'=>[
  'title'=>'روزِ عشق', 'names'=>'نام عروس و داماد',
  'welcome'=>'خوشحالیم که در قشنگ‌ترین روز زندگی‌مون کنارمونی. اینجا جاییه برای خاطره‌هایی که از نگاه تو ثبت شدن.',
  'date'=>'تاریخ مراسم را وارد کنید', 'venue'=>'نام تالار یا باغ'
 ],
 // Create a bot with @BotFather in Bale, then set these values.
 'bale'=>['token'=>getenv('BALE_BOT_TOKEN') ?: '', 'chat_id'=>getenv('BALE_CHAT_ID') ?: ''],
 'upload'=>['max_bytes'=>20*1024*1024, 'max_files'=>10]
];
