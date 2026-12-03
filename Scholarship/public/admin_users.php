<?php
require_once __DIR__.'/../includes/super_admin.php';
$actor=sa_gate($pdo); $pageTitle='Manage Users'; $error='';
$roles=$pdo->query('SELECT role_id,role_name FROM roles ORDER BY role_name')->fetchAll(PDO::FETCH_KEY_PAIR);
if ($_SERVER['REQUEST_METHOD']==='POST') {
 try {
  sa_post(); $pdo->beginTransaction();
  // Serialize account mutations on a shared database row.
  $pdo->query("SELECT role_id FROM roles WHERE role_name='Super-admin' FOR UPDATE")->fetchColumn();
  sa_gate($pdo);
  $action=sa_input('action'); $id=positive_int(sa_input('id')); $role=positive_int(sa_input('role')); $status=sa_input('status');
  if ($action==='create') {
   $email=sa_input('email'); $first=sa_input('first'); $last=sa_input('last');
   if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255||!$first||!$last||strlen($first)>100||strlen($last)>100||!isset($roles[$role])) throw new InvalidArgumentException('Enter valid names, email and role.');
   $pdo->prepare("INSERT INTO users(role_id,first_name,last_name,email,password_hash,status) VALUES(?,?,?,?,?,'Active')")->execute([$role,$first,$last,$email,sa_hash()]);
   $id=(int)$pdo->lastInsertId(); $details=['role'=>$roles[$role]];
  } else {
   $q=$pdo->prepare('SELECT user_id,role_id,status FROM users WHERE user_id=? FOR UPDATE'); $q->execute([$id]); $old=$q->fetch();
   if (!$old) throw new InvalidArgumentException('User not found.');
   if ($action==='update') {
    if (!isset($roles[$role])||!in_array($status,['Active','Inactive'],true)) throw new InvalidArgumentException('Invalid role or status.');
    if ($roles[$old['role_id']]==='Super-admin' && $old['status']==='Active' && ($roles[$role]!=='Super-admin'||$status!=='Active')) {
     $n=$pdo->query("SELECT COUNT(*) FROM users JOIN roles USING(role_id) WHERE role_name='Super-admin' AND status='Active'")->fetchColumn();
     if ((int)$n<=1) throw new InvalidArgumentException('Cannot demote or deactivate the last active Super-admin.');
    }
    if ($id===$actor && ($roles[$role]!=='Super-admin'||$status!=='Active')) throw new InvalidArgumentException('Ask another Super-admin to change your access.');
    $pdo->prepare('UPDATE users SET role_id=?,status=? WHERE user_id=?')->execute([$role,$status,$id]); $details=['before'=>$old,'role'=>$roles[$role],'status'=>$status];
   } elseif ($action==='reset') {
    // The new password is temporary: the user must change it at next login (FR-SA-03).
    $pdo->prepare('UPDATE users SET password_hash=?'.(password_change_supported($pdo)?',must_change_password=1':'').' WHERE user_id=?')->execute([sa_hash(),$id]); $details=['password_reset'=>true,'must_change_password'=>true];
   } else throw new InvalidArgumentException('Invalid action.');
  }
  sa_log($pdo,$actor,$action,'users',$id,$details); $pdo->commit(); flash('success','User saved.'); header('Location: admin_users.php'); exit;
 } catch(Throwable $ex) { if($pdo->inTransaction())$pdo->rollBack(); $error=user_error_message($ex); }
}
$search=is_string($_GET['q']??null)?trim($_GET['q']):''; $filter=positive_int($_GET['role']??null); $state=$_GET['status']??'';
$sql='SELECT user_id,first_name,last_name,email,role_id,status FROM users WHERE 1=1'; $args=[];
if($search!==''){ $sql.=" AND CONCAT_WS(' ',first_name,last_name,email) LIKE ?"; $args[]='%'.$search.'%'; }
if(isset($roles[$filter])){$sql.=' AND role_id=?';$args[]=$filter;}
if(in_array($state,['Active','Inactive'],true)){$sql.=' AND status=?';$args[]=$state;}
$q=$pdo->prepare($sql.' ORDER BY user_id DESC');$q->execute($args);$users=$q->fetchAll();
require __DIR__.'/../includes/header.php'; require __DIR__.'/../includes/nav.php';
?>
<main class="container py-4" id="main-content"><h1>Manage Users</h1><?php sa_links(); ?>
<?php foreach(take_flashes() as $f): ?><div class="alert alert-success"><?=e($f['message'])?></div><?php endforeach; ?>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<h2 class="h4">Create user</h2><form method="post" class="row g-2 mb-4"><?=csrf_field()?><input type="hidden" name="action" value="create">
<?php foreach(['first'=>'First name','last'=>'Last name','email'=>'Email','password'=>'Password'] as $key=>$label): ?><div class="col-md-3"><label class="form-label"><?=e($label)?><input class="form-control" name="<?=$key?>" type="<?=$key==='password'?'password':($key==='email'?'email':'text')?>" required <?=$key==='password'?'minlength="12" maxlength="72" autocomplete="new-password"':''?>></label></div><?php endforeach; ?>
<div class="col-md-4"><label>Role<select name="role" class="form-select"><?php foreach($roles as $rid=>$name):?><option value="<?=$rid?>"><?=e($name)?></option><?php endforeach;?></select></label></div><div><button class="btn btn-primary">Create user</button></div></form>
<form method="get" class="row g-2 mb-3"><div class="col-md-4"><input class="form-control" name="q" aria-label="Search users" placeholder="Name or email" value="<?=e($search)?>"></div><div class="col-md-3"><select class="form-select" name="role" aria-label="Filter role"><option value="">All roles</option><?php foreach($roles as $rid=>$name):?><option value="<?=$rid?>" <?=$rid==$filter?'selected':''?>><?=e($name)?></option><?php endforeach;?></select></div><div class="col-md-3"><select class="form-select" name="status" aria-label="Filter status"><option value="">All statuses</option><?php foreach(['Active','Inactive'] as $s):?><option <?=$s===$state?'selected':''?>><?=$s?></option><?php endforeach;?></select></div><div class="col"><button class="btn btn-outline-primary">Filter</button></div></form>
<div class="table-responsive"><table class="table align-middle admin-users-table"><thead><tr><th>User</th><th>Role and status</th><th>Reset to a temporary password</th></tr></thead><tbody>
<?php foreach($users as $u): ?><tr><td><?=e($u['first_name'].' '.$u['last_name'])?><br><?=e($u['email'])?></td><td><form method="post" class="d-flex gap-2 flex-wrap"><?=csrf_field()?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=$u['user_id']?>"><select name="role" aria-label="Role" class="form-select w-auto"><?php foreach($roles as $rid=>$name):?><option value="<?=$rid?>" <?=$rid==$u['role_id']?'selected':''?>><?=e($name)?></option><?php endforeach;?></select><select name="status" aria-label="Status" class="form-select w-auto"><?php foreach(['Active','Inactive'] as $s):?><option <?=$s===$u['status']?'selected':''?>><?=$s?></option><?php endforeach;?></select><button class="btn btn-outline-primary">Save</button></form></td><td><form method="post" class="d-flex gap-2"><?=csrf_field()?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?=$u['user_id']?>"><input class="form-control" type="password" name="password" aria-label="New password" minlength="12" maxlength="72" autocomplete="new-password" required><button class="btn btn-outline-danger">Reset</button></form></td></tr><?php endforeach;?></tbody></table></div></main>
<?php require __DIR__.'/../includes/footer.php'; ?>
