<?php
declare(strict_types=1);

ini_set('session.use_strict_mode','1');
session_set_cookie_params([
 'httponly'=>true,
 'samesite'=>'Strict',
 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'
]);
session_start();

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$db=new PDO('sqlite:'.dirname(__DIR__).'/storage/studio.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
$db->exec('PRAGMA busy_timeout=5000');

$db->exec('CREATE TABLE IF NOT EXISTS clients (
 id INTEGER PRIMARY KEY AUTOINCREMENT,
 name TEXT NOT NULL,
 email TEXT NOT NULL UNIQUE COLLATE NOCASE,
 password_hash TEXT NOT NULL,
 created TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)');
$db->exec('CREATE TABLE IF NOT EXISTS client_orders (
 order_id INTEGER PRIMARY KEY,
 client_id INTEGER NOT NULL
)');
$db->exec('CREATE INDEX IF NOT EXISTS idx_client_orders_client
 ON client_orders(client_id)');

function esc($s):string {
 return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}

if(empty($_SESSION['client_csrf'])){
 $_SESSION['client_csrf']=bin2hex(random_bytes(32));
}

function token():void {
 echo '<input type="hidden" name="csrf" value="'.
 esc($_SESSION['client_csrf']).'">';
}

$services=[
 'Website Development'=>'ویب‌سایټ جوړول',
 'Game Development'=>'لوبې جوړول',
 'App Development'=>'اپلیکیشن جوړول',
 'Custom Software'=>'ځانګړی سافټویر',
 'Backend Development'=>'بک‌اینډ جوړول',
 'UI/UX Design'=>'ډیزاین'
];

$msg='';
$uid=(int)($_SESSION['client_id']??0);

$user=null;
if($uid){
 $q=$db->prepare('SELECT id,name,email FROM clients WHERE id=?');
 $q->execute([$uid]);
 $user=$q->fetch();
 if(!$user){
  unset($_SESSION['client_id']);
  $uid=0;
 }
}

if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['client_csrf'],(string)($_POST['csrf']??''))){
  http_response_code(403);
  exit('Invalid request');
 }

 $action=(string)($_POST['action']??'');

 if($action==='logout'){
  unset($_SESSION['client_id']);
  session_regenerate_id(true);
  $_SESSION['client_csrf']=bin2hex(random_bytes(32));
  header('Location: /client.php');
  exit;
 }

 if(in_array($action,['register','login'],true) && !$uid){
  $email=strtolower(trim((string)($_POST['email']??'')));
  $pass=(string)($_POST['password']??'');
  $name=trim((string)($_POST['name']??''));

  if(time()<(int)($_SESSION['client_lock']??0)){
   $msg='Please wait 60 seconds before trying again.';
  }elseif(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254){
   $msg='Invalid email.';
  }elseif(strlen($pass)<8 || strlen($pass)>72 || str_contains($pass,"\0")){
   $msg='Password must be 8 to 72 bytes.';
  }elseif($action==='register'){
   if($name==='' || strlen($name)>200){
    $msg='Enter a valid name.';
   }else{
    try{
     $q=$db->prepare('INSERT INTO clients(name,email,password_hash) VALUES(?,?,?)');
     $q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);
     $uid=(int)$db->lastInsertId();
     session_regenerate_id(true);
     $_SESSION['client_id']=$uid;
     $_SESSION['client_csrf']=bin2hex(random_bytes(32));
     header('Location: /client.php');
     exit;
    }catch(PDOException $e){
     $msg='Account could not be created. Try logging in.';
    }
   }
  }else{
   $q=$db->prepare('SELECT id,password_hash FROM clients WHERE email=?');
   $q->execute([$email]);
   $c=$q->fetch();
   if($c && password_verify($pass,$c['password_hash'])){
    session_regenerate_id(true);
    $_SESSION['client_id']=(int)$c['id'];
    $_SESSION['client_csrf']=bin2hex(random_bytes(32));
    unset($_SESSION['client_attempts'],$_SESSION['client_lock']);
    header('Location: /client.php');
    exit;
   }
   $_SESSION['client_attempts']=(int)($_SESSION['client_attempts']??0)+1;
   if($_SESSION['client_attempts']>=5){
    $_SESSION['client_lock']=time()+60;
    $_SESSION['client_attempts']=0;
   }
   $msg='Incorrect email or password.';
  }
 }

 if($action==='order' && $uid && $user){
  $service=(string)($_POST['service']??'');
  $details=trim((string)($_POST['details']??''));
  if(!isset($services[$service]) || $details==='' || strlen($details)>10000){
   $msg='Please check your project details.';
  }else{
   try{
    $db->beginTransaction();
    $q=$db->prepare('INSERT INTO orders(name,email,service,details) VALUES(?,?,?,?)');
    $q->execute([$user['name'],$user['email'],$service,$details]);
    $oid=(int)$db->lastInsertId();
    $q=$db->prepare('INSERT INTO client_orders(order_id,client_id) VALUES(?,?)');
    $q->execute([$oid,$uid]);
    $db->commit();
    $_SESSION['client_flash']='Request saved. Reference #'.$oid;
    header('Location: /client.php');
    exit;
   }catch(Throwable $e){
    if($db->inTransaction()) $db->rollBack();
    $msg='Request could not be saved. Please try again.';
   }
  }
 }
}

