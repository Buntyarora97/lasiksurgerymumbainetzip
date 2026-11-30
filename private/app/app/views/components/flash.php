<?php $flash = Flash::pull(); if ($flash): ?>
<div class="flash flash-<?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></div>
<?php endif; ?>
