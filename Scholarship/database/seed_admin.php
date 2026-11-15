<?php
// CLI only; passwords supplied interactively via standard input (visible unless terminal echo disabled).
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../includes/db.php';
function prompt(string $label): string { fwrite(STDOUT,$label);return trim((string)fgets(STDIN)); }
function account(PDO $pdo,string $role): int {
 $email=prompt("$role email: ");$password=prompt("$role password (12–72 bytes): ");
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12||strlen($password)>72||strcasecmp($email,'dev@example.com')===0)throw new RuntimeException('Invalid credentials.');
 $q=$pdo->prepare('SELECT role_id FROM roles WHERE role_name=?');$q->execute([$role]);$rid=$q->fetchColumn();if(!$rid)throw new RuntimeException('Seed roles first.');
 $pdo->prepare("INSERT INTO users(role_id,first_name,last_name,email,password_hash,status) VALUES(?,?,'Account',?,?,'Active')")->execute([$rid,$role,$email,password_hash($password,PASSWORD_DEFAULT)]);return (int)$pdo->lastInsertId();
}
try{$pdo->beginTransaction();$pdo->query("SELECT role_id FROM roles WHERE role_name='Super-admin' FOR UPDATE")->fetchColumn();
 $super=account($pdo,'Super-admin');$admin=account($pdo,'Administrator');
 $q=$pdo->query("SELECT user_id FROM users WHERE email='dev@example.com' AND password_hash='PLACEHOLDER_PASSWORD_HASH' FOR UPDATE");$dev=$q->fetchColumn();
 if($dev){foreach(['scholarships'=>['created_by_user_id','updated_by_user_id','verified_by_user_id'],'import_batches'=>['uploaded_by_user_id']] as $table=>$cols){foreach($cols as $col){$pdo->prepare("UPDATE $table SET $col=? WHERE $col=?")->execute([$admin,$dev]);}}$pdo->prepare("UPDATE users SET status='Inactive' WHERE user_id=?")->execute([$dev]);}
 $pdo->prepare('INSERT INTO audit_log(user_id,action,table_name,record_id,details) VALUES(?,?,?,?,?)')->execute([$super,'seed_admin','users',$admin,json_encode(['placeholder_id'=>$dev?:null,'historical_audit_preserved'=>true])]);$pdo->commit();echo "Accounts created.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Seed failed; no changes saved. Check credentials, duplicate emails and schema.\n");exit(1);}
