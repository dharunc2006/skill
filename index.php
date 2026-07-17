<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkillSwap — trade skills, not money</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="landing">
    <nav class="landing-nav">
        <div class="brand"><span class="mark">SS</span> SkillSwap</div>
        <div class="links">
            <a href="<?= BASE_URL ?>/auth/login.php">Log in</a>
            <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary">Join free</a>
        </div>
    </nav>

    <section class="hero">
        <div>
            <span class="page-head eyebrow" style="margin-bottom:14px;">No money changes hands</span>
            <h1>Trade what you know <em>for</em> what you want to learn.</h1>
            <p class="lede">List a skill you can teach, list one you want to pick up, and SkillSwap matches you with people on the other side of that trade — no tuition, just skill credits.</p>
            <div class="cta-row">
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary">Start trading</a>
                <a href="#how" class="btn btn-ghost">See how it works</a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="ticket float-ticket" style="--rot:-6deg; top:10px; left:10px;">
                <div class="ticket-top">
                    <span class="ticket-code mono">#T-1042</span>
                    <span class="ticket-stamp">3 CR</span>
                </div>
                <div class="ticket-perf"></div>
                <div class="ticket-body">
                    <span class="tag offer">Offer</span>
                    <div class="ticket-title">Guitar Basics</div>
                    <div class="ticket-desc">Fingerstyle & chords for beginners.</div>
                </div>
            </div>
            <div class="ticket float-ticket" style="--rot:4deg; top:130px; left:120px;">
                <div class="ticket-top">
                    <span class="ticket-code mono">#T-1043</span>
                    <span class="ticket-stamp">4 CR</span>
                </div>
                <div class="ticket-perf"></div>
                <div class="ticket-body">
                    <span class="tag want">Want</span>
                    <div class="ticket-title">Web Development</div>
                    <div class="ticket-desc">Want to build my portfolio site.</div>
                </div>
            </div>
            <div class="ticket float-ticket" style="--rot:-2deg; top:250px; left:40px;">
                <div class="ticket-top">
                    <span class="ticket-code mono">#T-1044</span>
                    <span class="ticket-stamp">3 CR</span>
                </div>
                <div class="ticket-perf"></div>
                <div class="ticket-body">
                    <span class="tag offer">Offer</span>
                    <div class="ticket-title">Chess Strategy</div>
                    <div class="ticket-desc">Openings, tactics, and endgames.</div>
                </div>
            </div>
        </div>
    </section>

    <section class="how-it-works" id="how">
        <h2>How a trade works</h2>
        <div class="steps">
            <div class="panel step">
                <span class="num">01</span>
                <h3>List two sides</h3>
                <p>Post a skill you can teach and a skill you want to learn. Each becomes its own trade ticket.</p>
            </div>
            <div class="panel step">
                <span class="num">02</span>
                <h3>Get matched</h3>
                <p>SkillSwap flags mutual matches automatically — when what you offer is what someone wants, and vice versa.</p>
            </div>
            <div class="panel step">
                <span class="num">03</span>
                <h3>Send a request</h3>
                <p>Propose a trade. The other person accepts, rejects, or counters — no payment, just a conversation.</p>
            </div>
            <div class="panel step">
                <span class="num">04</span>
                <h3>Earn credits</h3>
                <p>Completed trades earn skill credits, which unlock lessons from people who don't need what you offer back.</p>
            </div>
        </div>
    </section>

    <footer class="site-footer">Micro-project · PHP &amp; MySQL · Built for CO5</footer>
</div>
</body>
</html>
