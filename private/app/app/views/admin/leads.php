<section class="admin-panel">
    <form class="admin-filters" method="get" action="/admin/leads">
        <div>
            <label for="q">Search</label>
            <input id="q" name="q" value="<?= e($q) ?>" placeholder="Name, phone or email">
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="admin-button" type="submit">Apply filters</button>
        <a class="admin-button secondary" href="/admin/leads/export">Export protected CSV</a>
    </form>
    <p><?= $total ?> result<?= $total === 1 ? '' : 's' ?></p>
    <div class="admin-table-wrap">
        <table>
            <thead><tr><th>Received</th><th>Contact</th><th>Enquiry</th><th>Status update &amp; notes</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e(date('d M Y', strtotime($row['created_at']))) ?><br><small><?= e(date('H:i', strtotime($row['created_at']))) ?></small></td>
                    <td>
                        <strong><?= e($row['name']) ?></strong><br>
                        <a href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a><br>
                        <?= e($row['email'] ?: '') ?>
                    </td>
                    <td>
                        <?= e(ucfirst($row['lead_type'])) ?><br>
                        Interest: <?= e($row['interest'] ?: 'Not supplied') ?><br>
                        Callback: <?= e($row['preferred_callback'] ?: 'Any') ?>
                        <?php if ($row['message']): ?>
                            <details><summary>Message</summary><p><?= e($row['message']) ?></p></details>
                        <?php endif; ?>
                        <small><?= e($row['referral_page']) ?></small>
                    </td>
                    <td>
                        <form class="lead-status-form" method="post" action="/admin/leads/<?= (int)$row['id'] ?>/status">
                            <?= Csrf::field() ?>
                            <label for="status-<?= (int)$row['id'] ?>">Current: <strong><?= e($row['status']) ?></strong></label>
                            <select id="status-<?= (int)$row['id'] ?>" name="status">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= e($s) ?>"<?= $row['status'] === $s ? ' selected' : '' ?>><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="note-<?= (int)$row['id'] ?>">Internal note</label>
                            <textarea id="note-<?= (int)$row['id'] ?>" name="note" rows="2" maxlength="500"><?= e($row['internal_notes']) ?></textarea>
                            <button class="admin-button" type="submit">Save status</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$rows): ?><p class="empty">No enquiries match these filters.</p><?php endif; ?>
</section>
<?php if ($pages > 1): ?>
    <nav class="admin-pagination" aria-label="Lead pages">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="/admin/leads?page=<?= $i ?>&amp;status=<?= rawurlencode($status) ?>&amp;q=<?= rawurlencode($q) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
