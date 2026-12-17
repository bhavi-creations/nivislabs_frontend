<?php
$accountBasePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$accountBasePath = $accountBasePath === '/' || $accountBasePath === '.' ? '' : rtrim($accountBasePath, '/');
?>
<div class="offcanvas offcanvas-end nivis-account" tabindex="-1" id="accountDrawer" aria-labelledby="accountDrawerTitle">
    <div class="offcanvas-header"><div><small>NIVIS LABS INTERNATIONAL</small><h2 id="accountDrawerTitle">Account Dashboard</h2></div><button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close account dashboard"></button></div>
    <div class="offcanvas-body" id="accountDrawerContent" data-base-path="<?= htmlspecialchars($accountBasePath, ENT_QUOTES, 'UTF-8') ?>" aria-live="polite"></div>
    <div class="nivis-account-footer" id="accountDrawerFooter" hidden><a href="logout.php">Logout <i class="bi bi-box-arrow-right" aria-hidden="true"></i></a></div>
</div>
<link rel="stylesheet" href="<?= htmlspecialchars($accountBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/css/account.css?v=9">
<script src="<?= htmlspecialchars($accountBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/js/account.js?v=14" defer></script>
