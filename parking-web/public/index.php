<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/csrf.php';
require_once __DIR__ . '/../app/user_auth.php';
require_once __DIR__ . '/../app/auth.php';         // for admin session check
require_once __DIR__ . '/../app/manager_auth.php'; // for manager session check

$csrf = csrf_token();

$adminLogged   = function_exists('admin_logged_in') && admin_logged_in();
$managerLogged = function_exists('manager_logged_in') && manager_logged_in();
$userLogged    = user_logged_in();

$adminUrl   = APP_URL . '/admin/login.php';
$managerUrl = APP_URL . '/manager/login.php';
$userHome   = APP_URL . '/user/home.php';
$userLogin  = APP_URL . '/user/login.php';
$userReg    = APP_URL . '/user/register.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Smart Parking • Welcome</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg-dark:#0b1220; --bg-hero:#0c1325;
  --accent-light:#00e5ff; --accent-dark:#008cff;
  --text-light:#c0e7ff; --text-muted:#8ba1b8;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{
  font-family:'Inter',sans-serif;
  background:var(--bg-dark);
  color:var(--text-light);
  overflow-x:hidden;
}
.container{max-width:1200px;margin:0 auto;padding:20px;}
.hero{
  position:relative;
  background:var(--bg-hero);
  border-radius:18px;
  overflow:hidden;
  margin-top:40px;
  box-shadow:0 20px 50px rgba(0,0,0,.5);
  animation:fadeIn 1.2s ease-out;
}
/* particles background */
.hero::before{
  content:'';position:absolute;top:0;left:0;width:100%;height:100%;
  background:radial-gradient(circle at 20% 30%,rgba(0,229,255,.05) 0%,transparent 70%),
             radial-gradient(circle at 80% 70%,rgba(0,140,255,.05) 0%,transparent 70%);
  animation:moveBg 12s infinite alternate ease-in-out;z-index:0;
}
@keyframes moveBg{
  0%{background-position:20% 30%,80% 70%;}
  100%{background-position:40% 50%,60% 50%;}
}

/* ---------- IMAGE SLIDER ---------- */
.slider{position:relative;width:100%;height:320px;overflow:hidden;z-index:1;}
.slider img{
  width:100%;height:320px;object-fit:cover;
  filter:brightness(1.15);
  display:none;border-radius:12px;
}
.slider img.active{display:block;animation:fade 1s;}
@keyframes fade{from{opacity:0.4;}to{opacity:1;}}

.slider .prev,.slider .next{
  cursor:pointer;position:absolute;top:50%;transform:translateY(-50%);
  padding:10px;border-radius:50%;background:rgba(0,0,0,0.5);
  color:#fff;font-size:20px;font-weight:bold;transition:.3s;
}
.slider .prev{left:10px;} .slider .next{right:10px;}
.slider .prev:hover,.slider .next:hover{background:var(--accent-dark);}

.dots{position:absolute;bottom:12px;left:50%;transform:translateX(-50%);display:flex;gap:8px;}
.dots span{
  width:12px;height:12px;border-radius:50%;
  background:rgba(255,255,255,0.5);cursor:pointer;transition:.3s;
}
.dots span.active{background:var(--accent-light);box-shadow:0 0 6px var(--accent-light);}

