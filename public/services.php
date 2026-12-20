<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
$plans=[
 ['Website Development','ویب‌سایټ جوړول','Business websites, landing pages and online stores.'],
 ['Game Development','لوبې جوړول','Android games, interactive games and custom game systems.'],
 ['App Development','اپلیکیشن جوړول','Android applications and custom mobile tools.'],
 ['Custom Software','ځانګړی سافټویر','Software built around your requirements.'],
 ['Backend Development','بک‌اینډ جوړول','Databases, APIs and server-side systems.'],
 ['UI/UX Design','د انټرېفېس ډیزاین','Responsive interfaces and user experience design.']
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Services & Pricing | ATALOO DEV STUDIO</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#080d0b;color:#effff5;font:16px Arial,sans-serif}
header,main,footer{width:min(1100px,92%);margin:auto}
header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:20px 0;flex-wrap:wrap}
a{color:#16e58a;text-decoration:none}
button,.btn{display:inline-block;border:0;border-radius:10px;padding:12px 18px;background:#16e58a;color:#06140b;font:inherit;font-weight:bold;cursor:pointer}
h1{font-size:clamp(34px,6vw,64px);margin:20px 0}
h2{font-size:24px}
p{line-height:1.7;color:#b3c6ba}
.hero{padding:38px 0}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(270px,100%),1fr));gap:18px}
.card{background:linear-gradient(145deg,#14271c,#0c1510);border:1px solid #284a36;border-radius:16px;padding:24px}
.price{color:#16e58a;font-weight:bold}
footer{padding:30px 0}
.rtl{direction:rtl}
</style>
</head>
<body>
<header>
<a href="/">ATALOO DEV STUDIO</a>
<button type="button" onclick="toggleLang()">پښتو / English</button>
</header>
<main>
<div class="hero">
<h1 data-en="Services & Pricing" data-ps="خدمتونه او بیې">Services &amp; Pricing</h1>
<p data-en="Professional digital solutions. Request a custom quote in USD or AFN."
data-ps="مسلکي ډیجیټل خدمتونه. په ډالرو یا افغانیو ځانګړې بیه وغواړئ.">Professional digital solutions. Request a custom quote in USD or AFN.</p>
</div>
<div class="grid">
<?php foreach($plans as $p): ?>
<article class="card">
<h2 data-en="<?=htmlspecialchars($p[0])?>" data-ps="<?=htmlspecialchars($p[1])?>"><?=htmlspecialchars($p[0])?></h2>
<p><?=htmlspecialchars($p[2])?></p>
<p class="price" data-en="Custom quote — USD / AFN" data-ps="ځانګړې بیه — ډالر / افغانۍ">Custom quote — USD / AFN</p>
<a class="btn" href="/client.php" data-en="Request service" data-ps="خدمت وغواړئ">Request service</a>
</article>
<?php endforeach; ?>
</div>
</main>
<footer><a href="/">Back to website</a></footer>
<script>
let ps=false;
function toggleLang(){
 ps=!ps;
 document.documentElement.lang=ps?'ps':'en';
 document.body.classList.toggle('rtl',ps);
 document.querySelectorAll('[data-en]').forEach(e=>e.textContent=e.dataset[ps?'ps':'en']);
}
</script>
</body>
</html>
