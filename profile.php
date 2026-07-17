<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'My profile';

$conn = get_db_connection();
$myId = current_user_id();
require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'profile') {
    $name = trim($_POST['name'] ?? '');
    $bio  = trim($_POST['bio'] ?? '');

    if ($name === '' || mb_strlen($name) < 2) {
        $errors['name'] = 'Enter your full name.';
    }
    if (mb_strlen($bio) > 200) {
        $errors['bio'] = 'Keep your bio under 200 characters.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('UPDATE users SET name = ?, bio = ? WHERE id = ?');
        $stmt->bind_param('ssi', $name, $bio, $myId);
        $stmt->execute();
        header('Location: ' . BASE_URL . '/profile.php?toast=' . urlencode('Profile updated.'));
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
$me = current_user();

$skillsStmt = $conn->prepare('SELECT * FROM skills WHERE user_id = ? ORDER BY type, created_at DESC');
$skillsStmt->bind_param('i', $myId);
$skillsStmt->execute();
$mySkills = $skillsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$offers = array_filter($mySkills, fn($s) => $s['type'] === 'offer');
$wants  = array_filter($mySkills, fn($s) => $s['type'] === 'want');

$reviewStmt = $conn->prepare('SELECT AVG(rating) avg_rating, COUNT(*) c FROM reviews WHERE reviewee_id = ?');
$reviewStmt->bind_param('i', $myId);
$reviewStmt->execute();
$reviewData = $reviewStmt->get_result()->fetch_assoc();
$avgRating = $reviewData['avg_rating'] ? round($reviewData['avg_rating'], 1) : null;
$reviewCount = (int) $reviewData['c'];

$completedStmt = $conn->prepare("SELECT COUNT(*) c FROM exchange_requests WHERE (sender_id=? OR receiver_id=?) AND status='completed'");
$completedStmt->bind_param('ii', $myId, $myId);
$completedStmt->execute();
$completed = (int) $completedStmt->get_result()->fetch_assoc()['c'];

$badge = 'New trader';
if ($completed >= 10) $badge = 'Gold trader';
elseif ($completed >= 5) $badge = 'Silver trader';
elseif ($completed >= 1) $badge = 'Bronze trader';

function skill_card_actions(array $s): string
{
    $editUrl = '/skills/edit.php?id=' . $s['id'];
    return "<a href=\"$editUrl\" class=\"btn btn-ghost btn-sm\">Edit</a>";
}
?>

<div class="page-head">
    <span class="eyebrow">Your ledger</span>
    <h1>My profile</h1>
    <p>Manage your details and the skills you're trading.</p>
</div>

<div class="stat-row">
    <div class="stat-card gold"><div class="stat-label">Skill credits</div><div class="stat-value"><?= (int) $me['credits'] ?></div></div>
    <div class="stat-card teal"><div class="stat-label">Trades completed</div><div class="stat-value"><?= $completed ?></div></div>
    <div class="stat-card">
        <div class="stat-label">Reputation</div>
        <div class="stat-value" style="font-size:18px;">
            <?php if ($avgRating): ?>
                <span class="rating-stars"><?= str_repeat('★', round($avgRating)) . str_repeat('☆', 5 - round($avgRating)) ?></span>
                <span class="mono" style="font-size:13px; color:var(--ink-soft);"><?= $avgRating ?> (<?= $reviewCount ?>)</span>
            <?php else: ?>
                <span style="font-size:13px; color:var(--ink-soft);">No reviews yet</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="stat-card clay"><div class="stat-label">Badge</div><div class="stat-value" style="font-size:17px;"><?= $badge ?></div></div>
</div>

<div class="panel form-card" style="margin-bottom:32px;">
    <h3 style="margin-bottom:14px;">Account details</h3>
    <?php if ($m = flash('ok')): ?><div class="alert alert-ok"><?= h($m) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="form" value="profile">
        <div class="field">
            <label for="name">Full name</label>
            <input class="input <?= isset($errors['name']) ? 'invalid' : '' ?>" id="name" name="name" value="<?= h($me['name']) ?>">
            <?php if (isset($errors['name'])): ?><div class="error"><?= h($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" value="<?= h($me['email']) ?>" disabled style="opacity:0.6;">
            <div class="hint">Email can't be changed here.</div>
        </div>
        <div class="field">
            <label for="bio">Bio</label>
            <textarea class="input <?= isset($errors['bio']) ? 'invalid' : '' ?>" id="bio" name="bio" maxlength="200"><?= h($me['bio']) ?></textarea>
            <?php if (isset($errors['bio'])): ?><div class="error"><?= h($errors['bio']) ?></div><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit">Save changes</button>
    </form>
</div>

<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
    <h2 style="font-size:19px; margin:0;">My skills</h2>
    <a href="<?= BASE_URL ?>/skills/add.php" class="btn btn-primary btn-sm">+ Add a skill</a>
</div>

<?php if (!$mySkills): ?>
    <div class="empty-state" style="margin-bottom:20px;">
        <div class="glyph">📋</div>
        <h3>Your board is empty</h3>
        <p>Add something you can teach or want to learn to start getting matched.</p>
    </div>
<?php else: ?>
    <?php if ($offers): ?>
        <h3 style="font-size:14px; text-transform:uppercase; letter-spacing:0.06em; color:var(--teal-deep); margin-bottom:10px;">🎁 Offering</h3>
        <div class="grid" style="margin-bottom:26px;">
            <?php foreach ($offers as $s): ?>
                <div class="ticket">
                    <div class="ticket-top">
                        <span class="ticket-code mono">#SK-<?= str_pad($s['id'], 4, '0', STR_PAD_LEFT) ?></span>
                        <span class="ticket-stamp"><?= (int) $s['credit_value'] ?> CR</span>
                    </div>
                    <div class="ticket-perf"></div>
                    <div class="ticket-body">
                        <div class="tag-row">
                            <span class="tag offer">Offer</span>
                            <span class="tag level"><?= h(ucfirst($s['level'])) ?></span>
                            <span class="tag"><?= h($s['category']) ?></span>
                        </div>
                        <div class="ticket-title"><?= h($s['title']) ?></div>
                        <div class="ticket-desc"><?= h($s['description'] ?: 'No extra details.') ?></div>
                        <div style="display:flex; gap:8px; margin-top:10px;">
                            <a href="<?= BASE_URL ?>/skills/edit.php?id=<?= $s['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                            <form method="post" action="<?= BASE_URL ?>/skills/delete.php" data-confirm="Remove this skill from your board?">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($wants): ?>
        <h3 style="font-size:14px; text-transform:uppercase; letter-spacing:0.06em; color:var(--clay-deep); margin-bottom:10px;">🎯 Wanting</h3>
        <div class="grid">
            <?php foreach ($wants as $s): ?>
                <div class="ticket">
                    <div class="ticket-top">
                        <span class="ticket-code mono">#SK-<?= str_pad($s['id'], 4, '0', STR_PAD_LEFT) ?></span>
                        <span class="ticket-stamp"><?= (int) $s['credit_value'] ?> CR</span>
                    </div>
                    <div class="ticket-perf"></div>
                    <div class="ticket-body">
                        <div class="tag-row">
                            <span class="tag want">Want</span>
                            <span class="tag level"><?= h(ucfirst($s['level'])) ?></span>
                            <span class="tag"><?= h($s['category']) ?></span>
                        </div>
                        <div class="ticket-title"><?= h($s['title']) ?></div>
                        <div class="ticket-desc"><?= h($s['description'] ?: 'No extra details.') ?></div>
                        <div style="display:flex; gap:8px; margin-top:10px;">
                            <a href="<?= BASE_URL ?>/skills/edit.php?id=<?= $s['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                            <form method="post" action="<?= BASE_URL ?>/skills/delete.php" data-confirm="Remove this skill from your board?">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
