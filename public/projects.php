<?php
declare(strict_types=1);
ini_set('session.use_strict_mode','1');
session_set_cookie_params([
 'httponly'=>true,'samesite'=>'Strict',
 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'
]);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$db=new PDO('sqlite:'.dirname(__DIR__).'/storage/studio.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
$db->exec('PRAGMA busy_timeout=5000');
$db->exec("CREATE TABLE IF NOT EXISTS project_messages (
 id INTEGER PRIMARY KEY AUTOINCREMENT,
 order_id INTEGER NOT NULL,
 sender TEXT NOT NULL,
 message TEXT NOT NULL,
 created TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)");
$db->exec('CREATE INDEX IF NOT EXISTS idx_pm_order ON project_messages(order_id)');
$db->exec("CREATE TABLE IF NOT EXISTS project_progress (
 order_id INTEGER PRIMARY KEY,
 progress INTEGER NOT NULL DEFAULT 0
)");
$admin=!empty($_SESSION['admin']);
$uid=(int)($_SESSION['client_id']??0);
if(!$admin && !$uid){header('Location: /client.php');exit;}
if(empty($_SESSION['project_csrf'])) $_SESSION['project_csrf']=bin2hex(random_bytes(32));
function allowed($db,$id,$admin,$uid){
 if($admin){
  $q=$db->prepare('SELECT * FROM orders WHERE id=?');
  $q->execute([$id]);
 }else{
  $q=$db->prepare('SELECT o.* FROM orders o JOIN client_orders c ON c.order_id=o.id WHERE o.id=? AND c.client_id=?');
  $q->execute([$id,$uid]);
 }
 return $q->fetch();
}
$id=(int)($_GET['id']??0);
$order=$id?allowed($db,$id,$admin,$uid):null;
if($id && !$order){http_response_code(403);exit('Access denied');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['project_csrf'],(string)($_POST['csrf']??'')) || !$order){
  http_response_code(403);exit('Invalid request');
 }
 $action=(string)($_POST['action']??'');
 if($action==='message'){
  $msg=trim((string)($_POST['message']??''));
  if($msg!=='' && strlen($msg)<=5000){
   $q=$db->prepare('INSERT INTO project_messages(order_id,sender,message) VALUES(?,?,?)');
   $q->execute([$id,$admin?'Studio':'Client',$msg]);
  }
 }elseif($action==='progress' && $admin){
  $p=filter_var($_POST['progress']??null,FILTER_VALIDATE_INT);
  $status=(string)($_POST['status']??'');
  if($p!==false && $p!==null && $p>=0 && $p<=100 && in_array($status,['New','In progress','Completed'],true)){
   $db->beginTransaction();
   $q=$db->prepare('INSERT OR REPLACE INTO project_progress(order_id,progress) VALUES(?,?)');
   $q->execute([$id,$p]);
   $q=$db->prepare('UPDATE orders SET status=? WHERE id=?');
   $q->execute([$status,$id]);
   $db->commit();
  }
 }
 header('Location: /projects.php?id='.$id);exit;
}
if($admin){
 $q=$db->query('SELECT o.*,COALESCE(p.progress,0) AS progress FROM orders o LEFT JOIN project_progress p ON p.order_id=o.id ORDER BY o.id DESC');
}else{
 $q=$db->prepare('SELECT o.*,COALESCE(p.progress,0) AS progress FROM orders o JOIN client_orders c ON c.order_id=o.id LEFT JOIN project_progress p ON p.order_id=o.id WHERE c.client_id=? ORDER BY o.id DESC');
 $q->execute([$uid]);
}
$orders=$q->fetchAll();
$progress=0;$messages=[];
if($order){
 $q=$db->prepare('SELECT progress FROM project_progress WHERE order_id=?');
 $q->execute([$id]);$progress=(int)($q->fetchColumn()?:0);
 $q=$db->prepare('SELECT * FROM project_messages WHERE order_id=? ORDER BY id');
 $q->execute([$id]);$messages=$q->fetchAll();
}
function token(){echo '<input type="hidden" name="csrf" value="'.e($_SESSION['project_csrf']).'">';}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ATALOO Projects</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#080d0b;color:#effff5;font:16px Arial,sans-serif}
main,header{width:min(960px,94%);margin:auto}header{padding:20px 0;display:flex;gap:15px;align-items:center;flex-wrap:wrap}
a{color:#16e58a;text-decoration:none}h1,h2,h3{overflow-wrap:anywhere}p{color:#b6c8bd;line-height:1.6;overflow-wrap:anywhere;white-space:pre-wrap}
.panel{background:#101b15;border:1px solid #244333;border-radius:15px;padding:20px;margin:16px 0}
form{display:grid;gap:12px}input,select,textarea,button{font:inherit;border-radius:8px;padding:12px;width:100%}
input,select,textarea{background:#080d0b;color:white;border:1px solid #365442}
button{background:#16e58a;color:#06140b;border:0;font-weight:bold;cursor:pointer}
textarea{min-height:100px}.green{color:#16e58a}.bar{height:12px;background:#263b2f;border-radius:9px;overflow:hidden}.bar div{height:100%;background:#16e58a}
.msg{border-left:3px solid #16e58a;padding:10px 15px;margin:12px 0}.rtl{direction:rtl}
</style></head><body>
<header><a href="/">ATALOO DEV STUDIO</a>
<a href="<?= $admin?'/?admin=1':'/client.php' ?>" data-en="Back to dashboard" data-ps="بېرته پینل ته">Back to dashboard</a>
<button style="width:auto" type="button" onclick="lang()">پښتو / English</button></header>
<main>
<h1 data-en="Project Management" data-ps="د پروژو مدیریت">Project Management</h1>
<?php if(!$order): ?>
<?php if(!$orders): ?><p data-en="No projects yet." data-ps="تر اوسه پروژه نشته.">No projects yet.</p><?php endif; ?>
<?php foreach($orders as $o): ?>
<div class="panel">
<h2><a href="/projects.php?id=<?= (int)$o['id'] ?>">#<?=e($o['id'])?> — <?=e($o['service'])?></a></h2>
<p><?=e($o['name'])?> | <?=e($o['status'])?></p>
<div class="bar"><div style="width:<?=max(0,min(100,(int)$o['progress']))?>%"></div></div>
<p><?= (int)$o['progress'] ?>%</p>
<a href="/projects.php?id=<?=(int)$o['id']?>" data-en="Open project and messages" data-ps="پروژه او پیغامونه خلاص کړئ">Open project and messages</a>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="panel">
<h2>#<?=e($order['id'])?> — <?=e($order['service'])?></h2>
<p><?=e($order['name'])?> | <?=e($order['status'])?></p>
<p><?=e($order['details'])?></p>
<div class="bar"><div style="width:<?=max(0,min(100,$progress))?>%"></div></div>
<p><?=$progress?>%</p>
</div>
<?php if($admin): ?>
<div class="panel">
<h2 data-en="Update project" data-ps="پروژه تازه کړئ">Update project</h2>
<form method="post"><?php token(); ?>
<input type="hidden" name="action" value="progress">
<label data-en="Progress percentage" data-ps="د پرمختګ سلنه">Progress percentage</label>
<input type="number" name="progress" min="0" max="100" required value="<?=$progress?>">
<select name="status">
<?php foreach(['New','In progress','Completed'] as $s): ?>
<option <?=$s===$order['status']?'selected':''?>><?=e($s)?></option>
<?php endforeach; ?>
</select>
<button data-en="Save changes" data-ps="بدلونونه خوندي کړئ">Save changes</button>
</form></div>
<?php endif; ?>
<div class="panel">
<h2 data-en="Project messages" data-ps="د پروژې پیغامونه">Project messages</h2>
<?php foreach($messages as $m): ?>
<div class="msg"><strong class="green"><?=e($m['sender'])?></strong>
<p><?=e($m['message'])?></p><small><?=e($m['created'])?> UTC</small></div>
<?php endforeach; ?>
<form method="post"><?php token(); ?>
<input type="hidden" name="action" value="message">
<textarea name="message" required maxlength="5000" placeholder="Message"></textarea>
<button data-en="Send message" data-ps="پیغام ولېږئ">Send message</button>
</form></div>
<p><a href="/projects.php" data-en="All projects" data-ps="ټولې پروژې">All projects</a></p>
<?php endif; ?>
</main>
<script>
let ps=false;
function lang(){ps=!ps;document.documentElement.lang=ps?'ps':'en';
document.body.classList.toggle('rtl',ps);
document.querySelectorAll('[data-en]').forEach(e=>e.textContent=e.dataset[ps?'ps':'en']);}
</script></body></html>
