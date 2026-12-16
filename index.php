<?php
require_once __DIR__ . '/backend.php';

$valid_pages = ['home', 'about', 'dashboard', 'tips', 'contact'];
$page = $_GET['page'] ?? 'home';
if (!in_array($page, $valid_pages, true)) $page = 'home';

$is_logged_in = isset($_SESSION['user_id']);
$today_log = $is_logged_in ? getTodayWellness($conn, (int)$_SESSION['user_id']) : ['water_glasses' => 0, 'sleep_hours' => 0, 'steps' => 0, 'mood' => 'Happy'];
$recent_logs = ($is_logged_in && $page === 'dashboard') ? getRecentLogs($conn, (int)$_SESSION['user_id']) : [];
$weekly_stats = ($is_logged_in && $page === 'dashboard') ? getWeeklyStats($conn, (int)$_SESSION['user_id']) : null;
$tips_list = ($page === 'tips') ? getWellnessTips($conn) : [];
$recent_feedback = ($page === 'contact') ? getRecentFeedback($conn) : [];

$water_pct = min(100, (int)round(((int)$today_log['water_glasses'] / 8) * 100));
$sleep_pct = min(100, (int)round(((float)$today_log['sleep_hours'] / 8) * 100));
$steps_pct = min(100, (int)round(((int)$today_log['steps'] / 7000) * 100));
$mood_pct  = ($today_log['mood'] === 'Happy') ? 100 : (($today_log['mood'] === 'Neutral') ? 75 : 50);
$wellness_score = $is_logged_in ? (int)round(($water_pct * 0.3) + ($sleep_pct * 0.3) + ($steps_pct * 0.3) + ($mood_pct * 0.1)) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WellNest | Smart Daily Health & Wellness</title>
    <style>
        :root { --sage:#6B9080; --sage-dark:#4A6B5D; --mint:#EAF4F4; --mint-soft:#F6FFF8; --white:#FFFFFF; --text:#1B4332; --muted:#52796F; --border:#CCE3DE; --base-size:16px; }
        body.dark-mode { --sage:#74A892; --sage-dark:#52796F; --mint:#162621; --mint-soft:#0F1C18; --white:#1D312A; --text:#E8F3EE; --muted:#A3C4B8; --border:#2E4A40; }
        * { box-sizing:border-box; margin:0; padding:0; }
        html { font-size:var(--base-size); }
        body { font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; background:var(--mint-soft); color:var(--text); line-height:1.6; min-height:100vh; display:flex; flex-direction:column; }
        .utility-bar { background:var(--mint); border-bottom:1px solid var(--border); padding:6px 20px; font-size:0.85rem; }
        .utility-inner, .nav-container, .zen-inner { max-width:1080px; margin:0 auto; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
        .tool-group { display:flex; gap:6px; align-items:center; flex-wrap:wrap; }
        .tool-btn { background:var(--white); color:var(--text); border:1px solid var(--border); border-radius:6px; padding:4px 10px; cursor:pointer; font-size:0.82rem; font-weight:600; }
        .tool-btn:hover, .tool-btn.active-pill { background:var(--sage); color:#fff; border-color:var(--sage); }
        header { background:var(--white); border-bottom:1px solid var(--border); position:sticky; top:0; z-index:20; }
        .nav-container { padding:12px 20px; }
        .brand { font-size:1.35rem; font-weight:700; color:var(--text); text-decoration:none; }
        .nav-links { display:flex; gap:6px; list-style:none; flex-wrap:wrap; align-items:center; }
        .nav-links a { text-decoration:none; color:var(--text); padding:6px 13px; border-radius:8px; font-weight:500; }
        .nav-links a:hover, .nav-links a.active { background:var(--sage); color:#fff; }
        .zen-bar { background:var(--white); border-bottom:1px solid var(--border); padding:8px 20px; font-size:0.85rem; }
        main { max-width:1080px; width:100%; margin:24px auto; padding:0 20px; flex:1; }
        .hero { background:var(--mint); border:1px solid var(--border); border-radius:16px; padding:30px 26px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; gap:22px; flex-wrap:wrap; }
        .hero-text { flex:1 1 380px; }
        .hero h1 { font-size:1.95rem; margin-bottom:10px; }
        .hero p { color:var(--muted); margin-bottom:16px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:16px; margin-bottom:22px; }
        .two-col { display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:20px; margin-bottom:22px; }
        .card { background:var(--white); border:1px solid var(--border); border-radius:14px; padding:20px; }
        .card h3 { margin-bottom:6px; font-size:1.08rem; }
        .card p { color:var(--muted); font-size:0.93rem; }
        .stat-value { font-size:1.8rem; font-weight:700; color:var(--sage); margin:4px 0; }
        .badge { display:inline-block; background:var(--mint); color:var(--text); border:1px solid var(--border); padding:2px 10px; border-radius:999px; font-size:0.76rem; font-weight:600; margin-bottom:6px; }
        .progress-track { width:100%; height:8px; background:var(--mint); border-radius:99px; overflow:hidden; margin:8px 0 6px; border:1px solid var(--border); }
        .progress-fill { height:100%; background:var(--sage); border-radius:99px; }
        .advisor-box { background:var(--mint); border-left:4px solid var(--sage); border-radius:10px; padding:12px 16px; margin-bottom:20px; font-size:0.94rem; }
        .score-banner { background:var(--mint); border:1px solid var(--border); border-radius:14px; padding:16px 20px; margin-bottom:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; }
        .breath-wrap { display:flex; align-items:center; gap:18px; margin-top:10px; }
        .breath-circle { width:78px; height:78px; border-radius:50%; background:var(--mint); border:3px solid var(--sage); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.82rem; text-align:center; transition:transform 4s ease-in-out, background 1s; flex-shrink:0; }
        .breath-circle.expand { transform:scale(1.28); background:var(--sage); color:#fff; }
        .btn { display:inline-block; background:var(--sage); color:#fff; border:none; padding:9px 16px; border-radius:8px; font-size:0.92rem; font-weight:600; cursor:pointer; text-decoration:none; }
        .btn:hover { background:var(--sage-dark); }
        .btn-outline { background:transparent; color:var(--text); border:1px solid var(--sage); padding:8px 14px; border-radius:8px; font-weight:600; cursor:pointer; text-decoration:none; font-size:0.88rem; }
        .btn-outline:hover { background:var(--sage); color:#fff; }
        .btn-danger { background:transparent; color:#b02a37; border:1px solid #f1aeb5; padding:2px 8px; border-radius:6px; cursor:pointer; font-size:0.8rem; }
        .form-group { margin-bottom:12px; }
        .form-group label { display:block; font-weight:600; margin-bottom:4px; font-size:0.9rem; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:9px 11px; border:1px solid var(--border); border-radius:8px; background:var(--mint-soft); color:var(--text); font-size:0.94rem; }
        .flash { padding:12px 16px; border-radius:10px; margin-bottom:18px; font-weight:500; }
        .flash.success { background:#D8F3DC; color:#1B4332; border:1px solid #95D5B2; }
        .flash.error { background:#F8D7DA; color:#842029; border:1px solid #F5C2C7; }
        .filter-bar { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:16px; }
        table { width:100%; border-collapse:collapse; margin-top:8px; font-size:0.88rem; }
        th, td { text-align:left; padding:8px 10px; border-bottom:1px solid var(--border); }
        th { background:var(--mint); }
        .toast-popup { position:fixed; bottom:22px; right:22px; background:var(--white); color:var(--text); border:2px solid var(--sage); border-radius:12px; padding:14px 18px; box-shadow:0 8px 24px rgba(0,0,0,0.15); z-index:999; max-width:320px; display:none; }
        footer { background:var(--white); border-top:1px solid var(--border); text-align:center; padding:16px; font-size:0.88rem; color:var(--muted); margin-top:auto; }
        @media (max-width:768px) { .nav-container { flex-direction:column; align-items:flex-start; } .hero h1 { font-size:1.55rem; } }
    </style>
</head>
<body>

<!-- Top Accessibility & Hindi/English Bar -->
<div class="utility-bar">
    <div class="utility-inner">
        <span data-i18n="tagline">🌿 Simple Daily Wellness Companion</span>
        <div class="tool-group">
            <button type="button" class="tool-btn" onclick="changeFontSize(-1)">A-</button>
            <button type="button" class="tool-btn" onclick="changeFontSize(0)">A</button>
            <button type="button" class="tool-btn" onclick="changeFontSize(1)">A+</button>
            <button type="button" class="tool-btn" id="themeBtn" onclick="toggleDarkMode()">🌙 Dark</button>
            <button type="button" class="tool-btn" onclick="toggleLanguage()">हिंदी / EN</button>
        </div>
    </div>
</div>

<!-- Main Navigation -->
<header>
    <div class="nav-container">
        <a href="index.php?page=home" class="brand">🌱 WellNest</a>
        <ul class="nav-links">
            <li><a href="index.php?page=home" class="<?= $page === 'home' ? 'active' : '' ?>" data-i18n="nav_home">Home</a></li>
            <li><a href="index.php?page=about" class="<?= $page === 'about' ? 'active' : '' ?>" data-i18n="nav_about">About</a></li>
            <li><a href="index.php?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>" data-i18n="nav_dashboard">Dashboard</a></li>
            <li><a href="index.php?page=tips" class="<?= $page === 'tips' ? 'active' : '' ?>" data-i18n="nav_tips">Wellness Tips</a></li>
            <li><a href="index.php?page=contact" class="<?= $page === 'contact' ? 'active' : '' ?>" data-i18n="nav_contact">Contact</a></li>
            <?php if ($is_logged_in): ?>
                <li><a href="backend.php?action=logout" class="btn-outline" data-i18n="nav_logout">Logout</a></li>
            <?php endif; ?>
        </ul>
    </div>
</header>

<!-- Persistent Zen Soundscape & Smart Reminder Studio Bar -->
<div class="zen-bar">
    <div class="zen-inner">
        <div class="tool-group">
            <strong data-i18n="zen_label">🎵 Zen Audio:</strong>
            <button type="button" class="tool-btn zen-btn" onclick="playZen('rain', this)">🌧️ Rain</button>
            <button type="button" class="tool-btn zen-btn" onclick="playZen('ocean', this)">🌊 Ocean</button>
            <button type="button" class="tool-btn zen-btn" onclick="playZen('calm', this)">🧘 432Hz Calm</button>
            <button type="button" class="tool-btn" onclick="stopZen()">⏹️ Stop</button>
            <input type="range" id="zenVol" min="0.05" max="0.5" step="0.05" value="0.2" onchange="updateVolume(this.value)" title="Volume" style="width:70px; accent-color:var(--sage);">
        </div>
        <div class="tool-group">
            <button type="button" class="tool-btn" id="remBtn" onclick="toggleReminders()">🔔 30m Water Reminder: OFF</button>
            <button type="button" class="tool-btn" onclick="sendWellnessNotification(true)" title="Demo live desktop & toast alert">⚡ Test Alert</button>
        </div>
    </div>
</div>

<!-- On-Screen Notification Toast (Guaranteed visible during demos) -->
<div id="wellnessToast" class="toast-popup">
    <strong id="toastTitle">💧 WellNest Reminder</strong>
    <p id="toastBody" style="font-size:0.88rem; margin-top:4px; color:var(--muted);"></p>
</div>

<main>
    <?php if (!empty($_SESSION['flash_msg'])): ?>
        <div class="flash <?= htmlspecialchars($_SESSION['flash_type'] ?? 'success') ?>"><?= htmlspecialchars($_SESSION['flash_msg']) ?></div>
        <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <?php if ($page === 'home' || $page === 'dashboard'): ?>
        <!-- Smart Eco-Wellness Advisor (Combines Live API + User MySQL Goals) -->
        <div class="advisor-box" id="ecoAdvisor">
            🌿 <strong>Smart Eco-Wellness Advisor:</strong> Analyzing live outdoor air quality &amp; your daily wellness goals...
        </div>
    <?php endif; ?>

    <?php if ($page === 'home'): ?>
        <section class="hero">
            <div class="hero-text">
                <span class="badge" data-i18n="hero_badge">Holistic Daily Tracker</span>
                <h1 data-i18n="hero_title">Build Healthy Habits, One Day at a Time</h1>
                <p data-i18n="hero_desc">Track hydration, sleep, steps, and mood with calming Web-Audio soundscapes, smart reminders, and live environmental air quality.</p>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="index.php?page=dashboard" class="btn" data-i18n="hero_cta">Open Wellness Dashboard</a>
                    <a href="index.php?page=tips" class="btn-outline" data-i18n="nav_tips">Wellness Tips</a>
                </div>
            </div>

            <div class="card" style="min-width:280px; flex:0 1 340px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <span class="badge" style="margin-bottom:0;">Live Open-Meteo API</span>
                    <select id="citySelect" onchange="changeCity(this.value)" style="padding:3px 6px; border-radius:6px; border:1px solid var(--border); background:var(--mint-soft); color:var(--text); font-size:0.8rem;">
                        <option value="gandhinagar">Gandhinagar</option>
                        <option value="ahmedabad">Ahmedabad</option>
                        <option value="mumbai">Mumbai</option>
                        <option value="delhi">New Delhi</option>
                        <option value="bengaluru">Bengaluru</option>
                    </select>
                </div>
                <h3 data-i18n="aqi_title">🌬️ Air Quality &amp; Weather</h3>
                <div id="aqiValue" class="stat-value">Loading...</div>
                <p id="aqiStatus">Fetching real-time data...</p>
                <p id="aqiDetails" style="font-size:0.84rem; margin-top:5px; font-weight:600;"></p>
                <button type="button" class="tool-btn" style="margin-top:8px;" onclick="useMyLocation()" data-i18n="aqi_locate">📍 Use My Location</button>
            </div>
        </section>

        <div class="two-col">
            <div class="card">
                <span class="badge">Mindfulness Tool</span>
                <h3>🫁 1-Minute Box-Breathing Pacer (4-4-4-4)</h3>
                <p>Pair with <strong>🌧️ Rain</strong> or <strong>🧘 432Hz Calm</strong> above to lower study or work stress in 60 seconds.</p>
                <div class="breath-wrap">
                    <div id="breathCircle" class="breath-circle">Ready</div>
                    <div>
                        <p id="breathInstruction" style="font-weight:600; color:var(--text); margin-bottom:8px;">Click Start to begin guided 4-second breathing cycles.</p>
                        <button type="button" class="btn" id="breathBtn" onclick="toggleBreathing()">▶️ Start Breathing</button>
                    </div>
                </div>
            </div>
            <div class="card">
                <span class="badge">Why WellNest Stands Out</span>
                <h3>✨ Smart, Offline-Ready &amp; Accessible</h3>
                <p style="margin-bottom:8px;">• <strong>Eco-Aware Coaching:</strong> Matches your remaining MySQL steps with live outdoor AQI.</p>
                <p style="margin-bottom:8px;">• <strong>Zero-Download Zen Audio:</strong> Synthesizes soothing rain &amp; ocean waves right in the browser.</p>
                <p>• <strong>Inclusive by Design:</strong> Instant Hindi/English toggle, Dark Mode, font scaling &amp; CSV export.</p>
            </div>
        </div>

    <?php elseif ($page === 'about'): ?>
        <div class="card" style="margin-bottom:20px;">
            <span class="badge" data-i18n="nav_about">About</span>
            <h1 style="margin-bottom:10px;" data-i18n="about_title">About WellNest</h1>
            <p style="margin-bottom:12px;" data-i18n="about_p1">WellNest is a clean, beginner-friendly health and wellness web app designed to help students and professionals build sustainable daily habits without overwhelming complexity.</p>
            <p data-i18n="about_p2">By uniting daily MySQL habit logs (hydration, sleep, steps, mood) with real-time Open-Meteo environmental data, Web-Audio soundscapes, and desktop reminders, WellNest turns passive tracking into actionable daily self-care.</p>
        </div>
        <div class="grid">
            <div class="card"><h3>🎯 <span data-i18n="about_mission">Our Mission</span></h3><p>Make physical and mental wellness effortless, accessible, and bilingual (English &amp; Hindi).</p></div>
            <div class="card"><h3>🔒 <span data-i18n="about_privacy">Secure &amp; Private</span></h3><p>Built with PHP session security, Bcrypt password hashing, prepared SQL queries, and 1-click CSV export.</p></div>
            <div class="card"><h3>🌍 <span data-i18n="about_env">Eco-Health Fusion</span></h3><p>Protects outdoor exercisers by checking real-time PM2.5, AQI, and heat levels automatically.</p></div>
        </div>

    <?php elseif ($page === 'dashboard'): ?>
        <?php if (!$is_logged_in): ?>
            <h1 style="margin-bottom:6px;" data-i18n="auth_heading">Sign In to Your Wellness Dashboard</h1>
            <p style="color:var(--muted); margin-bottom:18px;" data-i18n="auth_sub">Create an account or log in to save habits, view your Wellness Score, and unlock personalized AQI advice.</p>
            <div class="two-col">
                <div class="card">
                    <h3 data-i18n="login_title">🔑 Login</h3>
                    <form method="POST" action="backend.php" style="margin-top:12px;">
                        <input type="hidden" name="action" value="login">
                        <div class="form-group"><label data-i18n="label_email">Email Address</label><input type="email" name="email" required placeholder="you@example.com"></div>
                        <div class="form-group"><label data-i18n="label_password">Password</label><input type="password" name="password" required placeholder="••••••••"></div>
                        <button type="submit" class="btn" data-i18n="btn_login">Login</button>
                    </form>
                </div>
                <div class="card">
                    <h3 data-i18n="signup_title">🌱 Create New Account</h3>
                    <form method="POST" action="backend.php" style="margin-top:12px;">
                        <input type="hidden" name="action" value="signup">
                        <div class="form-group"><label data-i18n="label_name">Full Name</label><input type="text" name="name" required placeholder="Mann Chavda"></div>
                        <div class="form-group"><label data-i18n="label_email">Email Address</label><input type="email" name="email" required placeholder="you@example.com"></div>
                        <div class="form-group"><label data-i18n="label_password">Password (min 6 chars)</label><input type="password" name="password" minlength="6" required placeholder="At least 6 characters"></div>
                        <button type="submit" class="btn" data-i18n="btn_signup">Sign Up</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                <div>
                    <h1><span data-i18n="dash_welcome">Hello,</span> <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h1>
                    <p style="color:var(--muted);"><span data-i18n="dash_date">Today's Summary</span> (<?= date('d M Y') ?>)</p>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <form method="POST" action="backend.php" style="display:inline;"><input type="hidden" name="action" value="add_water"><button type="submit" class="btn" data-i18n="btn_quick_water">💧 +1 Water</button></form>
                    <form method="POST" action="backend.php" style="display:inline;"><input type="hidden" name="action" value="remove_water"><button type="submit" class="btn-outline">-1</button></form>
                    <a href="backend.php?action=export_csv" class="btn-outline" data-i18n="btn_export">📥 Export CSV</a>
                </div>
            </div>

            <div class="score-banner">
                <div style="flex:1 1 250px;">
                    <span class="badge" data-i18n="score_badge">Daily Wellness Score</span>
                    <h3><?= $wellness_score ?>% — <?= $wellness_score >= 80 ? '🌟 Optimal Day!' : ($wellness_score >= 50 ? '👍 Steady Progress' : '🌱 Keep Going!') ?></h3>
                    <div class="progress-track" style="max-width:340px;"><div class="progress-fill" style="width:<?= $wellness_score ?>%;"></div></div>
                </div>
                <div style="display:flex; gap:16px; flex-wrap:wrap; font-size:0.88rem;">
                    <div><strong>📅 7-Day Logs:</strong> <?= (int)$weekly_stats['days_logged'] ?></div>
                    <div><strong>💧 Avg Water:</strong> <?= htmlspecialchars($weekly_stats['avg_water']) ?></div>
                    <div><strong>😴 Avg Sleep:</strong> <?= htmlspecialchars($weekly_stats['avg_sleep']) ?>h</div>
                    <div><strong>👟 Avg Steps:</strong> <?= number_format((int)$weekly_stats['avg_steps']) ?></div>
                </div>
            </div>

            <div class="grid">
                <div class="card"><h3 data-i18n="feat_water">Water Tracker</h3><div class="stat-value"><?= (int)$today_log['water_glasses'] ?> <small style="font-size:0.88rem;">/ 8 glasses</small></div><div class="progress-track"><div class="progress-fill" style="width:<?= $water_pct ?>%;"></div></div><p><?= $water_pct ?>% of daily goal</p></div>
                <div class="card"><h3 data-i18n="feat_sleep">Sleep Monitor</h3><div class="stat-value"><?= htmlspecialchars($today_log['sleep_hours']) ?> <small style="font-size:0.88rem;">/ 8 hrs</small></div><div class="progress-track"><div class="progress-fill" style="width:<?= $sleep_pct ?>%;"></div></div><p><?= $sleep_pct ?>% of rest goal</p></div>
                <div class="card"><h3 data-i18n="feat_steps">Steps Counter</h3><div class="stat-value"><?= number_format((int)$today_log['steps']) ?></div><div class="progress-track"><div class="progress-fill" style="width:<?= $steps_pct ?>%;"></div></div><p><?= $steps_pct ?>% of 7,000 steps</p></div>
                <div class="card"><h3 data-i18n="feat_mood">Mood Check-In</h3><div class="stat-value"><?php $m=['Happy'=>'😊 Happy','Neutral'=>'😐 Neutral','Sad'=>'😔 Sad']; echo $m[$today_log['mood']] ?? '😊 Happy'; ?></div><div class="progress-track"><div class="progress-fill" style="width:<?= $mood_pct ?>%;"></div></div><p>Mindfulness &amp; breathing below</p></div>
            </div>

            <div class="two-col">
                <div class="card">
                    <h3 data-i18n="form_log_title">📝 Log / Update Today's Habits</h3>
                    <form method="POST" action="backend.php" style="margin-top:12px;">
                        <input type="hidden" name="action" value="save_wellness">
                        <div class="form-group"><label data-i18n="label_water">Water Intake (Glasses)</label><input type="number" name="water_glasses" min="0" max="30" value="<?= (int)$today_log['water_glasses'] ?>" required></div>
                        <div class="form-group"><label data-i18n="label_sleep">Sleeping Hours</label><input type="number" name="sleep_hours" step="0.5" min="0" max="24" value="<?= htmlspecialchars($today_log['sleep_hours']) ?>" required></div>
                        <div class="form-group"><label data-i18n="label_steps">Daily Steps</label><input type="number" name="steps" min="0" max="100000" value="<?= (int)$today_log['steps'] ?>" required></div>
                        <div class="form-group">
                            <label data-i18n="label_mood">Mood Selector</label>
                            <select name="mood">
                                <option value="Happy" <?= $today_log['mood'] === 'Happy' ? 'selected' : '' ?>>😊 Happy</option>
                                <option value="Neutral" <?= $today_log['mood'] === 'Neutral' ? 'selected' : '' ?>>😐 Neutral</option>
                                <option value="Sad" <?= $today_log['mood'] === 'Sad' ? 'selected' : '' ?>>😔 Sad</option>
                            </select>
                        </div>
                        <button type="submit" class="btn" data-i18n="btn_save_log">Save Today's Log</button>
                    </form>
                </div>

                <div class="card">
                    <h3 data-i18n="history_title">📅 Recent Wellness Logs</h3>
                    <?php if (empty($recent_logs)): ?>
                        <p style="margin-top:10px;">No logs yet. Save today's habits on the left!</p>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead><tr><th>Date</th><th>💧</th><th>😴</th><th>👟</th><th>Mood</th><th>Del</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recent_logs as $log): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($log['log_date']) ?></td>
                                            <td><?= (int)$log['water_glasses'] ?></td>
                                            <td><?= htmlspecialchars($log['sleep_hours']) ?>h</td>
                                            <td><?= number_format((int)$log['steps']) ?></td>
                                            <td><?= htmlspecialchars($log['mood']) ?></td>
                                            <td>
                                                <form method="POST" action="backend.php" onsubmit="return confirm('Delete log?');" style="display:inline;">
                                                    <input type="hidden" name="action" value="delete_log">
                                                    <input type="hidden" name="log_date" value="<?= htmlspecialchars($log['log_date']) ?>">
                                                    <button type="submit" class="btn-danger">🗑️</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <!-- Quick Box Breathing on Dashboard too -->
                    <div style="margin-top:18px; padding-top:14px; border-top:1px solid var(--border);">
                        <h3>🫁 Quick Stress-Relief Breather</h3>
                        <div class="breath-wrap">
                            <div id="breathCircle" class="breath-circle">Ready</div>
                            <div>
                                <p id="breathInstruction" style="font-size:0.88rem; margin-bottom:6px;">Take a 1-minute guided breathing break.</p>
                                <button type="button" class="btn-outline" id="breathBtn" onclick="toggleBreathing()">▶️ Start Breathing</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($page === 'tips'): ?>
        <h1 style="margin-bottom:6px;" data-i18n="tips_heading">Daily Wellness Tips</h1>
        <p style="color:var(--muted); margin-bottom:14px;" data-i18n="tips_sub">Filter by category or search practical habits stored in MySQL.</p>
        <div class="filter-bar">
            <button type="button" class="tool-btn active-pill" onclick="filterTips('All', this)">All</button>
            <button type="button" class="tool-btn" onclick="filterTips('Hydration', this)">💧 Hydration</button>
            <button type="button" class="tool-btn" onclick="filterTips('Sleep', this)">😴 Sleep</button>
            <button type="button" class="tool-btn" onclick="filterTips('Movement', this)">👟 Movement</button>
            <button type="button" class="tool-btn" onclick="filterTips('Mindfulness', this)">🧘 Mindfulness</button>
            <button type="button" class="tool-btn" onclick="filterTips('Nutrition', this)">🥗 Nutrition</button>
            <button type="button" class="tool-btn" onclick="filterTips('Environment', this)">🌍 Environment</button>
            <input type="text" id="tipSearch" onkeyup="searchTips()" placeholder="🔍 Search tips..." style="margin-left:auto; padding:6px 12px; border:1px solid var(--border); border-radius:8px; background:var(--white); color:var(--text);">
        </div>
        <div class="grid">
            <?php foreach ($tips_list as $tip): ?>
                <div class="card tip-card" data-category="<?= htmlspecialchars($tip['category']) ?>">
                    <span class="badge"><?= htmlspecialchars($tip['category']) ?></span>
                    <h3><?= htmlspecialchars($tip['title']) ?></h3>
                    <p><?= htmlspecialchars($tip['description']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($is_logged_in): ?>
            <div class="card" style="max-width:580px;">
                <h3>➕ Share a Community Wellness Tip</h3>
                <form method="POST" action="backend.php" style="margin-top:10px;">
                    <input type="hidden" name="action" value="add_tip">
                    <div class="form-group"><label>Category</label><select name="category"><option>Hydration</option><option>Sleep</option><option>Movement</option><option>Mindfulness</option><option>Nutrition</option><option>Environment</option></select></div>
                    <div class="form-group"><label>Tip Title</label><input type="text" name="title" maxlength="120" required placeholder="e.g., 20-20-20 Eye Care Rule"></div>
                    <div class="form-group"><label>Description</label><textarea name="description" rows="2" required placeholder="Every 20 mins, look 20 feet away for 20 seconds..."></textarea></div>
                    <button type="submit" class="btn">Save Tip to MySQL</button>
                </form>
            </div>
        <?php endif; ?>

    <?php elseif ($page === 'contact'): ?>
        <div class="two-col">
            <div class="card">
                <h1 style="margin-bottom:6px;" data-i18n="contact_heading">Send Us Feedback</h1>
                <p style="margin-bottom:14px;" data-i18n="contact_sub">Share your thoughts—saved directly into the MySQL feedback table.</p>
                <form method="POST" action="backend.php">
                    <input type="hidden" name="action" value="contact">
                    <div class="form-group"><label data-i18n="label_name">Full Name</label><input type="text" name="name" required value="<?= $is_logged_in ? htmlspecialchars($_SESSION['user_name']) : '' ?>"></div>
                    <div class="form-group"><label data-i18n="label_email">Email Address</label><input type="email" name="email" required placeholder="you@example.com"></div>
                    <div class="form-group"><label data-i18n="label_message">Message / Feedback</label><textarea name="message" rows="4" required placeholder="Write your feedback..."></textarea></div>
                    <button type="submit" class="btn" data-i18n="btn_send_feedback">Submit Feedback</button>
                </form>
            </div>
            <div class="card">
                <h3>💬 Recent Community Feedback</h3>
                <p style="margin-bottom:10px;">Live entries from MySQL:</p>
                <?php if (empty($recent_feedback)): ?>
                    <p>No feedback submitted yet—add the first note!</p>
                <?php else: ?>
                    <?php foreach ($recent_feedback as $fb): ?>
                        <div style="border-bottom:1px solid var(--border); padding:9px 0;">
                            <strong><?= htmlspecialchars($fb['name']) ?></strong> <small style="color:var(--muted);"><?= htmlspecialchars($fb['submitted_on']) ?></small>
                            <p style="margin-top:2px;"><?= htmlspecialchars($fb['message']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<footer>
    <span data-i18n="footer_text">© 2026 WellNest — Core PHP, MySQL, Web Audio &amp; Open-Meteo API</span>
</footer>

<script>
const userState = {
    loggedIn: <?= $is_logged_in ? 'true' : 'false' ?>,
    water: <?= (int)$today_log['water_glasses'] ?>,
    steps: <?= (int)$today_log['steps'] ?>
};

const translations = {
    en: {
        tagline:"🌿 Simple Daily Wellness Companion", zen_label:"🎵 Zen Audio:",
        nav_home:"Home", nav_about:"About", nav_dashboard:"Dashboard", nav_tips:"Wellness Tips", nav_contact:"Contact", nav_logout:"Logout",
        hero_badge:"Holistic Daily Tracker", hero_title:"Build Healthy Habits, One Day at a Time",
        hero_desc:"Track hydration, sleep, steps, and mood with calming Web-Audio soundscapes, smart reminders, and live environmental air quality.",
        hero_cta:"Open Wellness Dashboard", aqi_title:"🌬️ Air Quality & Weather", aqi_locate:"📍 Use My Location",
        about_title:"About WellNest", auth_heading:"Sign In to Your Wellness Dashboard",
        login_title:"🔑 Login", signup_title:"🌱 Create New Account",
        label_name:"Full Name", label_email:"Email Address", label_password:"Password", label_message:"Message / Feedback",
        btn_login:"Login", btn_signup:"Sign Up", dash_welcome:"Hello,", dash_date:"Today's Summary",
        btn_quick_water:"💧 +1 Water", btn_export:"📥 Export CSV", score_badge:"Daily Wellness Score",
        feat_water:"Water Tracker", feat_sleep:"Sleep Monitor", feat_steps:"Steps Counter", feat_mood:"Mood Check-In",
        form_log_title:"📝 Log / Update Today's Habits", label_water:"Water Intake (Glasses)", label_sleep:"Sleeping Hours", label_steps:"Daily Steps", label_mood:"Mood Selector",
        btn_save_log:"Save Today's Log", history_title:"📅 Recent Wellness Logs",
        tips_heading:"Daily Wellness Tips", tips_sub:"Filter by category or search practical habits stored in MySQL.",
        contact_heading:"Send Us Feedback", btn_send_feedback:"Submit Feedback",
        footer_text:"© 2026 WellNest — Core PHP, MySQL, Web Audio & Open-Meteo API"
    },
    hi: {
        tagline:"🌿 सरल दैनिक स्वास्थ्य साथी", zen_label:"🎵 ज़ेन संगीत:",
        nav_home:"होम", nav_about:"हमारे बारे में", nav_dashboard:"डैशबोर्ड", nav_tips:"स्वास्थ्य सुझाव", nav_contact:"संपर्क करें", nav_logout:"लॉगआउट",
        hero_badge:"संपूर्ण दैनिक ट्रैकर", hero_title:"हर दिन स्वस्थ आदतें बनाएं",
        hero_desc:"शांत ध्वनि, स्मार्ट रिमाइंडर और लाइव वायु गुणवत्ता के साथ पानी, नींद, कदम और मूड ट्रैक करें।",
        hero_cta:"डैशबोर्ड खोलें", aqi_title:"🌬️ वायु गुणवत्ता और मौसम", aqi_locate:"📍 मेरा स्थान चुनें",
        about_title:"वेलनेस्ट के बारे में", auth_heading:"अपने वेलनेस डैशबोर्ड में लॉगिन करें",
        login_title:"🔑 लॉगिन करें", signup_title:"🌱 नया खाता बनाएं",
        label_name:"पूरा नाम", label_email:"ईमेल पता", label_password:"पासवर्ड", label_message:"संदेश / सुझाव",
        btn_login:"लॉगिन", btn_signup:"साइन अप", dash_welcome:"नमस्ते,", dash_date:"आज का सारांश",
        btn_quick_water:"💧 +1 पानी", btn_export:"📥 CSV डाउनलोड", score_badge:"दैनिक वेलनेस स्कोर",
        feat_water:"पानी ट्रैकर", feat_sleep:"नींद मॉनिटर", feat_steps:"कदम काउंटर", feat_mood:"मूड चयन",
        form_log_title:"📝 आज की आदतें दर्ज करें", label_water:"पानी (गिलास)", label_sleep:"नींद के घंटे", label_steps:"दैनिक कदम", label_mood:"मूड चुनें",
        btn_save_log:"आज का रिकॉर्ड सहेजें", history_title:"📅 हाल के रिकॉर्ड",
        tips_heading:"दैनिक स्वास्थ्य सुझाव", tips_sub:"श्रेणी चुनें या उपयोगी स्वास्थ्य टिप्स खोजें।",
        contact_heading:"अपना सुझाव भेजें", btn_send_feedback:"सुझाव भेजें",
        footer_text:"© 2026 WellNest — Core PHP, MySQL, Web Audio और Open-Meteo API"
    }
};

const cities = { gandhinagar:[23.2156,72.6369,'Gandhinagar'], ahmedabad:[23.0225,72.5714,'Ahmedabad'], mumbai:[19.0760,72.8777,'Mumbai'], delhi:[28.6139,77.2090,'New Delhi'], bengaluru:[12.9716,77.5946,'Bengaluru'] };
let currentLang = localStorage.getItem('wellnest_lang') || 'en';
let currentFontSize = parseInt(localStorage.getItem('wellnest_font') || '16', 10);
let isDark = localStorage.getItem('wellnest_dark') === 'true';
let activeCategory = 'All';

function applyLanguage() {
    document.querySelectorAll('[data-i18n]').forEach(el => {
        const k = el.getAttribute('data-i18n');
        if (translations[currentLang]?.[k]) el.textContent = translations[currentLang][k];
    });
}
function toggleLanguage() { currentLang = currentLang === 'en' ? 'hi' : 'en'; localStorage.setItem('wellnest_lang', currentLang); applyLanguage(); }
function changeFontSize(s) { currentFontSize = s === 0 ? 16 : Math.min(20, Math.max(14, currentFontSize + s * 2)); document.documentElement.style.setProperty('--base-size', currentFontSize + 'px'); localStorage.setItem('wellnest_font', currentFontSize); }
function applyTheme() { document.body.classList.toggle('dark-mode', isDark); document.getElementById('themeBtn').textContent = isDark ? '☀️ Light' : '🌙 Dark'; }
function toggleDarkMode() { isDark = !isDark; localStorage.setItem('wellnest_dark', isDark); applyTheme(); }

// 1. Offline Web Audio Zen Soundscape Synthesizer
let audioCtx = null, masterGain = null, activeNodes = [];
function stopZen() {
    activeNodes.forEach(n => { try { n.stop && n.stop(); n.disconnect && n.disconnect(); } catch(e){} });
    activeNodes = [];
    document.querySelectorAll('.zen-btn').forEach(b => b.classList.remove('active-pill'));
}
function updateVolume(val) { if (masterGain) masterGain.gain.value = parseFloat(val); }
function playZen(type, btn) {
    stopZen();
    if (btn) btn.classList.add('active-pill');
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    if (audioCtx.state === 'suspended') audioCtx.resume();
    masterGain = audioCtx.createGain();
    masterGain.gain.value = parseFloat(document.getElementById('zenVol').value || 0.2);
    masterGain.connect(audioCtx.destination);

    if (type === 'calm') {
        [216, 432, 648].forEach((freq, idx) => {
            const osc = audioCtx.createOscillator();
            const g = audioCtx.createGain();
            osc.type = 'sine'; osc.frequency.value = freq;
            g.gain.value = idx === 0 ? 0.45 : 0.2;
            osc.connect(g); g.connect(masterGain); osc.start();
            activeNodes.push(osc, g);
        });
    } else {
        const bufferSize = audioCtx.sampleRate * 2;
        const buffer = audioCtx.createBuffer(1, bufferSize, audioCtx.sampleRate);
        const data = buffer.getChannelData(0);
        let lastOut = 0;
        for (let i = 0; i < bufferSize; i++) {
            const white = Math.random() * 2 - 1;
            data[i] = (lastOut + (0.04 * white)) / 1.04;
            lastOut = data[i]; data[i] *= 2.5;
        }
        const noise = audioCtx.createBufferSource();
        noise.buffer = buffer; noise.loop = true;
        const filter = audioCtx.createBiquadFilter();
        filter.type = 'lowpass';
        filter.frequency.value = type === 'rain' ? 950 : 420;
        noise.connect(filter); filter.connect(masterGain); noise.start();
        activeNodes.push(noise, filter);

        if (type === 'ocean') {
            const lfo = audioCtx.createOscillator();
            const lfoGain = audioCtx.createGain();
            lfo.frequency.value = 0.14; lfoGain.gain.value = 280;
            lfo.connect(lfoGain); lfoGain.connect(filter.frequency); lfo.start();
            activeNodes.push(lfo, lfoGain);
        }
    }
}

// 2. Smart Desktop & Toast Notifications
let remTimer = null;
let remOn = localStorage.getItem('wellnest_rem') === 'true';
function showToast(title, body) {
    const t = document.getElementById('wellnessToast');
    document.getElementById('toastTitle').textContent = title;
    document.getElementById('toastBody').textContent = body;
    t.style.display = 'block';
    setTimeout(() => { t.style.display = 'none'; }, 5500);
}
function sendWellnessNotification(isTest = false) {
    const remWater = Math.max(0, 8 - userState.water);
    const title = isTest ? "🌱 WellNest Live Reminder" : "💧 Time to Hydrate & Stretch!";
    const body = userState.loggedIn
        ? `You have ${remWater} glass(es) left to reach 8 today. Take a quick sip and relax your shoulders!`
        : "Take a sip of water, blink deeply, and stretch your neck for 15 seconds!";
    showToast(title, body);
    if ("Notification" in window) {
        if (Notification.permission === "granted") {
            new Notification(title, { body });
        } else if (Notification.permission !== "denied") {
            Notification.requestPermission().then(p => { if (p === "granted") new Notification(title, { body }); });
        }
    }
}
function updateRemUI() {
    const btn = document.getElementById('remBtn');
    if (btn) {
        btn.textContent = remOn ? "🔔 30m Reminder: ON" : "🔔 30m Reminder: OFF";
        btn.classList.toggle('active-pill', remOn);
    }
    if (remTimer) clearInterval(remTimer);
    if (remOn) remTimer = setInterval(() => sendWellnessNotification(false), 1800000);
}
function toggleReminders() {
    remOn = !remOn;
    localStorage.setItem('wellnest_rem', remOn);
    if (remOn && "Notification" in window && Notification.permission === "default") Notification.requestPermission();
    updateRemUI();
    if (remOn) showToast("🔔 Smart Reminders Enabled", "WellNest will remind you every 30 minutes to hydrate and stretch.");
}

// 3. Interactive 4-4-4-4 Box Breathing Pacer
let breathInterval = null, breathStep = 0;
function toggleBreathing() {
    const circle = document.getElementById('breathCircle');
    const text = document.getElementById('breathInstruction');
    const btn = document.getElementById('breathBtn');
    if (!circle) return;
    if (breathInterval) {
        clearInterval(breathInterval); breathInterval = null;
        circle.classList.remove('expand'); circle.textContent = 'Ready';
        text.textContent = 'Session paused. Click Start anytime.';
        btn.textContent = '▶️ Start Breathing';
        return;
    }
    btn.textContent = '⏹️ Stop Breathing';
    const phases = [
        { label:'Inhale', msg:'Inhale slowly through your nose (4s)...', expand:true },
        { label:'Hold',   msg:'Hold gently and relax your jaw (4s)...', expand:true },
        { label:'Exhale', msg:'Exhale softly through your mouth (4s)...', expand:false },
        { label:'Hold',   msg:'Rest calmly before the next breath (4s)...', expand:false }
    ];
    const runPhase = () => {
        const p = phases[breathStep % 4];
        circle.textContent = p.label;
        text.textContent = p.msg;
        circle.classList.toggle('expand', p.expand);
        breathStep++;
    };
    breathStep = 0; runPhase();
    breathInterval = setInterval(runPhase, 4000);
}

// 4. Tips Filter & Search
function filterTips(cat, btn) {
    activeCategory = cat;
    document.querySelectorAll('.filter-bar .tool-btn').forEach(b => b.classList.remove('active-pill'));
    if (btn) btn.classList.add('active-pill');
    searchTips();
}
function searchTips() {
    const q = (document.getElementById('tipSearch')?.value || '').toLowerCase();
    document.querySelectorAll('.tip-card').forEach(c => {
        c.style.display = ((activeCategory === 'All' || c.dataset.category === activeCategory) && c.textContent.toLowerCase().includes(q)) ? '' : 'none';
    });
}

// 5. Open-Meteo Dual API + Eco-Wellness Advisor
async function fetchAirQuality(lat = 23.2156, lon = 72.6369, label = 'Gandhinagar') {
    const valEl = document.getElementById('aqiValue');
    const statusEl = document.getElementById('aqiStatus');
    const detailEl = document.getElementById('aqiDetails');
    const advEl = document.getElementById('ecoAdvisor');
    try {
        const [aqiRes, wRes] = await Promise.all([
            fetch(`https://air-quality-api.open-meteo.com/v1/air-quality?latitude=${lat}&longitude=${lon}&current=us_aqi,pm2_5`),
            fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,relative_humidity_2m`)
        ]);
        const aqiData = await aqiRes.json();
        const wData = await wRes.json();
        const aqi = aqiData.current?.us_aqi ?? 50;
        const pm25 = aqiData.current?.pm2_5 ?? '--';
        const temp = wData.current?.temperature_2m ?? 28;
        const hum = wData.current?.relative_humidity_2m ?? '--';

        if (valEl) {
            valEl.textContent = `AQI ${aqi} • ${temp}°C`;
            statusEl.textContent = `${label}: ` + (aqi > 100 ? 'High AQI — Prefer indoor workouts.' : 'Clean Air — Safe for outdoor walks!');
            detailEl.textContent = `PM2.5: ${pm25} µg/m³  |  💧 Humidity: ${hum}%`;
        }
        if (advEl) {
            const remSteps = Math.max(0, 7000 - userState.steps);
            const heatNote = temp >= 33 ? ` It's warm (${temp}°C), so aim for +1 extra glass of water!` : '';
            if (!userState.loggedIn) {
                advEl.innerHTML = `🌿 <strong>Smart Eco-Wellness Advisor (${label}):</strong> Live AQI is <strong>${aqi}</strong> at <strong>${temp}°C</strong>. ` + (aqi <= 90 ? `Great outdoor air for a brisk 25-min walk!` : `Air is hazy today—indoor stretching is ideal.`) + ` <em>Log in on Dashboard for personalized step advice.</em>`;
            } else if (remSteps === 0) {
                advEl.innerHTML = `🌟 <strong>Eco-Wellness Advisor:</strong> Amazing! You hit your 7,000+ step goal today (${userState.steps.toLocaleString()} steps). Unwind with <strong>🌧️ Rain Audio</strong> above!${heatNote}`;
            } else if (aqi <= 95) {
                const mins = Math.max(5, Math.round(remSteps / 100));
                advEl.innerHTML = `🌿 <strong>Eco-Wellness Advisor (${label}):</strong> Outdoor AQI is <strong>${aqi} (Safe)</strong> at <strong>${temp}°C</strong> — a ~<strong>${mins}-minute outdoor walk</strong> will complete your remaining <strong>${remSteps.toLocaleString()} steps</strong>!${heatNote}`;
            } else {
                advEl.innerHTML = `⚠️ <strong>Eco-Wellness Advisor (${label}):</strong> Outdoor AQI is <strong>${aqi} (Elevated)</strong>. Complete your remaining <strong>${remSteps.toLocaleString()} steps</strong> indoors today to protect your lungs.${heatNote}`;
            }
        }
    } catch (e) {
        if (valEl) { valEl.textContent = 'Offline'; statusEl.textContent = 'Connect to internet for live AQI.'; }
        if (advEl) advEl.innerHTML = `🌿 <strong>Smart Eco-Wellness Advisor:</strong> Offline mode active — Zen Soundscapes, Breathing Pacer & MySQL Habit Tracking are 100% available!`;
    }
}
function changeCity(k) { if (cities[k]) fetchAirQuality(cities[k][0], cities[k][1], cities[k][2]); }
function useMyLocation() {
    if (!navigator.geolocation) return alert('Geolocation not supported.');
    navigator.geolocation.getCurrentPosition(p => fetchAirQuality(p.coords.latitude.toFixed(4), p.coords.longitude.toFixed(4), 'Your Area'));
}

document.documentElement.style.setProperty('--base-size', currentFontSize + 'px');
applyTheme(); applyLanguage(); updateRemUI(); fetchAirQuality();
</script>
</body>
</html>