/* ---------- Rest theme same ---------- */
.grid{display:grid;grid-template-columns:repeat(12,1fr);gap:16px;margin-top:30px;z-index:1;position:relative;}
.col-6{grid-column:span 6;} .col-4{grid-column:span 4;} .col-8{grid-column:span 8;}
@media(max-width:900px){.col-6,.col-4,.col-8{grid-column:span 12;}}
.card{
  background:rgba(255,255,255,0.05);
  backdrop-filter:blur(18px);
  border-radius:18px;
  padding:24px;
  border:1px solid rgba(148,163,184,0.14);
  position:relative;
  animation:cardFade .8s ease forwards;
  opacity:0;
}
.card:nth-child(1){animation-delay:.2s;}
.card:nth-child(2){animation-delay:.4s;}
.card:nth-child(3){animation-delay:.6s;}
.card:nth-child(4){animation-delay:.8s;}
@keyframes cardFade{to{opacity:1;transform:translateY(0);}}
.pill{display:inline-block;padding:6px 12px;border-radius:999px;
  background:var(--accent-dark);color:#fff;font-size:.9rem;font-weight:600;margin-bottom:12px;}
h1,h2{color:#fff;margin:10px 0 6px;text-shadow:0 0 8px rgba(0,229,255,.4);}
p.muted{color:var(--text-muted);}
.link-btn{
  display:inline-block;padding:12px 20px;border-radius:12px;
  background:var(--accent-light);color:var(--bg-dark);
  text-decoration:none;font-weight:600;
  transition:background .3s,transform .25s,box-shadow .3s;
  border:none;margin:6px 6px 0 0;cursor:pointer;
  box-shadow:0 0 12px rgba(0,229,255,.3);
}
.link-btn:hover{
  background:var(--accent-dark);
  transform:translateY(-3px) scale(1.02);
  box-shadow:0 0 18px rgba(0,229,255,.6);
}
.input{margin-bottom:16px;}
.input label{display:block;margin-bottom:6px;color:var(--text-light);}
.input input{
  width:100%;padding:10px 12px;border:none;border-radius:8px;
  background:rgba(255,255,255,0.08);color:#fff;font-size:1rem;
}
.input input::placeholder{color:var(--text-muted);}
.btn{
  padding:12px 24px;border:none;border-radius:10px;
  background:var(--accent-light);color:var(--bg-dark);
  font-weight:600;font-size:1rem;cursor:pointer;
  transition:background .3s,transform .25s,box-shadow .3s;
  box-shadow:0 0 12px rgba(0,229,255,.3);
}
.btn:hover{
  background:var(--accent-dark);
  transform:translateY(-2px);
  box-shadow:0 0 18px rgba(0,229,255,.6);
}
@keyframes fadeIn{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
</style>
</head>
<body>
<div class="container hero">
  
  <!-- ✅ Image Slider -->
  <div class="slider">
    <img src="<?= '../assets/css/img10.jpg' ?>" class="active" alt="Parking Slide 1">
    <img src="<?= '../assets/css/img7.jpg' ?>" alt="Parking Slide 2">
    <img src="<?= '../assets/css/img8.jpg' ?>" alt="Parking Slide 3">
    <img src="<?= '../assets/css/img9.jpg' ?>" alt="Parking Slide 4">

    <a class="prev">&#10094;</a>
    <a class="next">&#10095;</a>
    <div class="dots"></div>
  </div>

  <div class="grid">
    <div class="col-8">
      <div class="card">
        <span class="pill">ParkExpert</span>
        <h1>Park smarter. Manage faster.</h1>
        <p class="muted">Unified system for Users, Managers & Admins with live bookings, OTP verification, and seamless payments.</p>
        <div style="margin-top:20px;">
          <a class="link-btn" href="<?= e($adminUrl) ?>">Admin Panel</a>
          <a class="link-btn" href="<?= e($managerUrl) ?>">Manager Panel</a>
          <a class="link-btn" href="<?= e($userHome) ?>">User Dashboard</a>
        </div>
        <?php if ($adminLogged || $managerLogged || $userLogged): ?>
          <div class="muted" style="margin-top:16px;">
            <?php if ($adminLogged): ?>Admin session active. <a href="<?= e(APP_URL . '/public/admin/dashboard.php') ?>">Go to Admin Dashboard</a>.<?php endif; ?>
            <?php if ($managerLogged): ?>Manager session active. <a href="<?= e(APP_URL . '/public/manager/bookings.php') ?>">Go to Manager Panel</a>.<?php endif; ?>
            <?php if ($userLogged): ?>User session active. <a href="<?= e($userHome) ?>">Go to User Home</a>.<?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-4">
      <div class="card">
        <h2>Quick Login</h2>
        <p class="muted">User login directly from here.</p>
        <form method="post" action="<?= e(APP_URL . '/public/user/login.php') ?>" autocomplete="off" novalidate>
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <div class="input"><label>Email</label><input type="email" name="Email" placeholder="user@example.com" required></div>
          <div class="input"><label>Password</label><input type="password" name="Password" placeholder="••••••••" required></div>
          <button class="btn" type="submit">Login</button>
        </form>
        <div class="muted" style="margin-top:12px;">New user?
          <a class="link-btn" href="<?= e($userReg) ?>" style="padding:6px 12px;background:transparent;border:1px solid var(--accent-light);color:var(--accent-light);">Register</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// ✅ Slider functionality with auto-change every 5s
let slideIndex = 0;
const slides = document.querySelectorAll('.slider img');
const dotsContainer = document.querySelector('.dots');

// dots setup
slides.forEach((_, i)=>{
  let dot = document.createElement('span');
  if(i===0) dot.classList.add('active');
  dot.addEventListener('click', ()=>showSlide(i));
  dotsContainer.appendChild(dot);
});
const dots = document.querySelectorAll('.dots span');

function showSlide(n){
  slides.forEach(s=>s.classList.remove('active'));
  dots.forEach(d=>d.classList.remove('active'));
  slideIndex = (n+slides.length)%slides.length;
  slides[slideIndex].classList.add('active');
  dots[slideIndex].classList.add('active');
}
document.querySelector('.prev').onclick=()=>showSlide(slideIndex-1);
document.querySelector('.next').onclick=()=>showSlide(slideIndex+1);

// auto every 5 seconds
setInterval(()=>showSlide(slideIndex+1),5000);
</script>

</body>
</html>
