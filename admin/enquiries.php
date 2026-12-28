<?php
require __DIR__ . '/../app/bootstrap.php';
need_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = clean_phone(post('phone', 20));
    if (post('name') === '' || !$phone) {
        flash('Enter a name and a 10-digit mobile number.', true);
        redirect('enquiries.php');
    }
    $id = insert('enquiries', ['name' => post('name', 120), 'phone' => $phone, 'source' => isset(SOURCES[post('source')]) ? post('source') : 'other',
        'message' => post('message', 1000), 'stage' => 'new', 'follow_up' => clean_date(post('follow_up')) ?: date('Y-m-d'), 'created_at' => now()]);
    flash('Enquiry added.');
    redirect('enquiry.php?id=' . $id);
}

$stage = isset(STAGES[get('stage')]) ? get('stage') : 'open';
$where = $stage === 'open' ? "e.stage IN ('new','talking')" : 'e.stage=' . db()->quote($stage);
$page = max(1, (int) get('page'));
$total = (int) val("SELECT COUNT(*) FROM enquiries e WHERE $where");
$list = rows("SELECT e.*, p.name AS product FROM enquiries e LEFT JOIN products p ON p.id=e.product_id WHERE $where
    ORDER BY " . ($stage === 'open' ? 'e.follow_up, e.id' : 'e.id DESC') . ' LIMIT 50 OFFSET ' . (($page - 1) * 50));

admin_top('Enquiries', 'enquiries');
?>
<nav class="tabs" aria-label="Stage">
    <?php foreach (['open' => 'Open'] + STAGES as $k => $l) { ?><a href="?stage=<?= $k ?>"<?= $k === $stage ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php } ?>
</nav>
<details class="add"<?= $total || $stage !== 'open' ? '' : ' open' ?>>
    <summary>Add an enquiry</summary>
    <form method="post" class="grid">
        <?= csrf() ?>
        <label class="fld">Name<input name="name" required maxlength="120"></label>
        <label class="fld">Mobile number<input name="phone" type="tel" required maxlength="20"></label>
        <label class="fld">Came from<select name="source"><?= options(SOURCES, 'whatsapp') ?></select></label>
        <label class="fld">Follow up on<input name="follow_up" type="date" value="<?= date('Y-m-d') ?>"></label>
        <label class="fld wide">What they want<textarea name="message" maxlength="1000"></textarea></label>
        <button class="btn">Add enquiry</button>
    </form>
</details>
<?php if (!$list) { ?><p class="soft pad">Nothing here.</p><?php } else { ?>
<div class="scroll"><table>
    <thead><tr><th>Name</th><th>Wants</th><th>Came from</th><th>Stage</th><th>Follow up</th></tr></thead>
    <tbody>
    <?php foreach ($list as $q) { ?>
    <tr>
        <td><a href="enquiry.php?id=<?= (int) $q['id'] ?>"><b><?= e($q['name']) ?></b></a><br><span class="soft"><?= e(show_phone($q['phone'])) ?></span></td>
        <td><?= e($q['product'] ? "{$q['qty']} x {$q['product']}, {$q['colour']}, {$q['size']}" : mb_strimwidth((string) $q['message'], 0, 80, '…')) ?></td>
        <td><?= e(isset(SOURCES[$q['source']]) ? SOURCES[$q['source']] : '') ?></td>
        <td><?= tag($q['stage'], STAGES) ?></td>
        <td class="<?= in_array($q['stage'], ['new', 'talking'], true) && $q['follow_up'] < date('Y-m-d') ? 'late' : '' ?>"><?= in_array($q['stage'], ['new', 'talking'], true) ? e(day($q['follow_up'])) : '' ?></td>
    </tr>
    <?php } ?>
    </tbody>
</table></div>
<?= pager($total, 50, $page) ?>
<?php }
admin_end();
