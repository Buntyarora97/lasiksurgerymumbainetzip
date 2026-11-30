<?php
$fields = $fields ?? [];
if (!is_array($fields)) $fields = [];
$fields = array_values(array_filter(array_map(
    static fn($field): string => trim((string)$field),
    $fields
), static fn(string $field): bool => $field !== ''));
?>
<?php if ($fields !== []): ?>
<aside class="confirmation-fields" aria-labelledby="confirmation-fields-title">
  <h2 id="confirmation-fields-title">Details to confirm with the clinic</h2>
  <ul>
    <?php foreach ($fields as $field): ?><li><strong><?= e($field) ?>:</strong> Confirm</li><?php endforeach; ?>
  </ul>
</aside>
<?php endif; ?>
