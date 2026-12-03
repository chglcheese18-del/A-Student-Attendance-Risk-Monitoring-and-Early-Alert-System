<?php require 'includes/core.php';
if(user()){header('Location: dashboard.php');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 if(($_SESSION['lock']??0)>time()) $err='Too many failed attempts. Wait 30 seconds and try again.';
 else{
  $s=$pdo->prepare('SELECT * FROM users WHERE username=? AND is_active=1'); $s->execute([trim($_POST['username']??'')]); $u=$s->fetch();
  if($u&&password_verify($_POST['password']??'',$u['password_hash'])){
   session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['full_name'],'role'=>$u['role']]; $_SESSION['tries']=0;
   header('Location: dashboard.php'); exit;
  }
  $_SESSION['tries']=($_SESSION['tries']??0)+1;
  if($_SESSION['tries']>=5){$_SESSION['lock']=time()+30;$_SESSION['tries']=0;}
  $err='Username or password is incorrect.';
 }
}
page_start('Log in','',false); ?>
<div class="login">
 <section class="login-art"><div>
  <h2>Catch absences before they add up.</h2>
  <p>Mark attendance in one tap, see which students are slipping, and act while it still helps.</p>
  <div class="band demo" aria-hidden="true"><i class="lv-low" style="flex:10"></i><i class="lv-moderate" style="flex:4"></i><i class="lv-high" style="flex:3"></i><i class="lv-critical" style="flex:2"></i></div>
 </div></section>
 <section class="login-form">
  <form method="post" data-load><?=csrf_field()?>
   <h1>Log in</h1>
   <?php if($err): ?><p class="msg err" role="alert"><?=e($err)?></p><?php endif; ?>
   <label for="u">Username</label><input id="u" name="username" autocomplete="username" required autofocus>
   <label for="p">Password</label><input id="p" type="password" name="password" autocomplete="current-password" required>
   <button class="btn" type="submit">Log in</button>
  </form>
 </section>
</div>
<?php page_end();
