<?php
declare(strict_types=1);

ini_set('session.use_strict_mode','1');
session_set_cookie_params([
 'httponly'=>true,
 'samesite'=>'Strict',
 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$dir=dirname(__DIR__).'/storage';
$db=new PDO('sqlite:'.$dir.'/studio.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
$db->exec('PRAGMA busy_timeout=5000');

function h($s):string {
 return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}

if(empty($_SESSION['csrf'])){
 $_SESSION['csrf']=bin2hex(random_bytes(32));
}

$services=[
 'Website Development'=>['ویب‌سایټ جوړول','WEB'],
 'Game Development'=>['لوبې جوړول','GAME'],
 'App Development'=>['اپلیکیشن جوړول','APP'],
 'Custom Software'=>['ځانګړی سافټویر','SOFT'],
 'Backend Development'=>['بک‌اینډ جوړول','API'],
 'UI/UX Design'=>['د انټرېفېس ډیزاین','UI']
];

$admin=isset($_GET['admin']);
$msg='';

if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){
  http_response_code(403);
  exit('Invalid request');
 }

 if($admin){
  if(isset($_POST['logout'])){
   unset($_SESSION['admin']);
   session_regenerate_id(true);
   header('Location: /?admin=1');
   exit;
  }

  if(isset($_POST['password'])){
   $attempts=(int)($_SESSION['attempts']??0);
   $until=(int)($_SESSION['locked_until']??0);

   if(time()<$until){
    $msg='Please wait before trying again.';
   }else{
    $hash=trim((string)file_get_contents($dir.'/admin.hash'));
    if(password_verify((string)$_POST['password'],$hash)){
     session_regenerate_id(true);
     $_SESSION['admin']=true;
     $_SESSION['attempts']=0;
     header('Location: /?admin=1');
     exit;
    }
    $attempts++;
    $_SESSION['attempts']=$attempts;
    if($attempts>=5){
     $_SESSION['locked_until']=time()+60;
     $_SESSION['attempts']=0;
    }
    $msg='Incorrect password.';
   }
  }

  if(!empty($_SESSION['admin']) && isset($_POST['order_id'])){
   $status=(string)($_POST['status']??'');
   if(in_array($status,['New','In progress','Completed'],true)){
    $q=$db->prepare('UPDATE orders SET status=? WHERE id=?');
    $q->execute([$status,(int)$_POST['order_id']]);
    header('Location: /?admin=1');
    exit;
   }
  }
 }else{
  $name=trim((string)($_POST['name']??''));
  $email=trim((string)($_POST['email']??''));
  $service=(string)($_POST['service']??'');
  $details=trim((string)($_POST['details']??''));

  if($name==='' || strlen($name)>200 ||
     !filter_var($email,FILTER_VALIDATE_EMAIL) ||
     strlen($email)>254 || !isset($services[$service]) ||
     $details==='' || strlen($details)>10000){
   $msg='Please check your information.';
  }else{
   $q=$db->prepare(
    'INSERT INTO orders(name,email,service,details) VALUES(?,?,?,?)'
   );
   $q->execute([$name,$email,$service,$details]);
   $_SESSION['flash']='Request saved. Reference #'.$db->lastInsertId();
   header('Location: /#contact');
   exit;
  }
 }
}

if(isset($_SESSION['flash'])){
 $msg=$_SESSION['flash'];
 unset($_SESSION['flash']);
}

function csrf():void {
 echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta name="description" content="ATALOO DEV STUDIO (HK ATALOO، اتلوو) — Website design, Android apps and game development. Request a quote in USD or AFN.">
<meta property="og:site_name" content="ATALOO DEV STUDIO">
<meta property="og:title" content="ATALOO DEV STUDIO | HK ATALOO">
<meta property="og:description" content="Websites, mobile apps and games. Request a custom quote in USD or AFN.">
<!-- ATALOO SEO -->

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#080d0b">
<title>ATALOO DEV STUDIO</title>
<style>
*{box-sizing:border-box}
:root{
 --bg:#080d0b;--panel:#101b15;--green:#16e58a;
 --text:#effff5;--muted:#a0b3a8;--border:#244333
}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--text);font-family:Arial,sans-serif}
a{color:inherit;text-decoration:none}
button,input,select,textarea{font:inherit}
button,.btn{cursor:pointer;border:1px solid var(--border);border-radius:10px;padding:13px 18px;background:var(--panel);color:white}
.primary{background:var(--green);color:#041109;font-weight:bold;border:0}
.wrap{width:min(1160px,92%);margin:auto}
header{position:sticky;top:0;z-index:20;background:#080d0bf5;border-bottom:1px solid var(--border)}
.nav{min-height:72px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.logo{font-weight:900;font-size:21px;letter-spacing:-1px}
.green,.tag{color:var(--green)}
small{display:block;font-size:9px;letter-spacing:3px;color:var(--muted);margin-top:5px}
nav{display:flex;gap:18px;align-items:center;font-size:14px}
nav a:hover{color:var(--green)}
.menu{display:none}
section{padding:75px 0;scroll-margin-top:75px}
.hero{padding:100px 0;background:radial-gradient(ellipse at 80% 30%,#123d28,transparent 60%)}
.split{display:grid;grid-template-columns:1.1fr 1fr;align-items:center;gap:35px}
h1{font-size:clamp(40px,7vw,78px);line-height:1.08;letter-spacing:-2px;margin:20px 0}
h2{font-size:clamp(27px,4vw,42px);margin:10px 0 20px}
h3{margin:10px 0}
p{color:var(--muted);line-height:1.8}
.tag{font-size:12px;letter-spacing:2px}
.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:25px}
.panel,.card{padding:25px;border:1px solid var(--border);border-radius:16px;background:linear-gradient(145deg,#14221a,#0c130f)}
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
.card{transition:.2s}
.card:hover{border-color:var(--green);transform:translateY(-3px)}
.alt{background:#0c130f}
.head{text-align:center;margin-bottom:32px}
.symbol{color:var(--green);font-weight:bold;letter-spacing:2px}
.code{font-family:monospace;line-height:2;overflow-wrap:anywhere}
form{display:grid;gap:12px}
input,select,textarea{width:100%;padding:13px;background:var(--bg);color:white;border:1px solid var(--border);border-radius:8px}
textarea{min-height:120px;resize:vertical}
.notice{padding:15px;border:1px solid var(--green);border-radius:9px;margin-bottom:15px}
footer{padding:28px 0;border-top:1px solid var(--border)}
footer .wrap{display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px}
.rtl{direction:rtl}
.rtl .code{direction:ltr;text-align:left}
@media(max-width:950px){
 .menu{display:inline-block}
 nav{display:none;position:absolute;top:72px;left:0;right:0;background:var(--panel);padding:20px;flex-direction:column}
 nav.open{display:flex}
 .split{grid-template-columns:1fr}
 .grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:560px){
 .grid{grid-template-columns:1fr}
 .logo{font-size:15px}
 .nav{gap:5px}
 .nav button{padding:9px}
 section{padding:50px 0}
 .hero{padding:65px 0}
 .actions .btn{width:100%;text-align:center}
}
</style>
</head>
<body>
<header>
<div class="wrap nav">
<a class="logo" href="/">ATALOO <span class="green">DEV STUDIO</span>
<small>DIGITAL INNOVATION</small></a>

<?php if(!$admin): ?>
<nav id="nav">
<a href="/client.php" data-en="Client Portal" data-ps="د مشتریانو پینل">Client Portal</a>
<a href="#home" data-en="Home" data-ps="کور">Home</a>
<a href="#services" data-en="Services" data-ps="خدمتونه">Services</a>
<a href="#about" data-en="About" data-ps="زموږ په اړه">About</a>
<a href="#projects" data-en="Projects" data-ps="پروژې">Projects</a>
<a href="/services.php" data-en="Service Catalog" data-ps="د خدمتونو لېست">Service Catalog</a>
<a href="#pricing" data-en="Pricing" data-ps="بیې">Pricing</a>
<a href="#contact" data-en="Contact" data-ps="اړیکه">Contact</a>
</nav>
<div>
<button id="lang" onclick="language()">پښتو</button>
<button class="menu" onclick="document.getElementById('nav').classList.toggle('open')">☰</button>
</div>
<?php endif; ?>
</div>
</header>

<?php if($admin): ?>
<section>
<div class="wrap">
<h2>Admin Dashboard</h2>

<?php if($msg): ?>
<div class="notice"><?=h($msg)?></div>
<?php endif; ?>

<?php if(empty($_SESSION['admin'])): ?>
<form method="post" class="panel">
<?php csrf(); ?>
<label>Admin password</label>
<input type="password" name="password" required autocomplete="current-password">
<button class="primary">Login</button>
</form>

<?php else:
$total=(int)$db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$new=(int)$db->query("SELECT COUNT(*) FROM orders WHERE status='New'")->fetchColumn();
$done=(int)$db->query("SELECT COUNT(*) FROM orders WHERE status='Completed'")->fetchColumn();
?>
<div class="grid">
<div class="card">Total orders<h2 class="green"><?=$total?></h2></div>
<div class="card">New orders<h2 class="green"><?=$new?></h2></div>
<div class="card">Completed<h2 class="green"><?=$done?></h2></div>
</div>

<form method="post" style="margin:20px 0">
<?php csrf(); ?>
<button name="logout" value="1">Logout</button>
</form>

<p><a class="btn primary" href="/projects.php">Project Management / Messages</a></p><h2>Customer Requests</h2>

<?php foreach($db->query('SELECT * FROM orders ORDER BY id DESC') as $o): ?>
<div class="panel" style="margin:15px 0">
<h3>Order #<?=h($o['id'])?></h3>
<p><?=h($o['name'])?> — <?=h($o['email'])?></p>
<p><?=h($o['service'])?></p>
<p style="white-space:pre-wrap"><?=h($o['details'])?></p>
<p><?=h($o['created'])?> UTC</p>
<form method="post">
<?php csrf(); ?>
<input type="hidden" name="order_id" value="<?=h($o['id'])?>">
<select name="status">
<?php foreach(['New','In progress','Completed'] as $s): ?>
<option <?=$s===$o['status']?'selected':''?>><?=h($s)?></option>
<?php endforeach; ?>
</select>
<button class="primary">Update Status</button>
</form>
</div>
<?php endforeach; ?>
<?php endif; ?>

<p><a class="green" href="/">Back to website</a></p>
</div>
</section>

<?php else: ?>

<section class="hero" id="home">
<div class="wrap split">
<div>
<div class="tag" data-en="DIGITAL INNOVATION" data-ps="ډیجیټل نوښت">DIGITAL INNOVATION</div>
<h1 data-en="BUILD YOUR DIGITAL FUTURE." data-ps="خپل ډیجیټل راتلونکی جوړ کړئ.">BUILD YOUR DIGITAL FUTURE.</h1>
<p data-en="Professional websites, mobile applications, games and custom software."
 data-ps="مسلکي ویب‌سایټونه، موبایل اپلیکیشنونه، لوبې او ځانګړي سافټویرونه.">Professional websites, mobile applications, games and custom software.</p>
<div class="actions">
<a class="btn primary" href="#services" data-en="Explore Services" data-ps="خدمتونه وګورئ">Explore Services</a>
<a class="btn" href="#contact" data-en="Start a Project" data-ps="پروژه پیل کړئ">Start a Project</a>
</div>
</div>
<div class="panel code">
<div class="green">ATALOO / STUDIO</div>
<hr style="border:1px solid #244333">
<span class="green">const</span> studio = {<br>
&nbsp; name: "ATALOO DEV",<br>
&nbsp; web: true,<br>
&nbsp; games: true,<br>
&nbsp; apps: true,<br>
&nbsp; future: "Unlimited"<br>
};
</div>
</div>
</section>

<section class="alt" id="services">
<div class="wrap">
<div class="head">
<h2 data-en="Our Services" data-ps="زموږ خدمتونه">Our Services</h2>
</div>
<div class="grid">
<?php foreach($services as $en=>$v): ?>
<div class="card">
<div class="symbol"><?=h($v[1])?></div>
<h3 data-en="<?=h($en)?>" data-ps="<?=h($v[0])?>"><?=h($en)?></h3>
<a class="green" href="#contact" data-service="<?=h($en)?>"
 data-en="Request Service" data-ps="د خدمت غوښتنه">Request Service</a>
</div>
<?php endforeach; ?>
</div>
</div>
</section>

<section id="about">
<div class="wrap split">
<div class="panel head">
<h2>ATALOO <span class="green">DEV STUDIO</span></h2>
<p>CREATE · DEVELOP · INNOVATE</p>
</div>
<div>
<h2 data-en="About Us" data-ps="زموږ په اړه">About Us</h2>
<p data-en="We turn customer ideas into useful digital products."
 data-ps="موږ د مشتریانو نظریې په ګټورو ډیجیټل محصولاتو بدلوو.">We turn customer ideas into useful digital products.</p>
</div>
</div>
</section>

<section class="alt" id="projects">
<div class="wrap">
<div class="head">
<h2 data-en="Project Categories" data-ps="د پروژو ډولونه">Project Categories</h2>
</div>
<div class="grid">
<div class="card"><div class="symbol">01</div>
<h3 data-en="Business Websites" data-ps="سوداګریز ویب‌سایټونه">Business Websites</h3></div>
<div class="card"><div class="symbol">02</div>
<h3 data-en="Mobile Games" data-ps="موبایل لوبې">Mobile Games</h3></div>
<div class="card"><div class="symbol">03</div>
<h3 data-en="Android Apps" data-ps="انډرایډ اپلیکیشنونه">Android Apps</h3></div>
</div>
</div>
</section>

<section id="pricing">
<div class="wrap">
<div class="head">
<h2 data-en="Pricing" data-ps="بیې">Pricing</h2>
<p data-en="Custom quotations in USD and AFN."
 data-ps="ځانګړې بیې په ډالرو او افغانیو.">Custom quotations in USD and AFN.</p>
</div>
<div class="grid">
<?php foreach([
 ['Basic Website','بنسټیز ویب‌سایټ'],
 ['Professional Website','مسلکي ویب‌سایټ'],
 ['Game Development','لوبې جوړول']
] as $plan): ?>
<div class="card">
<h3 data-en="<?=h($plan[0])?>" data-ps="<?=h($plan[1])?>"><?=h($plan[0])?></h3>
<h2 class="green" data-en="Custom Quote" data-ps="ځانګړې بیه">Custom Quote</h2>
<p>USD / AFN</p>
<a href="#contact" class="btn primary" data-en="Get a Quote" data-ps="بیه وغواړئ">Get a Quote</a>
</div>
<?php endforeach; ?>
</div>
</div>
</section>

<section class="alt" id="contact">
<div class="wrap split">
<div>
<h2 data-en="Start Your Project" data-ps="خپله پروژه پیل کړئ">Start Your Project</h2>
<p data-en="Send your project requirements to our studio."
 data-ps="د خپلې پروژې معلومات زموږ سټوډیو ته راولېږئ.">Send your project requirements to our studio.</p>
</div>
<div class="panel">
<?php if($msg): ?><div class="notice"><?=h($msg)?></div><?php endif; ?>
<form method="post" action="/#contact">
<?php csrf(); ?>
<label data-en="Your Name" data-ps="ستاسو نوم">Your Name</label>
<input name="name" required maxlength="200" autocomplete="name">
<label>Email</label>
<input name="email" type="email" required maxlength="254" autocomplete="email">
<label data-en="Select Service" data-ps="خدمت وټاکئ">Select Service</label>
<select name="service" id="service" required>
<option value="" data-en="Select Service" data-ps="خدمت وټاکئ">Select Service</option>
<?php foreach($services as $en=>$v): ?>
<option value="<?=h($en)?>" data-en="<?=h($en)?>" data-ps="<?=h($v[0])?>"><?=h($en)?></option>
<?php endforeach; ?>
</select>
<label data-en="Project Details" data-ps="د پروژې معلومات">Project Details</label>
<textarea name="details" required maxlength="10000"></textarea>
<button class="primary" data-en="Submit Request" data-ps="فرمایش ولېږئ">Submit Request</button>
</form>
</div>
</div>
</section>

<?php endif; ?>

<footer>
<div class="wrap">
<span>© 2026 ATALOO DEV STUDIO</span>
<a class="green" href="/?admin=1">Admin Panel</a>
</div>
</footer>

<script>
let ps=false;
function language(){
 ps=!ps;
 document.documentElement.lang=ps?'ps':'en';
 document.body.classList.toggle('rtl',ps);
 document.getElementById('lang').textContent=ps?'English':'پښتو';
 document.querySelectorAll('[data-en]').forEach(e=>{
  e.textContent=e.dataset[ps?'ps':'en'];
 });
}
document.querySelectorAll('nav a').forEach(a=>{
 a.addEventListener('click',()=>document.getElementById('nav').classList.remove('open'));
});
document.querySelectorAll('[data-service]').forEach(a=>{
 a.addEventListener('click',()=>{
  document.getElementById('service').value=a.dataset.service;
 });
});
</script>
</body>
</html>
