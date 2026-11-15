<?php
require_once __DIR__.'/../includes/super_admin.php'; $actor=sa_gate($pdo); $pageTitle='Reference Data'; $error='';
$map=['states'=>['state_id','state_name',100],'grade_levels'=>['grade_level_id','grade_number',2],'provider_types'=>['provider_type_id','provider_type_name',100],'categories'=>['category_id','category_name',100],'fields_of_study'=>['field_id','field_name',150],'national_themes'=>['national_theme_id','theme_name',150]];
$table=$_GET['table']??'categories'; if(!is_string($table)||!isset($map[$table]))$table='categories'; [$pk,$col,$max]=$map[$table];
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{sa_post();$action=sa_input('action');$id=positive_int(sa_input('id'));$value=sa_input('value');$code=strtoupper(sa_input('code'));
 if(!in_array($action,['create','update'],true)||$value===''||strlen($value)>$max||($table==='grade_levels'&&(!ctype_digit($value)||(int)$value<6||(int)$value>12))||($table==='states'&&!preg_match('/^[A-Z]{2}$/',$code)))throw new InvalidArgumentException('Invalid reference value.');
 $pdo->beginTransaction();$extra=$table==='states';
 if($action==='create'){$sql="INSERT INTO $table ($col".($extra?',state_code':'').') VALUES (?'.($extra?',?':'').')';$args=$extra?[$value,$code]:[$value];$pdo->prepare($sql)->execute($args);$id=(int)$pdo->lastInsertId();}
 else{$q=$pdo->prepare("SELECT $pk FROM $table WHERE $pk=? FOR UPDATE");$q->execute([$id]);if(!$q->fetchColumn())throw new InvalidArgumentException('Record not found.');$sql="UPDATE $table SET $col=?".($extra?',state_code=?':'')." WHERE $pk=?";$pdo->prepare($sql)->execute($extra?[$value,$code,$id]:[$value,$id]);}
 sa_log($pdo,$actor,$action,$table,$id,['value'=>$value,'code'=>$extra?$code:null]);$pdo->commit();header('Location: admin_reference_data.php?table='.urlencode($table));exit;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$error=user_error_message($ex);}
}
$records=$pdo->query("SELECT * FROM $table ORDER BY $col")->fetchAll();require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/nav.php';
?>
<main class="container py-4" id="main-content"><h1>Reference Data</h1><?php sa_links(); ?>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<form method="get" class="mb-3"><label>Reference table<select class="form-select" name="table"><?php foreach($map as $t=>$def):?><option value="<?=e($t)?>" <?=$t===$table?'selected':''?>><?=e(ucwords(str_replace('_',' ',$t)))?></option><?php endforeach;?></select></label> <button class="btn btn-primary">Open</button></form>
<p>Existing values can be edited; deletion is disabled to protect scholarship relationships.</p>
<?php foreach(array_merge([null],$records) as $r):?><form method="post" class="d-flex gap-2 mb-2 align-items-end"><?=csrf_field()?><input type="hidden" name="action" value="<?=$r?'update':'create'?>"><input type="hidden" name="id" value="<?=e($r[$pk]??'')?>"><label>Value<input class="form-control" name="value" required maxlength="<?=$max?>" value="<?=e($r[$col]??'')?>"></label><?php if($table==='states'):?><label>Code<input class="form-control" name="code" required maxlength="2" value="<?=e($r['state_code']??'')?>"></label><?php endif;?><button class="btn btn-outline-primary"><?=$r?'Save':'Add'?></button></form><?php endforeach;?></main><?php require __DIR__.'/../includes/footer.php'; ?>
