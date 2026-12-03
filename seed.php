<?php
// Creates demo accounts and 4 weeks of sample attendance the first time the system runs.
function seed_demo(){ global $pdo; mt_srand(2026);
 $h=fn($p)=>password_hash($p,PASSWORD_DEFAULT);
 $u=$pdo->prepare('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)');
 $u->execute(['System Administrator','admin',$h('admin123'),'admin']);
 $u->execute(['Ms. Elena Cruz','teacher',$h('teacher123'),'teacher']); $t1=(int)$pdo->lastInsertId();
 $u->execute(['Mr. Paolo Reyes','teacher2',$h('teacher123'),'teacher']); $t2=(int)$pdo->lastInsertId();
 $sc=$pdo->prepare('INSERT INTO sections(name,teacher_id) VALUES(?,?)'); $sec=[];
 foreach([['BSIT 4-A',$t1],['BSIT 3-B',$t1],['BSCS 2-A',$t2]] as $x){ $sc->execute($x); $sec[]=(int)$pdo->lastInsertId(); }
 // name, section index, absent chance, late chance, forced recent absences
 $S=[['Aira Mae Santos',0,.02,.05,0],['Bryan Dela Cruz',0,.08,.10,0],['Carla Mendoza',0,.20,.15,4],['Dennis Villanueva',0,.04,.20,0],['Elaine Ramos',0,.10,.08,0],['Francis Navarro',0,.40,.10,6],
  ['Grace Aquino',1,.03,.03,0],['Harold Bautista',1,.18,.25,0],['Irene Castillo',1,.06,.06,0],['Jericho Flores',1,.25,.20,3],['Kristine Garcia',1,.10,.12,0],['Lance Domingo',1,.02,.02,0],
  ['Mika Lopez',2,.05,.10,0],['Nathan Soriano',2,.22,.15,0],['Olivia Pascual',2,.12,.25,0],['Paolo Rivera',2,.07,.05,0],['Queenie Torres',2,.30,.12,5],['Rafael Mercado',2,.03,.08,0]];
 $ins=$pdo->prepare('INSERT INTO students(student_no,full_name,section_id,guardian_name,guardian_contact) VALUES(?,?,?,?,?)');
 $att=$pdo->prepare('INSERT INTO attendance(student_id,att_date,status,marked_by) VALUES(?,?,?,?)');
 $days=[]; for($i=1;$i<=29;$i++){ $t=strtotime("-$i day"); if(date('N',$t)<6)$days[]=date('Y-m-d',$t); }   // newest first
 foreach($S as $n=>[$name,$si,$pa,$pl,$streak]){
  $ins->execute([sprintf('2024-%04d',$n+1),$name,$sec[$si],'Parent of '.explode(' ',$name)[0],'09'.mt_rand(100000000,999999999)]);
  $sid=(int)$pdo->lastInsertId();
  foreach($days as $i=>$d){ $r=mt_rand()/mt_getrandmax();
   $st=$i<$streak?'Absent':($r<$pa?'Absent':($r<$pa+$pl?'Late':($r<$pa+$pl+.03?'Excused':'Present')));
   $att->execute([$sid,$d,$st,$si==2?$t2:$t1]); }
 }
 refresh_alerts($pdo->query('SELECT id FROM students')->fetchAll(PDO::FETCH_COLUMN));
}