if(isset($_SESSION['client_flash'])){
 $msg=$_SESSION['client_flash'];
 unset($_SESSION['client_flash']);
}

$orders=[];
if($uid && $user){
 $q=$db->prepare('SELECT o.* FROM orders o
 JOIN client_orders c ON c.order_id=o.id
 WHERE c.client_id=? ORDER BY o.id DESC');
 $q->execute([$uid]);
 $orders=$q->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ATALOO Client Portal</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#080d0b;color:#effff5;font-family:Arial,sans-serif}
main,header{width:min(950px,94%);margin:auto}
header{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:18px 0;flex-wrap:wrap}
a{color:#16e58a;text-decoration:none}
h1,h2,h3{margin:12px 0}
p{color:#a9bdb1;line-height:1.7}
.panel{background:#101b15;border:1px solid #244333;border-radius:15px;padding:20px;margin:16px 0}
form{display:grid;gap:12px}
input,select,textarea,button{font:inherit;border-radius:8px;padding:12px;width:100%}
input,select,textarea{background:#080d0b;color:white;border:1px solid #365442}
textarea{min-height:110px}
button{background:#16e58a;color:#06140b;border:0;font-weight:bold;cursor:pointer}
.notice{padding:12px;border:1px solid #16e58a;border-radius:8px;margin:12px 0}
.status{color:#16e58a;font-weight:bold}
.rtl{direction:rtl}
.details{white-space:pre-wrap;overflow-wrap:anywhere}
</style>
</head>
<body>
<header>
<a href="/">ATALOO DEV STUDIO</a>
<button type="button" style="width:auto" onclick="lang()">پښتو / English</button>
</header>
<main>
<h1 data-en="Client Portal" data-ps="د مشتریانو پینل">Client Portal</h1>
<?php if($msg): ?><div class="notice"><?=esc($msg)?></div><?php endif; ?>

<?php if(!$user): ?>
<div class="panel">
<h2 data-en="Login" data-ps="ننوتل">Login</h2>
<form method="post">
<?php token(); ?>
<input type="hidden" name="action" value="login">
<label>Email</label>
<input type="email" name="email" required maxlength="254" autocomplete="email">
<label data-en="Password" data-ps="پاسورډ">Password</label>
<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="current-password">
<button data-en="Login" data-ps="ننوتل">Login</button>
</form>
</div>
<div class="panel">
<h2 data-en="Create Account" data-ps="نوی حساب جوړول">Create Account</h2>
<form method="post">
<?php token(); ?>
<input type="hidden" name="action" value="register">
<label data-en="Name" data-ps="نوم">Name</label>
<input name="name" required maxlength="200" autocomplete="name">
<label>Email</label>
<input type="email" name="email" required maxlength="254" autocomplete="email">
<label data-en="Password" data-ps="پاسورډ">Password</label>
<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
<button data-en="Register" data-ps="ثبت">Register</button>
</form>
</div>
<?php else: ?>
<div class="panel">
<h2 data-en="Dashboard" data-ps="شخصي پینل">Dashboard</h2>
<h3><?=esc($user['name'])?></h3>
<p><?=esc($user['email'])?></p>
<form method="post">
<?php token(); ?>
<input type="hidden" name="action" value="logout">
<button data-en="Logout" data-ps="وتل">Logout</button>
</form>
</div>

<div class="panel">
<h2 data-en="New Project" data-ps="نوې پروژه">New Project</h2>
<form method="post">
<?php token(); ?>
<input type="hidden" name="action" value="order">
<label data-en="Service" data-ps="خدمت">Service</label>
<select name="service" required>
<option value="">---</option>
<?php foreach($services as $en=>$ps): ?>
<option value="<?=esc($en)?>" data-en="<?=esc($en)?>" data-ps="<?=esc($ps)?>"><?=esc($en)?></option>
<?php endforeach; ?>
</select>
<label data-en="Project Details" data-ps="د پروژې معلومات">Project Details</label>
<textarea name="details" required maxlength="10000"></textarea>
<button data-en="Submit Request" data-ps="فرمایش لېږل">Submit Request</button>
</form>
</div>

<div class="panel">
<p><a href="/projects.php" data-en="Projects and Messages" data-ps="پروژې او پیغامونه">Projects and Messages</a></p><h2 data-en="My Orders" data-ps="زما فرمایشونه">My Orders</h2>
<?php if(!$orders): ?>
<p data-en="No orders yet." data-ps="تر اوسه فرمایش نشته.">No orders yet.</p>
<?php endif; ?>
<?php foreach($orders as $o): ?>
<div class="panel">
<h3>#<?=esc($o['id'])?> — <?=esc($o['service'])?></h3>
<p class="status"><?=esc($o['status'])?></p>
<p><?=esc($o['created'])?></p>
<p class="details"><?=esc($o['details'])?></p>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</main>
<script>
let ps=false;
function lang(){
 ps=!ps;
 document.documentElement.lang=ps?'ps':'en';
 document.body.classList.toggle('rtl',ps);
 document.querySelectorAll('[data-en]').forEach(e=>{
  e.textContent=e.dataset[ps?'ps':'en'];
 });
}
</script>
</body>
</html>
