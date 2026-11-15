<?php
require_once __DIR__.'/../includes/super_admin.php'; sa_gate($pdo); $pageTitle='Super-admin Dashboard';
$counts=$pdo->query('SELECT r.role_name,COUNT(u.user_id) AS total,COUNT(CASE WHEN u.status=\'Active\' THEN 1 END) AS active FROM roles r LEFT JOIN users u USING(role_id) GROUP BY r.role_id,r.role_name')->fetchAll();
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/nav.php'; ?>
<main id="main-content" class="container py-4"><h1>Super-admin Dashboard</h1><?php sa_links(); ?><div class="row g-3"><?php foreach($counts as $c):?><div class="col-md-4"><div class="card h-100"><div class="card-body"><h2 class="h5"><?=e($c['role_name'])?></h2><p class="display-6"><?=e($c['total'])?></p><p><?=e($c['active'])?> active</p></div></div></div><?php endforeach;?></div></main><?php require __DIR__.'/../includes/footer.php'; ?>
