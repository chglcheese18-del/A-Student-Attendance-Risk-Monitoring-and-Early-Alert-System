<?php require 'includes/core.php'; require_login();
$scope=implode(',',scope_ids())?:'0';
if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check();
 $aid=(int)($_POST['aid']??0); $new=$_POST['st']??''; $note=trim($_POST['note']??'');
 $c=$pdo->prepare("SELECT a.id FROM alerts a JOIN students s ON s.id=a.student_id WHERE a.id=? AND s.section_id IN($scope)"); $c->execute([$aid]);
 if(!$c->fetchColumn()||!in_array($new,['Acknowledged','Resolved'],true)) flash('That alert could not be updated.');
 elseif($new==='Resolved'&&strlen($note)<5) flash('Describe the action taken (at least 5 characters) before resolving an alert.');
 else{ if($note!=='')$pdo->prepare('INSERT INTO alert_notes(alert_id,user_id,note) VALUES(?,?,?)')->execute([$aid,user()['id'],$note]);
  $pdo->prepare('UPDATE alerts SET status=? WHERE id=?')->execute([$new,$aid]); flash($new==='Resolved'?'Alert resolved.':'Alert acknowledged.'); }
 header('Location: alerts.php?f='.urlencode($_GET['f']??'active')); exit; }
$f=$_GET['f']??'active'; $w=$f==='resolved'?"a.status='Resolved'":($f==='all'?'1=1':"a.status<>'Resolved'");
$rows=$pdo->query("SELECT a.*,s.full_name,s.student_no,s.guardian_name,s.guardian_contact,sc.name section FROM alerts a JOIN students s ON s.id=a.student_id JOIN sections sc ON sc.id=s.section_id WHERE s.section_id IN($scope) AND $w ORDER BY a.status='Resolved',a.level='High',a.created_at DESC")->fetchAll();
page_start('Early alerts','alerts.php'); ?>
<div class="tabs"><?php foreach(['active'=>'Needs action','resolved'=>'Resolved','all'=>'All'] as $k=>$t) echo '<a href="?f='.$k.'"'.($f===$k?' class="on"':'').'>'.$t.'</a>'; ?></div>
<?php if(!$rows): ?><div class="empty"><h2>No alerts here</h2><p>Alerts appear automatically when a student reaches High or Critical risk.</p></div><?php endif;
foreach($rows as $a):
 $n=$pdo->prepare('SELECT n.*,u.full_name FROM alert_notes n LEFT JOIN users u ON u.id=n.user_id WHERE alert_id=? ORDER BY n.id DESC'); $n->execute([$a['id']]); $notes=$n->fetchAll(); ?>
<article class="alert <?=lv($a['level'])?>" id="a<?=$a['id']?>">
 <?=gauge($a['score'],$a['level'],64)?>
 <div class="ab"><h3><a href="student.php?id=<?=$a['student_id']?>"><?=e($a['full_name'])?></a> <?=rb($a['level'])?> <span class="st st-<?=strtolower($a['status'])?>"><?=e($a['status'])?></span></h3>
  <p class="mut"><?=e($a['section'])?>. <?=e($a['reason'])?>. Raised <?=e(date('M j, Y g:ia',strtotime($a['created_at'])))?>.</p>
  <p class="sm">Guardian: <?=e($a['guardian_name']?:'not recorded')?> <span class="mono"><?=e($a['guardian_contact'])?></span></p>
  <?php if($notes): ?><details><summary><?=count($notes)?> action note<?=count($notes)>1?'s':''?></summary><?php foreach($notes as $x) echo '<p class="note"><b>'.e($x['full_name']?:'Former user').'</b> on '.e(date('M j, g:ia',strtotime($x['created_at']))).'<br>'.nl2br(e($x['note'])).'</p>'; ?></details><?php endif; ?>
  <?php if($a['status']!=='Resolved'): ?>
  <form method="post" action="?f=<?=e($f)?>" data-load><?=csrf_field()?><input type="hidden" name="aid" value="<?=$a['id']?>">
   <label class="sr" for="n<?=$a['id']?>">Action taken</label><textarea id="n<?=$a['id']?>" name="note" rows="2" placeholder="What action did you take? Example: called the guardian and set a meeting."></textarea>
   <div class="acts"><?php if($a['status']==='Open'): ?><button class="btn ghost" name="st" value="Acknowledged">Acknowledge alert</button><?php endif; ?><button class="btn" name="st" value="Resolved">Resolve alert</button></div></form>
  <?php endif; ?></div></article>
<?php endforeach; page_end();
