<?php
require_once 'includes/bootstrap.php';
$page=$_GET['page']??(user()?'dashboard':'login');
if($page==='logout'){session_destroy();go('login');}
$errors=[];
function post_only(){if($_SERVER['REQUEST_METHOD']!=='POST')exit('Méthode invalide.');csrf_check();}
function valid_grade($n){return is_numeric($n)&&$n>=0&&$n<=20;}
function my_modules($pdo,$teacher){$s=$pdo->prepare('SELECT id_module,intitule FROM modules WHERE id_enseignant=?');$s->execute([$teacher]);return $s->fetchAll();}
if($page==='login'&&$_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$email=trim($_POST['email']??'');$pw=$_POST['password']??'';
 $s=$pdo->prepare('SELECT * FROM users WHERE email=?');$s->execute([$email]);$u=$s->fetch();
 if($u&&password_verify($pw,$u['mot_de_passe'])){session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id_user'],'nom'=>$u['nom'],'prenom'=>$u['prenom'],'email'=>$u['email'],'role'=>$u['role']];go('dashboard');}
 $errors[]='Identifiants incorrects.';
}
if($page==='dashboard')login_required();
if(in_array($page,['users','modules','enroll','validate'],true))role_required(['admin']);
if(in_array($page,['grades','absences'],true))role_required(['enseignant']);
if($page==='results')role_required(['etudiant']);

if($page==='users'&&$_SERVER['REQUEST_METHOD']==='POST'){
 post_only();$n=trim($_POST['nom']??'');$p=trim($_POST['prenom']??'');$e=trim($_POST['email']??'');$r=$_POST['role']??'';$pw=$_POST['password']??'';
 if(!$n||!$p||!filter_var($e,FILTER_VALIDATE_EMAIL)||!in_array($r,['admin','enseignant','etudiant'],true)||strlen($pw)<8)$errors[]='Données invalides. Mot de passe : 8 caractères minimum.';
 else try{$s=$pdo->prepare('INSERT INTO users(nom,prenom,email,mot_de_passe,role) VALUES(?,?,?,?,?)');$s->execute([$n,$p,$e,password_hash($pw,PASSWORD_DEFAULT),$r]);flash('Utilisateur créé.');go('users');}catch(PDOException $x){$errors[]='Email déjà utilisé.';}
}
if($page==='users'&&isset($_GET['delete'])){$id=(int)$_GET['delete'];$pdo->prepare("DELETE FROM users WHERE id_user=? AND role<>'admin'")->execute([$id]);flash('Utilisateur supprimé si aucune contrainte ne bloque.');go('users');}

if($page==='modules'&&$_SERVER['REQUEST_METHOD']==='POST'){
 post_only();$name=trim($_POST['intitule']??'');$coef=(float)($_POST['coefficient']??0);$t=(int)($_POST['enseignant']??0);
 $s=$pdo->prepare("SELECT id_user FROM users WHERE id_user=? AND role='enseignant'");$s->execute([$t]);
 if(!$name||$coef<=0||!$s->fetch())$errors[]='Module ou enseignant invalide.';
 else{$pdo->prepare('INSERT INTO modules(intitule,coefficient,id_enseignant) VALUES(?,?,?)')->execute([$name,$coef,$t]);flash('Module ajouté.');go('modules');}
}
if($page==='modules'&&isset($_GET['delete'])){$pdo->prepare('DELETE FROM modules WHERE id_module=?')->execute([(int)$_GET['delete']]);flash('Module supprimé.');go('modules');}

if($page==='enroll'&&$_SERVER['REQUEST_METHOD']==='POST'){
 post_only();$st=(int)$_POST['student'];$m=(int)$_POST['module'];
 $s=$pdo->prepare("SELECT id_user FROM users WHERE id_user=? AND role='etudiant'");$s->execute([$st]);
 $mod=$pdo->prepare('SELECT id_module FROM modules WHERE id_module=?');$mod->execute([$m]);
 if(!$s->fetch()||!$mod->fetch())$errors[]='Étudiant ou module invalide.';
 else try{$pdo->prepare('INSERT INTO inscriptions(id_etudiant,id_module) VALUES(?,?)')->execute([$st,$m]);flash('Étudiant inscrit au module.');go('enroll');}catch(PDOException $x){$errors[]='Inscription déjà existante.';}
}
if($page==='grades'&&$_SERVER['REQUEST_METHOD']==='POST'){
 post_only();$m=(int)$_POST['module'];$st=(int)$_POST['student'];$exam=$_POST['exam'];$cc=$_POST['cc'];
 $mod=$pdo->prepare('SELECT id_module FROM modules WHERE id_module=? AND id_enseignant=?');$mod->execute([$m,user()['id']]);
 $ins=$pdo->prepare('SELECT id_inscription FROM inscriptions WHERE id_etudiant=? AND id_module=?');$ins->execute([$st,$m]);
 if(!$mod->fetch()||!$ins->fetch()||!valid_grade($exam)||!valid_grade($cc))$errors[]='Module non autorisé, étudiant non inscrit ou note hors 0–20.';
 else{$v=round($exam*.6+$cc*.4,2);$s=$pdo->prepare('SELECT valide FROM notes WHERE id_etudiant=? AND id_module=?');$s->execute([$st,$m]);$old=$s->fetch();if($old&&$old['valide'])$errors[]='Notes déjà validées par l’administration : modification interdite.';
 else{$q=$pdo->prepare('INSERT INTO notes(id_etudiant,id_module,note_examen,note_cc,moyenne,valide) VALUES(?,?,?,?,?,0) ON DUPLICATE KEY UPDATE note_examen=VALUES(note_examen),note_cc=VALUES(note_cc),moyenne=VALUES(moyenne)');$q->execute([$st,$m,$exam,$cc,$v]);flash("Notes sauvegardées. Moyenne : $v/20");go('grades');}}
}
if($page==='absences'&&$_SERVER['REQUEST_METHOD']==='POST'){
 post_only();$m=(int)$_POST['module'];$st=(int)$_POST['student'];$d=$_POST['date_absence']??'';
 $mod=$pdo->prepare('SELECT id_module FROM modules WHERE id_module=? AND id_enseignant=?');$mod->execute([$m,user()['id']]);
 $ins=$pdo->prepare('SELECT id_inscription FROM inscriptions WHERE id_etudiant=? AND id_module=?');$ins->execute([$st,$m]);
 if(!$mod->fetch()||!$ins->fetch()||!$d||$d>date('Y-m-d'))$errors[]='Module non autorisé, étudiant non inscrit ou date future.';
 else{$pdo->prepare('INSERT INTO absences(id_etudiant,id_module,date_absence) VALUES(?,?,?)')->execute([$st,$m,$d]);flash('Absence enregistrée.');go('absences');}
}
if($page==='validate'&&isset($_GET['id'])){$id=(int)$_GET['id'];$pdo->prepare('UPDATE notes SET valide=1 WHERE id_note=?')->execute([$id]);flash('Note validée.');go('validate');}

require 'includes/header.php';foreach($errors as $e)echo '<div class="alert alert-danger">'.h($e).'</div>';
switch($page){
case 'login':?><div class="row justify-content-center"><div class="col-md-5"><div class="card p-4 shadow"><h1>Connexion</h1><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><label>Email</label><input class="form-control mb-3" type="email" name="email" required><label>Mot de passe</label><input class="form-control mb-3" type="password" name="password" required><button class="btn btn-primary w-100">Se connecter</button></form></div></div></div><?php break;
case 'dashboard':?><h1>Bienvenue <?=h(user()['prenom'])?></h1><p>Votre espace EduNotes — <?=h(user()['role'])?></p><div class="row g-3"><?php
$links=user()['role']==='admin'?['users'=>'Utilisateurs','modules'=>'Modules','enroll'=>'Inscriptions','validate'=>'Validation des notes']: (user()['role']==='enseignant'?['grades'=>'Saisie des notes','absences'=>'Absences']:['results'=>'Mes résultats']);
foreach($links as $k=>$v)echo '<div class="col-md-4"><a class="card p-4 text-decoration-none dashboard-link" href="?page='.$k.'">'.h($v).' →</a></div>';?></div><?php break;
case 'users':?><h1>Gestion utilisateurs</h1><form method="post" class="card p-3 mb-4 row g-2"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><?php foreach(['nom'=>'Nom','prenom'=>'Prénom','email'=>'Email','password'=>'Mot de passe'] as $k=>$v):?><div class="col-md-3"><input class="form-control" name="<?=$k?>" placeholder="<?=$v?>" <?=$k==='email'?'type="email"':($k==='password'?'type="password"':'')?> required></div><?php endforeach;?><div class="col-md-2"><select class="form-select" name="role"><option value="etudiant">Étudiant</option><option value="enseignant">Enseignant</option><option value="admin">Admin</option></select></div><button class="btn btn-primary col-md-1">Ajouter</button></form><?php $rows=$pdo->query('SELECT id_user,nom,prenom,email,role FROM users ORDER BY role')->fetchAll();?><table class="table table-striped"><tr><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle</th><th>Action</th></tr><?php foreach($rows as $r):?><tr><td><?=h($r['nom'])?></td><td><?=h($r['prenom'])?></td><td><?=h($r['email'])?></td><td><?=h($r['role'])?></td><td><a data-confirm="Supprimer?" href="?page=users&delete=<?=$r['id_user']?>">Supprimer</a></td></tr><?php endforeach;?></table><?php break;
case 'modules':?><h1>Gestion modules</h1><form method="post" class="row g-2 mb-4"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><div class="col-md-5"><input class="form-control" name="intitule" placeholder="Intitulé module" required></div><div class="col-md-2"><input class="form-control" type="number" min=".1" step=".1" name="coefficient" value="1" required></div><div class="col-md-4"><select class="form-select" name="enseignant" required><option value="">Enseignant</option><?php foreach($pdo->query("SELECT id_user,nom,prenom FROM users WHERE role='enseignant'") as $t):?><option value="<?=$t['id_user']?>"><?=h($t['prenom'].' '.$t['nom'])?></option><?php endforeach;?></select></div><button class="btn btn-primary col-md-1">Ajouter</button></form><?php $rows=$pdo->query('SELECT m.*,u.nom,u.prenom FROM modules m JOIN users u ON u.id_user=m.id_enseignant')->fetchAll();?><table class="table"><tr><th>Module</th><th>Coefficient</th><th>Enseignant</th><th></th></tr><?php foreach($rows as $r):?><tr><td><?=h($r['intitule'])?></td><td><?=h($r['coefficient'])?></td><td><?=h($r['prenom'].' '.$r['nom'])?></td><td><a data-confirm="Supprimer le module?" href="?page=modules&delete=<?=$r['id_module']?>">Supprimer</a></td></tr><?php endforeach;?></table><?php break;
case 'enroll':?><h1>Inscription aux modules</h1><form method="post" class="row g-2"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><div class="col-md-5"><select class="form-select" name="student" required><option value="">Étudiant</option><?php foreach($pdo->query("SELECT id_user,nom,prenom FROM users WHERE role='etudiant'") as $s):?><option value="<?=$s['id_user']?>"><?=h($s['prenom'].' '.$s['nom'])?></option><?php endforeach;?></select></div><div class="col-md-5"><select class="form-select" name="module" required><option value="">Module</option><?php foreach($pdo->query('SELECT id_module,intitule FROM modules') as $m):?><option value="<?=$m['id_module']?>"><?=h($m['intitule'])?></option><?php endforeach;?></select></div><button class="btn btn-primary col-md-2">Inscrire</button></form><?php break;
case 'grades':?><h1>Saisie / modification notes</h1><form method="post" class="row g-2"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><div class="col-md-3"><select class="form-select" name="module" required><option value="">Module</option><?php foreach(my_modules($pdo,user()['id']) as $m):?><option value="<?=$m['id_module']?>"><?=h($m['intitule'])?></option><?php endforeach;?></select></div><div class="col-md-3"><select class="form-select" name="student" required><option value="">Étudiant inscrit</option><?php foreach($pdo->query("SELECT u.id_user,u.nom,u.prenom FROM users u WHERE u.role='etudiant'") as $s):?><option value="<?=$s['id_user']?>"><?=h($s['prenom'].' '.$s['nom'])?></option><?php endforeach;?></select></div><div class="col-md-2"><input class="form-control" name="exam" type="number" min="0" max="20" step=".01" placeholder="Examen" required></div><div class="col-md-2"><input class="form-control" name="cc" type="number" min="0" max="20" step=".01" placeholder="CC" required></div><button class="btn btn-primary col-md-2">Enregistrer</button></form><p class="mt-3">Moyenne = Examen × 0,60 + CC × 0,40</p><?php break;
case 'absences':?><h1>Enregistrer une absence</h1><form method="post" class="row g-2"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><div class="col-md-4"><select class="form-select" name="module" required><option value="">Module</option><?php foreach(my_modules($pdo,user()['id']) as $m):?><option value="<?=$m['id_module']?>"><?=h($m['intitule'])?></option><?php endforeach;?></select></div><div class="col-md-4"><select class="form-select" name="student" required><option value="">Étudiant</option><?php foreach($pdo->query("SELECT id_user,nom,prenom FROM users WHERE role='etudiant'") as $s):?><option value="<?=$s['id_user']?>"><?=h($s['prenom'].' '.$s['nom'])?></option><?php endforeach;?></select></div><div class="col-md-2"><input class="form-control" type="date" name="date_absence" max="<?=date('Y-m-d')?>" required></div><button class="btn btn-primary col-md-2">Enregistrer</button></form><?php break;
case 'validate':?><h1>Validation administrative</h1><?php $rows=$pdo->query('SELECT n.*,u.nom,u.prenom,m.intitule FROM notes n JOIN users u ON u.id_user=n.id_etudiant JOIN modules m ON m.id_module=n.id_module ORDER BY n.valide,n.id_note')->fetchAll();?><table class="table"><tr><th>Étudiant</th><th>Module</th><th>Examen</th><th>CC</th><th>Moyenne</th><th>Statut</th><th></th></tr><?php foreach($rows as $r):?><tr><td><?=h($r['prenom'].' '.$r['nom'])?></td><td><?=h($r['intitule'])?></td><td><?=$r['note_examen']?></td><td><?=$r['note_cc']?></td><td><?=$r['moyenne']?></td><td><?=$r['valide']?'Validée':'En attente'?></td><td><?php if(!$r['valide']):?><a href="?page=validate&id=<?=$r['id_note']?>">Valider</a><?php endif;?></td></tr><?php endforeach;?></table><?php break;
case 'results':?><h1>Mes résultats et absences</h1><?php $s=$pdo->prepare('SELECT m.intitule,n.note_examen,n.note_cc,n.moyenne,n.valide,(SELECT COUNT(*) FROM absences a WHERE a.id_etudiant=n.id_etudiant AND a.id_module=n.id_module) abs FROM notes n JOIN modules m ON m.id_module=n.id_module WHERE n.id_etudiant=?');$s->execute([user()['id']]);?><table class="table table-striped"><tr><th>Module</th><th>Examen</th><th>CC</th><th>Moyenne</th><th>Validation</th><th>Absences</th></tr><?php foreach($s as $r):?><tr><td><?=h($r['intitule'])?></td><td><?=$r['note_examen']?></td><td><?=$r['note_cc']?></td><td><?=$r['valide']?$r['moyenne'].'/20':'En attente'?></td><td><?=$r['valide']?'Validée':'Non validée'?></td><td><?=$r['abs']?></td></tr><?php endforeach;?></table><?php break;
default:echo '<div class="alert alert-warning">Page inconnue.</div>';
}
require 'includes/footer.php';
