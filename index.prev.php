<?php
require_once __DIR__ . '/backend.php';

$valid_pages = ['home', 'about', 'dashboard', 'tips', 'contact'];
$page = $_GET['page'] ?? 'home';
if (!in_array($page, $valid_pages, true)) {
    $page = 'home';
}

$is_logged_in = isset($_SESSION['user_id']);
$today_log = $is_logged_in ? getTodayWellness($conn, (int)$_SESSION['user_id']) : null;
$recent_logs = ($is_logged_in && $page === 'dashboard') ? getRecentLogs($conn, (int)$_SESSION['user_id']) : [];
$weekly_stats = ($is_logged_in && $page === 'dashboard') ? getWeeklyStats($conn, (int)$_SESSION['user_id']) : null;
$tips_list = ($page === 'tips') ? getWellnessTips($conn) : [];
$recent_feedback = ($page === 'contact') ? getRecentFeedback($conn) : [];

// Compute Daily Wellness Score (0 - 100%)
$water_pct = $is_logged_in ? min(100, (int)round(((int)$today_log['water_glasses'] / 8) * 100)) : 0;
$sleep_pct = $is_logged_in ? min(100, (int)round(((float)$today_log['sleep_hours'] / 8) * 100)) : 0;
$steps_pct = $is_logged_in ? min(100, (int)round(((int)$today_log['steps'] / 7000) * 100)) : 0;
$mood_pct  = $is_logged_in ? (($today_log['mood'] === 'Happy') ? 100 : (($today_log['mood'] === 'Neutral') ? 75 : 50)) : 0;
$wellness_score = $is_logged_in ? (int)round(($water_pct * 0.3) + ($sleep_pct * 0.3) + ($steps_pct * 0.3) + ($mood_pct * 0.1)) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WellNest | Simple Daily Health & Wellness</title>
    <style>
        :root {
            --sage: #6B9080;
            --sage-dark: #4A6B5D;
            --mint: #EAF4F4;
            --mint-soft: #F6FFF8;
            --white: #FFFFFF;
            --text: #1B4332;
            --muted: #52796F;
            --border: #CCE3DE;
            --base-size: 16px;
        }
        body.dark-mode {
            --sage: #74A892;
            --sage-dark: #52796F;
            --mint: #162621;
            --mint-soft: #0F1C18;
            --white: #1D312A;
            --text: #E8F3EE;
            --muted: #A3C4B8;
            --border: #2E4A40;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { font-size: var(--base-size); }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: var(--mint-soft);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .utility-bar { background: var(--mint); border-bottom: 1px solid var(--border); padding: 6px 20px; font-size: 0.875rem; }
        .utility-inner { max-width: 1080px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }
        .tool-group { display: flex; gap: 6px; align-items: center; }
        .tool-btn { background: var(--white); color: var(--text); border: 1px solid var(--border); border-radius: 6px; padding: 4px 10px; cursor: pointer; font-size: 0.82rem; font-weight: 600; }
        .tool-btn:hover, .tool-btn.active-pill { background: var(--sage); color: #fff; border-color: var(--sage); }
        header { background: var(--white); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
        .nav-container { max-width: 1080px; margin: 0 auto; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .brand { font-size: 1.4rem; font-weight: 700; color: var(--text); text-decoration: none; display: flex; align-items: center; gap: 8px; }
        .nav-links { display: flex; gap: 8px; list-style: none; flex-wrap: wrap; align-items: center; }
        .nav-links a { text-decoration: none; color: var(--text); padding: 7px 14px; border-radius: 8px; font-weight: 500; }
        .nav-links a:hover, .nav-links a.active { background: var(--sage); color: #FFFFFF; }
        main { max-width: 1080px; width: 100%; margin: 28px auto; padding: 0 20px; flex: 1; }
        .hero { background: var(--mint); border: 1px solid var(--border); border-radius: 16px; padding: 32px 28px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; gap: 24px; flex-wrap: wrap; }
        .hero-text { flex: 1 1 400px; }
        .hero h1 { font-size: 2rem; margin-bottom: 10px; }
        .hero p { color: var(--muted); margin-bottom: 18px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .two-col { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 22px; margin-bottom: 24px; }
        .card { background: var(--white); border: 1px solid var(--border); border-radius: 14px; padding: 22px; }
        .card h3 { margin-bottom: 8px; font-size: 1.1rem; }
        .card p { color: var(--muted); font-size: 0.95rem; }
        .stat-value { font-size: 1.85rem; font-weight: 700; color: var(--sage); margin: 6px 0; }
        .badge { display: inline-block; background: var(--mint); color: var(--text); border: 1px solid var(--border); padding: 3px 10px; border-radius: 999px; font-size: 0.78rem; font-weight: 600; margin-bottom: 8px; }
        .progress-track { width: 100%; height: 8px; background: var(--mint); border-radius: 99px; overflow: hidden; margin: 10px 0 6px; border: 1px solid var(--border); }
        .progress-fill { height: 100%; background: var(--sage); border-radius: 99px; }
        .score-banner { background: var(--mint); border: 1px solid var(--border); border-radius: 14px; padding: 18px 22px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; }
        .btn { display: inline-block; background: var(--sage); color: #FFFFFF; border: none; padding: 9px 16px; border-radius: 8px; font-size: 0.92rem; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn:hover { background: var(--sage-dark); }
        .btn-outline { background: transparent; color: var(--text); border: 1px solid var(--sage); padding: 8px 14px; border-radius: 8px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 0.9rem; }
        .btn-outline:hover { background: var(--sage); color: #FFFFFF; }
        .btn-danger { background: transparent; color: #b02a37; border: 1px solid #f1aeb5; padding: 3px 8px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; }
        .btn-danger:hover { background: #dc3545; color: #fff; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 0.92rem; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--mint-soft); color: var(--text); font-size: 0.95rem; }
        .flash { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-weight: 500; }
        .flash.success { background: #D8F3DC; color: #1B4332; border: 1px solid #95D5B2; }
        .flash.error { background: #F8D7DA; color: #842029; border: 1px solid #F5C2C7; }
        .filter-bar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.9rem; }
        th, td { text-align: left; padding: 9px 10px; border-bottom: 1px solid var(--border); }
        th { background: var(--mint); }
        .feedback-item { border-bottom: 1px solid var(--border); padding: 10px 0; }
        .feedback-item:last-child { border-bottom: none; }
        footer { background: var(--white); border-top: 1px solid var(--border); text-align: center; padding: 18px; font-size: 0.9rem; color: var(--muted); margin-top: auto; }
        @media (max-width: 768px) {
            .nav-container { flex-direction: column; align-items: flex-start; }
            .hero { padding: 24px 18px; }
            .hero h1 { font-size: 1.6rem; }
        }
    </style>
</head>
<body>

<div class="utility-bar">
    <div class="utility-inner">
        <span data-i18n="tagline">🌿 Simple Daily Wellness Companion</span>
        <div class="tool-group">
            <button type="button" class="tool-btn" onclick="changeFontSize(-1)">A-</button>
            <button type="button" class="tool-btn" onclick="changeFontSize(0)">A</button>
            <button type="button" class="tool-btn" onclick="changeFontSize(1)">A+</button>
            <button type="button" class="tool-btn" id="themeBtn" onclick="toggleDarkMode()">🌙 Dark</button>
            <button type="button" class="tool-btn" id="langBtn" onclick="toggleLanguage()">हिंदी / EN</button>
        </div>
    </div>
</div>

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

<main>
    <?php if (!empty($_SESSION['flash_msg'])): ?>
        <div class="flash <?= htmlspecialchars($_SESSION['flash_type'] ?? 'success') ?>">
            <?= htmlspecialchars($_SESSION['flash_msg']) ?>
        </div>
        <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <?php if ($page === 'home'): ?>
        <section class="hero">
            <div class="hero-text">
                <span class="badge" data-i18n="hero_badge">Daily Habit Tracker</span>
                <h1 data-i18n="hero_title">Build Healthy Habits, One Day at a Time</h1>
                <p data-i18n="hero_desc">WellNest helps you track daily water intake, sleep hours, steps, and mood while checking live outdoor weather and air quality.</p>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="index.php?page=dashboard" class="btn" data-i18n="hero_cta">Open Wellness Dashboard</a>
                    <a href="index.php?page=tips" class="btn-outline" data-i18n="nav_tips">Wellness Tips</a>
                </div>
            </div>

            <!-- Upgraded Open-Meteo Weather + Air Quality Card -->
            <div class="card" style="min-width: 280px; flex: 0 1 340px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <span class="badge" style="margin-bottom:0;" data-i18n="aqi_badge">Live Open-Meteo API</span>
                    <select id="citySelect" onchange="changeCity(this.value)" style="padding:3px 6px; border-radius:6px; border:1px solid var(--border); background:var(--mint-soft); color:var(--text); font-size:0.8rem;">
                        <option value="gandhinagar">Gandhinagar</option>
                        <option value="ahmedabad">Ahmedabad</option>
                        <option value="mumbai">Mumbai</option>
                        <option value="delhi">New Delhi</option>
                        <option value="bengaluru">Bengaluru</option>
                    </select>
                </div>
                <h3 data-i18n="aqi_title">🌬️ Air Quality & Weather</h3>
                <div id="aqiValue" class="stat-value">Loading...</div>
                <p id="aqiStatus">Fetching real-time data...</p>
                <p id="aqiDetails" style="font-size:0.84rem; margin-top:6px; font-weight:600;"></p>
                <button type="button" class="tool-btn" style="margin-top:10px;" onclick="useMyLocation()" data-i18n="aqi_locate">📍 Use My Location</button>
            </div>
        </section>

        <h2 style="margin-bottom:14px;" data-i18n="features_heading">Core Features</h2>
        <div class="grid">
            <div class="card"><h3>💧 <span data-i18n="feat_water">Water Tracker</span></h3><p data-i18n="feat_water_desc">Log glasses of water with +1 / -1 quick buttons and progress bars.</p></div>
            <div class="card"><h3>😴 <span data-i18n="feat_sleep">Sleep Monitor</span></h3><p data-i18n="feat_sleep_desc">Record nightly sleeping hours and compare with your 7-day average.</p></div>
            <div class="card"><h3>👟 <span data-i18n="feat_steps">Steps Counter</span></h3><p data-i18n="feat_steps_desc">Track daily walking goals and calculate your Daily Wellness Score.</p></div>
            <div class="card"><h3>📥 <span data-i18n="feat_export">CSV Data Export</span></h3><p data-i18n="feat_export_desc">Download your personal MySQL wellness history anytime in 1 click.</p></div>
        </div>

    <?php elseif ($page === 'about'): ?>
        <div class="card" style="margin-bottom:22px;">
            <span class="badge" data-i18n="nav_about">About</span>
            <h1 style="margin-bottom:12px;" data-i18n="about_title">About WellNest</h1>
            <p style="margin-bottom:14px;" data-i18n="about_p1">WellNest is a lightweight, distraction-free health and wellness platform built to help students and working professionals stay consistent with foundational daily habits.</p>
            <p data-i18n="about_p2">Instead of overwhelming charts or medical jargon, WellNest focuses on four practical pillars—hydration, sleep, movement, and emotional awareness—paired with live environmental air quality and weather insights.</p>
        </div>
        <div class="grid">
            <div class="card"><h3>🎯 <span data-i18n="about_mission">Our Mission</span></h3><p data-i18n="about_mission_desc">Make daily self-care accessible, fast, and inclusive in both English and Hindi.</p></div>
            <div class="card"><h3>🔒 <span data-i18n="about_privacy">Simple & Private</span></h3><p data-i18n="about_privacy_desc">Secured with hashed passwords, prepared SQL queries, and 1-click CSV data portability.</p></div>
            <div class="card"><h3>🌍 <span data-i18n="about_env">Environment Aware</span></h3><p data-i18n="about_env_desc">Powered by Open-Meteo Weather & Air Quality APIs so you can plan outdoor walks safely.</p></div>
        </div>

    <?php elseif ($page === 'dashboard'): ?>
        <?php if (!$is_logged_in): ?>
            <h1 style="margin-bottom:8px;" data-i18n="auth_heading">Sign In to Your Wellness Dashboard</h1>
            <p style="color:var(--muted); margin-bottom:20px;" data-i18n="auth_sub">Create an account or log in to track and save your daily habits.</p>
            <div class="two-col">
                <div class="card">
                    <h3 data-i18n="login_title">🔑 Login</h3>
                    <form method="POST" action="backend.php" style="margin-top:14px;">
                        <input type="hidden" name="action" value="login">
                        <div class="form-group"><label data-i18n="label_email">Email Address</label><input type="email" name="email" required placeholder="you@example.com"></div>
                        <div class="form-group"><label data-i18n="label_password">Password</label><input type="password" name="password" required placeholder="••••••••"></div>
                        <button type="submit" class="btn" data-i18n="btn_login">Login</button>
                    </form>
                </div>
                <div class="card">
                    <h3 data-i18n="signup_title">🌱 Create New Account</h3>
                    <form method="POST" action="backend.php" style="margin-top:14px;">
                        <input type="hidden" name="action" value="signup">
                        <div class="form-group"><label data-i18n="label_name">Full Name</label><input type="text" name="name" required placeholder="Aarav Sharma"></div>
                        <div class="form-group"><label data-i18n="label_email">Email Address</label><input type="email" name="email" required placeholder="you@example.com"></div>
                        <div class="form-group"><label data-i18n="label_password">Password (min 6 chars)</label><input type="password" name="password" minlength="6" required placeholder="At least 6 characters"></div>
                        <button type="submit" class="btn" data-i18n="btn_signup">Sign Up</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Top Greeting & Quick Actions -->
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                <div>
                    <h1><span data-i18n="dash_welcome">Hello,</span> <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h1>
                    <p style="color:var(--muted);"><span data-i18n="dash_date">Today's Summary</span> (<?= date('d M Y') ?>)</p>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <form method="POST" action="backend.php" style="display:inline;">
                        <input type="hidden" name="action" value="add_water">
                        <button type="submit" class="btn" data-i18n="btn_quick_water">💧 +1 Water</button>
                    </form>
                    <form method="POST" action="backend.php" style="display:inline;">
                        <input type="hidden" name="action" value="remove_water">
                        <button type="submit" class="btn-outline" title="Decrease 1 glass">-1</button>
                    </form>
                    <a href="backend.php?action=export_csv" class="btn-outline" data-i18n="btn_export">📥 Export CSV</a>
                </div>
            </div>

            <!-- Daily Wellness Score Banner -->
            <div class="score-banner">
                <div style="flex: 1 1 260px;">
                    <span class="badge" data-i18n="score_badge">Daily Wellness Score</span>
                    <h3><?= $wellness_score ?>% — <?php
                        if ($wellness_score >= 80) echo '🌟 Optimal Day!';
                        elseif ($wellness_score >= 50) echo '👍 Good Progress';
                        else echo '🌱 Keep Going!';
                    ?></h3>
                    <div class="progress-track" style="max-width:360px;"><div class="progress-fill" style="width:<?= $wellness_score ?>%;"></div></div>
                </div>
                <div style="display:flex; gap:18px; flex-wrap:wrap; font-size:0.9rem;">
                    <div><strong>📅 7-Day Logs:</strong> <?= (int)$weekly_stats['days_logged'] ?></div>
                    <div><strong>💧 Avg Water:</strong> <?= htmlspecialchars($weekly_stats['avg_water']) ?></div>
                    <div><strong>😴 Avg Sleep:</strong> <?= htmlspecialchars($weekly_stats['avg_sleep']) ?>h</div>
                    <div><strong>👟 Avg Steps:</strong> <?= number_format((int)$weekly_stats['avg_steps']) ?></div>
                </div>
            </div>

            <!-- Daily Cards with Progress Bars -->
            <div class="grid">
                <div class="card">
                    <h3 data-i18n="feat_water">Water Tracker</h3>
                    <div class="stat-value"><?= (int)$today_log['water_glasses'] ?> <small style="font-size:0.9rem;">/ 8 glasses</small></div>
                    <div class="progress-track"><div class="progress-fill" style="width:<?= $water_pct ?>%;"></div></div>
                    <p><?= $water_pct ?>% of daily hydration goal</p>
                </div>
                <div class="card">
                    <h3 data-i18n="feat_sleep">Sleep Monitor</h3>
                    <div class="stat-value"><?= htmlspecialchars($today_log['sleep_hours']) ?> <small style="font-size:0.9rem;">/ 8 hrs</small></div>
                    <div class="progress-track"><div class="progress-fill" style="width:<?= $sleep_pct ?>%;"></div></div>
                    <p><?= $sleep_pct ?>% of 8-hour rest target</p>
                </div>
                <div class="card">
                    <h3 data-i18n="feat_steps">Steps Counter</h3>
                    <div class="stat-value"><?= number_format((int)$today_log['steps']) ?></div>
                    <div class="progress-track"><div class="progress-fill" style="width:<?= $steps_pct ?>%;"></div></div>
                    <p><?= $steps_pct ?>% of 7,000 steps goal</p>
                </div>
                <div class="card">
                    <h3 data-i18n="feat_mood">Mood Check-In</h3>
                    <div class="stat-value"><?php $m = ['Happy' => '😊 Happy', 'Neutral' => '😐 Neutral', 'Sad' => '😔 Sad']; echo $m[$today_log['mood']] ?? '😊 Happy'; ?></div>
                    <div class="progress-track"><div class="progress-fill" style="width:<?= $mood_pct ?>%;"></div></div>
                    <p data-i18n="card_mood_note">Emotional check-in</p>
                </div>
            </div>

            <div class="two-col">
                <div class="card">
                    <h3 data-i18n="form_log_title">📝 Log / Update Today's Habits</h3>
                    <form method="POST" action="backend.php" style="margin-top:14px;">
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
                        <p style="margin-top:12px;" data-i18n="history_empty">No logs saved yet. Submit the form to record today's progress!</p>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead><tr><th>Date</th><th>💧</th><th>😴</th><th>👟</th><th>Mood</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recent_logs as $log): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($log['log_date']) ?></td>
                                            <td><?= (int)$log['water_glasses'] ?></td>
                                            <td><?= htmlspecialchars($log['sleep_hours']) ?>h</td>
                                            <td><?= number_format((int)$log['steps']) ?></td>
                                            <td><?= htmlspecialchars($log['mood']) ?></td>
                                            <td>
                                                <form method="POST" action="backend.php" onsubmit="return confirm('Delete this day\'s log?');" style="display:inline;">
                                                    <input type="hidden" name="action" value="delete_log">
                                                    <input type="hidden" name="log_date" value="<?= htmlspecialchars($log['log_date']) ?>">
                                                    <button type="submit" class="btn-danger" title="Delete Log">🗑️</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($page === 'tips'): ?>
        <h1 style="margin-bottom:6px;" data-i18n="tips_heading">Daily Wellness Tips</h1>
        <p style="color:var(--muted); margin-bottom:16px;" data-i18n="tips_sub">Filter by category or search practical habits stored in MySQL.</p>

        <!-- Interactive Category Filter + Instant Search -->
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

        <div class="grid" id="tipsGrid">
            <?php foreach ($tips_list as $tip): ?>
                <div class="card tip-card" data-category="<?= htmlspecialchars($tip['category']) ?>">
                    <span class="badge"><?= htmlspecialchars($tip['category']) ?></span>
                    <h3><?= htmlspecialchars($tip['title']) ?></h3>
                    <p><?= htmlspecialchars($tip['description']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($is_logged_in): ?>
            <div class="card" style="max-width:600px; margin-top:12px;">
                <h3>➕ Share a New Wellness Tip</h3>
                <form method="POST" action="backend.php" style="margin-top:12px;">
                    <input type="hidden" name="action" value="add_tip">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="Hydration">Hydration</option>
                            <option value="Sleep">Sleep</option>
                            <option value="Movement">Movement</option>
                            <option value="Mindfulness">Mindfulness</option>
                            <option value="Nutrition">Nutrition</option>
                            <option value="Environment">Environment</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Tip Title</label><input type="text" name="title" maxlength="120" required placeholder="e.g., Take Stairs Instead of Elevator"></div>
                    <div class="form-group"><label>Short Description</label><textarea name="description" rows="2" required placeholder="Explain how this habit helps..."></textarea></div>
                    <button type="submit" class="btn">Save Tip to Database</button>
                </form>
            </div>
        <?php endif; ?>

    <?php elseif ($page === 'contact'): ?>
        <div class="two-col">
            <div class="card">
                <h1 style="margin-bottom:8px;" data-i18n="contact_heading">Send Us Feedback</h1>
                <p style="margin-bottom:18px;" data-i18n="contact_sub">Have a suggestion or question about WellNest? Submit the form below and we will save your note.</p>
                <form method="POST" action="backend.php">
                    <input type="hidden" name="action" value="contact">
                    <div class="form-group"><label data-i18n="label_name">Full Name</label><input type="text" name="name" required value="<?= $is_logged_in ? htmlspecialchars($_SESSION['user_name']) : '' ?>" placeholder="Enter your name"></div>
                    <div class="form-group"><label data-i18n="label_email">Email Address</label><input type="email" name="email" required placeholder="you@example.com"></div>
                    <div class="form-group"><label data-i18n="label_message">Message / Feedback</label><textarea name="message" rows="4" required placeholder="Share your thoughts..."></textarea></div>
                    <button type="submit" class="btn" data-i18n="btn_send_feedback">Submit Feedback</button>
                </form>
            </div>

            <div class="card">
                <h3 data-i18n="contact_info_title">💬 Recent Community Feedback</h3>
                <p style="margin-top:4px; margin-bottom:12px;">Live submissions stored in MySQL (<code>feedback</code> table):</p>
                <?php if (empty($recent_feedback)): ?>
                    <p>No feedback submitted yet—be the first to leave a note!</p>
                <?php else: ?>
                    <?php foreach ($recent_feedback as $fb): ?>
                        <div class="feedback-item">
                            <strong><?= htmlspecialchars($fb['name']) ?></strong>
                            <small style="color:var(--muted); margin-left:6px;"><?= htmlspecialchars($fb['submitted_on']) ?></small>
                            <p style="margin-top:3px;"><?= htmlspecialchars($fb['message']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <div style="margin-top:16px; padding-top:12px; border-top:1px solid var(--border); font-size:0.9rem;">
                    <p><strong>📍 Location:</strong> Gandhinagar, India &nbsp;|&nbsp; <strong>✉️ Support:</strong> hello@wellnest.local</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<footer>
    <span data-i18n="footer_text">© 2026 WellNest — Built with Core PHP, MySQL & Open-Meteo API</span>
</footer>

<script>
const translations = {
    en: {
        tagline: "🌿 Simple Daily Wellness Companion",
        nav_home: "Home", nav_about: "About", nav_dashboard: "Dashboard", nav_tips: "Wellness Tips", nav_contact: "Contact", nav_logout: "Logout",
        hero_badge: "Daily Habit Tracker", hero_title: "Build Healthy Habits, One Day at a Time",
        hero_desc: "WellNest helps you track daily water intake, sleep hours, steps, and mood while checking live outdoor weather and air quality.",
        hero_cta: "Open Wellness Dashboard", aqi_badge: "Live Open-Meteo API", aqi_title: "🌬️ Air Quality & Weather", aqi_locate: "📍 Use My Location",
        features_heading: "Core Features",
        feat_water: "Water Tracker", feat_water_desc: "Log glasses of water with +1 / -1 quick buttons and progress bars.",
        feat_sleep: "Sleep Monitor", feat_sleep_desc: "Record nightly sleeping hours and compare with your 7-day average.",
        feat_steps: "Steps Counter", feat_steps_desc: "Track daily walking goals and calculate your Daily Wellness Score.",
        feat_export: "CSV Data Export", feat_export_desc: "Download your personal MySQL wellness history anytime in 1 click.",
        feat_mood: "Mood Check-In",
        about_title: "About WellNest",
        about_p1: "WellNest is a lightweight, distraction-free health and wellness platform built to help students and working professionals stay consistent with foundational daily habits.",
        about_p2: "Instead of overwhelming charts or medical jargon, WellNest focuses on four practical pillars—hydration, sleep, movement, and emotional awareness—paired with live environmental air quality and weather insights.",
        about_mission: "Our Mission", about_mission_desc: "Make daily self-care accessible, fast, and inclusive in both English and Hindi.",
        about_privacy: "Simple & Private", about_privacy_desc: "Secured with hashed passwords, prepared SQL queries, and 1-click CSV data portability.",
        about_env: "Environment Aware", about_env_desc: "Powered by Open-Meteo Weather & Air Quality APIs so you can plan outdoor walks safely.",
        auth_heading: "Sign In to Your Wellness Dashboard", auth_sub: "Create an account or log in to track and save your daily habits.",
        login_title: "🔑 Login", signup_title: "🌱 Create New Account",
        label_name: "Full Name", label_email: "Email Address", label_password: "Password", label_message: "Message / Feedback",
        btn_login: "Login", btn_signup: "Sign Up",
        dash_welcome: "Hello,", dash_date: "Today's Summary", btn_quick_water: "💧 +1 Water", btn_export: "📥 Export CSV",
        score_badge: "Daily Wellness Score", card_mood_note: "Emotional check-in",
        form_log_title: "📝 Log / Update Today's Habits",
        label_water: "Water Intake (Glasses)", label_sleep: "Sleeping Hours", label_steps: "Daily Steps", label_mood: "Mood Selector",
        btn_save_log: "Save Today's Log", history_title: "📅 Recent Wellness Logs", history_empty: "No logs saved yet. Submit the form to record today's progress!",
        tips_heading: "Daily Wellness Tips", tips_sub: "Filter by category or search practical habits stored in MySQL.",
        contact_heading: "Send Us Feedback", contact_sub: "Have a suggestion or question about WellNest? Submit the form below and we will save your note.",
        btn_send_feedback: "Submit Feedback", contact_info_title: "💬 Recent Community Feedback",
        footer_text: "© 2026 WellNest — Built with Core PHP, MySQL & Open-Meteo API"
    },
    hi: {
        tagline: "🌿 सरल दैनिक स्वास्थ्य साथी",
        nav_home: "होम", nav_about: "हमारे बारे में", nav_dashboard: "डैशबोर्ड", nav_tips: "स्वास्थ्य सुझाव", nav_contact: "संपर्क करें", nav_logout: "लॉगआउट",
        hero_badge: "दैनिक आदत ट्रैकर", hero_title: "हर दिन स्वस्थ आदतें बनाएं",
        hero_desc: "वेलनेस्ट आपको पानी, नींद, कदम और मूड ट्रैक करने के साथ लाइव मौसम और वायु गुणवत्ता जांचने में मदद करता है।",
        hero_cta: "डैशबोर्ड खोलें", aqi_badge: "लाइव ओपन-मेटियो API", aqi_title: "🌬️ वायु गुणवत्ता और मौसम", aqi_locate: "📍 मेरा स्थान चुनें",
        features_heading: "मुख्य विशेषताएं",
        feat_water: "पानी ट्रैकर", feat_water_desc: "+1 / -1 बटन और प्रोग्रेस बार के साथ पानी के गिलास ट्रैक करें।",
        feat_sleep: "नींद मॉनिटर", feat_sleep_desc: "अपनी नींद के घंटे दर्ज करें और 7-दिन के औसत से तुलना करें।",
        feat_steps: "कदम काउंटर", feat_steps_desc: "दैनिक कदम ट्रैक करें और अपना वेलनेस स्कोर देखें।",
        feat_export: "CSV डेटा डाउनलोड", feat_export_desc: "एक क्लिक में अपना स्वास्थ्य रिकॉर्ड CSV फ़ाइल में डाउनलोड करें।",
        feat_mood: "मूड चयन",
        about_title: "वेलनेस्ट के बारे में",
        about_p1: "वेलनेस्ट छात्रों और पेशेवरों के लिए बनाया गया एक सरल स्वास्थ्य मंच है जो दैनिक आदतों को नियमित रखने में सहायता करता है।",
        about_p2: "यह चार मुख्य स्तंभों—पानी, नींद, कदम और मूड—तथा लाइव मौसम और वायु गुणवत्ता पर ध्यान केंद्रित करता है।",
        about_mission: "हमारा उद्देश्य", about_mission_desc: "अंग्रेजी और हिंदी दोनों में दैनिक स्वास्थ्य देखभाल को सरल और सुलभ बनाना।",
        about_privacy: "सुरक्षित और सरल", about_privacy_desc: "पासवर्ड हैशिंग, सुरक्षित SQL क्वेरीज़ और CSV एक्सपोर्ट के साथ निर्मित।",
        about_env: "पर्यावरण जागरूक", about_env_desc: "बाहर टहलने से पहले ओपन-मेटियो डेटा से मौसम और हवा की गुणवत्ता जानें।",
        auth_heading: "अपने वेलनेस डैशबोर्ड में लॉगिन करें", auth_sub: "दैनिक आदतें सहेजने के लिए नया खाता बनाएं या लॉगिन करें।",
        login_title: "🔑 लॉगिन करें", signup_title: "🌱 नया खाता बनाएं",
        label_name: "पूरा नाम", label_email: "ईमेल पता", label_password: "पासवर्ड", label_message: "संदेश / सुझाव",
        btn_login: "लॉगिन", btn_signup: "साइन अप",
        dash_welcome: "नमस्ते,", dash_date: "आज का सारांश", btn_quick_water: "💧 +1 पानी", btn_export: "📥 CSV डाउनलोड",
        score_badge: "दैनिक वेलनेस स्कोर", card_mood_note: "आज का मूड",
        form_log_title: "📝 आज की आदतें दर्ज करें",
        label_water: "पानी (गिलास)", label_sleep: "नींद के घंटे", label_steps: "दैनिक कदम", label_mood: "मूड चुनें",
        btn_save_log: "आज का रिकॉर्ड सहेजें", history_title: "📅 हाल के रिकॉर्ड", history_empty: "अभी कोई रिकॉर्ड नहीं है। पहला रिकॉर्ड जोड़ने के लिए फॉर्म भरें!",
        tips_heading: "दैनिक स्वास्थ्य सुझाव", tips_sub: "श्रेणी चुनें या उपयोगी स्वास्थ्य टिप्स खोजें।",
        contact_heading: "अपना सुझाव भेजें", contact_sub: "वेलनेस्ट के बारे में कोई प्रश्न या सुझाव है? नीचे फॉर्म भरें।",
        btn_send_feedback: "सुझाव भेजें", contact_info_title: "💬 हाल के सुझाव",
        footer_text: "© 2026 WellNest — Core PHP, MySQL और Open-Meteo API से निर्मित"
    }
};

const cities = {
    gandhinagar: [23.2156, 72.6369, 'Gandhinagar'],
    ahmedabad: [23.0225, 72.5714, 'Ahmedabad'],
    mumbai: [19.0760, 72.8777, 'Mumbai'],
    delhi: [28.6139, 77.2090, 'New Delhi'],
    bengaluru: [12.9716, 77.5946, 'Bengaluru']
};

let currentLang = localStorage.getItem('wellnest_lang') || 'en';
let currentFontSize = parseInt(localStorage.getItem('wellnest_font') || '16', 10);
let isDark = localStorage.getItem('wellnest_dark') === 'true';
let activeCategory = 'All';

function applyLanguage() {
    document.querySelectorAll('[data-i18n]').forEach(el => {
        const key = el.getAttribute('data-i18n');
        if (translations[currentLang] && translations[currentLang][key]) {
            el.textContent = translations[currentLang][key];
        }
    });
}
function toggleLanguage() {
    currentLang = currentLang === 'en' ? 'hi' : 'en';
    localStorage.setItem('wellnest_lang', currentLang);
    applyLanguage();
}
function changeFontSize(step) {
    currentFontSize = step === 0 ? 16 : Math.min(20, Math.max(14, currentFontSize + step * 2));
    document.documentElement.style.setProperty('--base-size', currentFontSize + 'px');
    localStorage.setItem('wellnest_font', currentFontSize);
}
function applyTheme() {
    document.body.classList.toggle('dark-mode', isDark);
    document.getElementById('themeBtn').textContent = isDark ? '☀️ Light' : '🌙 Dark';
}
function toggleDarkMode() {
    isDark = !isDark;
    localStorage.setItem('wellnest_dark', isDark);
    applyTheme();
}

// Tips Category Filter + Search
function filterTips(cat, btn) {
    activeCategory = cat;
    document.querySelectorAll('.filter-bar .tool-btn').forEach(b => b.classList.remove('active-pill'));
    if (btn) btn.classList.add('active-pill');
    searchTips();
}
function searchTips() {
    const q = (document.getElementById('tipSearch')?.value || '').toLowerCase();
    document.querySelectorAll('.tip-card').forEach(card => {
        const matchCat = (activeCategory === 'All' || card.dataset.category === activeCategory);
        const matchText = card.textContent.toLowerCase().includes(q);
        card.style.display = (matchCat && matchText) ? '' : 'none';
    });
}

// Open-Meteo Dual API (Air Quality + Live Temperature/Humidity)
async function fetchAirQuality(lat = 23.2156, lon = 72.6369, label = 'Gandhinagar') {
    const valEl = document.getElementById('aqiValue');
    const statusEl = document.getElementById('aqiStatus');
    const detailEl = document.getElementById('aqiDetails');
    if (!valEl) return;
    try {
        const [aqiRes, weatherRes] = await Promise.all([
            fetch(`https://air-quality-api.open-meteo.com/v1/air-quality?latitude=${lat}&longitude=${lon}&current=us_aqi,pm2_5`),
            fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,relative_humidity_2m`)
        ]);
        const aqiData = await aqiRes.json();
        const weatherData = await weatherRes.json();

        const aqi = aqiData.current?.us_aqi ?? '--';
        const pm25 = aqiData.current?.pm2_5 ?? '--';
        const temp = weatherData.current?.temperature_2m ?? '--';
        const hum = weatherData.current?.relative_humidity_2m ?? '--';

        valEl.textContent = `AQI ${aqi}  •  ${temp}°C`;
        let verdict = 'Good — Great for outdoor walks!';
        if (aqi > 150) verdict = 'Unhealthy — Prefer indoor exercise today.';
        else if (aqi > 100) verdict = 'Moderate-High — Limit intense outdoor cardio.';
        else if (aqi > 50) verdict = 'Moderate — Safe for normal outdoor activity.';

        statusEl.textContent = `${label}: ${verdict}`;
        detailEl.textContent = `PM2.5: ${pm25} µg/m³  |  💧 Humidity: ${hum}%`;
    } catch (e) {
        valEl.textContent = 'Unavailable';
        statusEl.textContent = 'Check internet connection to load live AQI & weather.';
    }
}

function changeCity(key) {
    if (cities[key]) {
        const [lat, lon, name] = cities[key];
        fetchAirQuality(lat, lon, name);
    }
}

function useMyLocation() {
    if (!navigator.geolocation) return alert('Geolocation not supported.');
    navigator.geolocation.getCurrentPosition(
        pos => fetchAirQuality(pos.coords.latitude.toFixed(4), pos.coords.longitude.toFixed(4), 'Your Area'),
        () => alert('Location permission denied. Use the city dropdown above instead!')
    );
}

document.documentElement.style.setProperty('--base-size', currentFontSize + 'px');
applyTheme();
applyLanguage();
fetchAirQuality();
</script>
</body>
</html>