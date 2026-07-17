<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$conn = get_db_connection();
$myId = current_user_id();

// ---- stats -----------------------------------------------------
$offerCount = $conn->prepare("SELECT COUNT(*) c FROM skills WHERE user_id=? AND type='offer'");
$offerCount->bind_param('i', $myId); $offerCount->execute();
$offerCount = $offerCount->get_result()->fetch_assoc()['c'];

$wantCount = $conn->prepare("SELECT COUNT(*) c FROM skills WHERE user_id=? AND type='want'");
$wantCount->bind_param('i', $myId); $wantCount->execute();
$wantCount = $wantCount->get_result()->fetch_assoc()['c'];

$completedCount = $conn->prepare("SELECT COUNT(*) c FROM exchange_requests WHERE (sender_id=? OR receiver_id=?) AND status='completed'");
$completedCount->bind_param('ii', $myId, $myId); $completedCount->execute();
$completedCount = $completedCount->get_result()->fetch_assoc()['c'];

$pendingCount = pending_requests_count($myId);

// ---- mutual match detection -------------------------------------
// My "want" skills vs other users' "offer" skills (title match),
// flagged "perfect" when that same user also wants one of my offers.
$myWants = $conn->prepare("SELECT title FROM skills WHERE user_id=? AND type='want'");
$myWants->bind_param('i', $myId); $myWants->execute();
$myWantTitles = array_column($myWants->get_result()->fetch_all(MYSQLI_ASSOC), 'title');

$myOffers = $conn->prepare("SELECT title FROM skills WHERE user_id=? AND type='offer'");
$myOffers->bind_param('i', $myId); $myOffers->execute();
$myOfferTitles = array_column($myOffers->get_result()->fetch_all(MYSQLI_ASSOC), 'title');

$matches = [];
if ($myWantTitles) {
    $placeholders = implode(',', array_fill(0, count($myWantTitles), '?'));
    $types = str_repeat('s', count($myWantTitles));
    $sql = "SELECT sk.id, sk.title, sk.description, sk.credit_value, sk.level, u.id AS uid, u.name, u.avatar_hue
            FROM skills sk JOIN users u ON u.id = sk.user_id
            WHERE sk.type='offer' AND sk.user_id != ? AND sk.title IN ($placeholders)
            ORDER BY sk.created_at DESC LIMIT 6";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i' . $types, $myId, ...$myWantTitles);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($rows as $row) {
        // is it a *perfect* two-way match? does that user want one of my offers?
        $perfect = false;
        if ($myOfferTitles) {
            $ph2 = implode(',', array_fill(0, count($myOfferTitles), '?'));
            $chk = $conn->prepare("SELECT id FROM skills WHERE user_id=? AND type='want' AND title IN ($ph2) LIMIT 1");
            $chk->bind_param('i' . str_repeat('s', count($myOfferTitles)), $row['uid'], ...$myOfferTitles);
            $chk->execute();
            $perfect = (bool) $chk->get_result()->fetch_assoc();
        }
        $row['perfect'] = $perfect;
        $matches[] = $row;
    }
    usort($matches, fn($a, $b) => $b['perfect'] <=> $a['perfect']);
}

// ---- recent trade tickets -----------------------------------------
$recentStmt = $conn->prepare(
    "SELECT er.*, s.title AS skill_title, u1.name AS sender_name, u2.name AS receiver_name
     FROM exchange_requests er
     JOIN skills s ON s.id = er.receiver_skill_id
     JOIN users u1 ON u1.id = er.sender_id
     JOIN users u2 ON u2.id = er.receiver_id
     WHERE er.sender_id = ? OR er.receiver_id = ?
     ORDER BY er.created_at DESC LIMIT 5"
);
$recentStmt->bind_param('ii', $myId, $myId);
$recentStmt->execute();
$recent = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-head">
    <span class="eyebrow">Ledger overview</span>
    <h1>Welcome back, <?= h(explode(' ', current_user()['name'])[0]) ?>.</h1>
    <p>Here's where your trades stand and who's waiting to swap with you.</p>
