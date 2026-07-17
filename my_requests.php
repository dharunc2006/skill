<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Trade tickets';
require_once __DIR__ . '/includes/header.php';

$conn = get_db_connection();
$myId = current_user_id();

$stmt = $conn->prepare(
    "SELECT er.*, s.title AS skill_title, s.credit_value,
            u1.name AS sender_name, u1.avatar_hue AS sender_hue,
            u2.name AS receiver_name, u2.avatar_hue AS receiver_hue,
            rv.id AS my_review_id
     FROM exchange_requests er
     JOIN skills s ON s.id = er.receiver_skill_id
     JOIN users u1 ON u1.id = er.sender_id
     JOIN users u2 ON u2.id = er.receiver_id
     LEFT JOIN reviews rv ON rv.request_id = er.id AND rv.reviewer_id = ?
     WHERE er.sender_id = ? OR er.receiver_id = ?
     ORDER BY (er.status = 'pending') DESC, er.created_at DESC"
);
$stmt->bind_param('iii', $myId, $myId, $myId);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-head">
    <span class="eyebrow">Every ticket, one board</span>
    <h1>Trade tickets</h1>
    <p>Requests you've sent and received, from first proposal to completed trade.</p>
</div>

<?php if (!$requests): ?>
    <div class="empty-state">
        <div class="glyph">🎟</div>
        <h3>No trade tickets yet</h3>
        <p>Head to the marketplace and propose your first trade.</p>
        <a href="<?= BASE_URL ?>/skills/browse.php" class="btn btn-primary" style="margin-top:14px;">Browse skills</a>
    </div>
<?php else: ?>
    <?php foreach ($requests as $r):
        $iAmSender = (int) $r['sender_id'] === $myId;
        $otherName = $iAmSender ? $r['receiver_name'] : $r['sender_name'];
        $otherHue  = $iAmSender ? $r['receiver_hue'] : $r['sender_hue'];
    ?>
        <div class="req-card" style="align-items:flex-start;">
            <div class="req-info">
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                    <span class="ticket-code mono">#TR-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    <span class="status-pill <?= $r['status'] ?>"><?= h($r['status']) ?></span>
                </div>
                <div class="req-title"><?= h($r['skill_title']) ?> <span style="color:var(--ink-soft); font-weight:400;">(<?= (int) $r['credit_value'] ?> CR)</span></div>
                <div class="req-sub">
                    <div class="avatar" style="width:20px;height:20px;font-size:9px;display:inline-flex;vertical-align:middle;<?= avatar_style((int) $otherHue) ?>"><?= h(initials($otherName)) ?></div>
                    <?= $iAmSender ? 'Requested from ' . h($otherName) : h($otherName) . ' requested this from you' ?>
                    · <?= time_ago($r['created_at']) ?>
                </div>
                <?php if ($r['message']): ?><div class="req-sub" style="margin-top:6px; font-style:italic;">"<?= h($r['message']) ?>"</div><?php endif; ?>

                <?php if ($r['status'] === 'completed' && !$r['my_review_id']): ?>
                    <form method="post" action="<?= BASE_URL ?>/requests/review.php" style="margin-top:12px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                        <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                        <span style="font-size:12.5px; color:var(--ink-soft);">Rate this trade:</span>
                        <select name="rating" class="input" style="width:auto; padding:6px 10px;" required>
                            <option value="">★</option>
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>"><?= str_repeat('★', $i) ?></option>
                            <?php endfor; ?>
                        </select>
                        <input class="input" style="width:auto; flex:1; min-width:160px;" type="text" name="comment" maxlength="250" placeholder="Optional comment">
                        <button class="btn btn-ghost btn-sm" type="submit">Post review</button>
                    </form>
                <?php elseif ($r['status'] === 'completed' && $r['my_review_id']): ?>
                    <div class="req-sub" style="margin-top:8px; color:var(--teal-deep);">✓ You reviewed this trade</div>
                <?php endif; ?>
            </div>

            <div class="req-actions">
                <?php if ($r['status'] === 'pending' && !$iAmSender): ?>
                    <form method="post" action="<?= BASE_URL ?>/requests/respond.php"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="accept"><button class="btn btn-teal btn-sm" type="submit">Accept</button></form>
                    <form method="post" action="<?= BASE_URL ?>/requests/respond.php"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="reject"><button class="btn btn-danger btn-sm" type="submit">Decline</button></form>
                <?php elseif ($r['status'] === 'pending' && $iAmSender): ?>
                    <form method="post" action="<?= BASE_URL ?>/requests/respond.php" data-confirm="Cancel this trade request?"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="cancel"><button class="btn btn-ghost btn-sm" type="submit">Cancel</button></form>
                <?php elseif ($r['status'] === 'accepted'): ?>
                    <form method="post" action="<?= BASE_URL ?>/requests/respond.php" data-confirm="Mark this trade as completed? Credits will transfer."><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="complete"><button class="btn btn-primary btn-sm" type="submit">Mark completed</button></form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