</div>

<?php if ($msg = flash('ok')): ?><div class="alert alert-ok"><?= h($msg) ?></div><?php endif; ?>

<div class="stat-row">
    <div class="stat-card teal"><div class="stat-label">Skills offered</div><div class="stat-value"><?= $offerCount ?></div></div>
    <div class="stat-card clay"><div class="stat-label">Skills wanted</div><div class="stat-value"><?= $wantCount ?></div></div>
    <div class="stat-card"><div class="stat-label">Pending tickets</div><div class="stat-value"><?= $pendingCount ?></div></div>
    <div class="stat-card gold"><div class="stat-label">Trades completed</div><div class="stat-value"><?= $completedCount ?></div></div>
</div>

<h2 style="font-size:19px; margin-bottom:14px;">Matches for you</h2>
<?php if (!$matches): ?>
    <div class="empty-state" style="margin-bottom:32px;">
        <div class="glyph">🎯</div>
        <h3>No matches yet</h3>
        <p>List something you want to learn on <a href="<?= BASE_URL ?>/skills/add.php" style="color:var(--teal);font-weight:600;">your profile</a> and we'll surface people who can teach it.</p>
    </div>
<?php else: ?>
    <div class="grid" style="margin-bottom:32px;">
        <?php foreach ($matches as $m): ?>
            <div class="ticket" data-skill-card>
                <div class="ticket-top">
                    <span class="ticket-code mono">#SK-<?= str_pad($m['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    <span class="ticket-stamp"><?= (int) $m['credit_value'] ?> CR</span>
                </div>
                <div class="ticket-perf"></div>
                <div class="ticket-body">
                    <?php if ($m['perfect']): ?><span class="match-flag">⇄ Perfect match</span><br><?php endif; ?>
                    <span class="tag offer">Offer</span>
                    <span class="tag level"><?= h(ucfirst($m['level'])) ?></span>
                    <div class="ticket-title"><?= h($m['title']) ?></div>
                    <div class="ticket-desc"><?= h($m['description']) ?></div>
                    <div class="ticket-owner">
                        <div class="avatar" style="<?= avatar_style((int) $m['avatar_hue']) ?>"><?= h(initials($m['name'])) ?></div>
                        <?= h($m['name']) ?>
                    </div>
                    <form method="get" action="<?= BASE_URL ?>/requests/send.php" style="margin-top:12px;">
                        <input type="hidden" name="skill_id" value="<?= $m['id'] ?>">
                        <button class="btn btn-teal btn-sm" type="submit">Propose trade</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<h2 style="font-size:19px; margin-bottom:14px;">Recent tickets</h2>
<?php if (!$recent): ?>
    <div class="empty-state">
        <div class="glyph">🎟</div>
        <h3>No trade tickets yet</h3>
        <p>Browse skills and propose your first trade.</p>
        <a href="<?= BASE_URL ?>/skills/browse.php" class="btn btn-primary" style="margin-top:14px;">Browse skills</a>
    </div>
<?php else: ?>
    <?php foreach ($recent as $r): $iAmSender = $r['sender_id'] == $myId; ?>
        <div class="req-card">
            <div class="req-info">
                <div class="req-title"><?= h($r['skill_title']) ?></div>
                <div class="req-sub">
                    <?= $iAmSender ? 'You requested from ' . h($r['receiver_name']) : h($r['sender_name']) . ' requested from you' ?>
                    · <?= time_ago($r['created_at']) ?>
                </div>
            </div>
            <span class="status-pill <?= $r['status'] ?>"><?= h($r['status']) ?></span>
        </div>
    <?php endforeach; ?>
    <a href="<?= BASE_URL ?>/my_requests.php" class="btn btn-ghost btn-sm" style="margin-top:6px;">View all tickets →</a>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
