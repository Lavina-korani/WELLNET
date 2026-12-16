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
$tips_list = ($page === 'tips') ? getWellnessTips($conn) : [];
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
        .tool-btn { background: var(--white); color: var(--text); border: 1px solid var(--border); border-radius: 6px; padding: 3px 10px; cursor: pointer; font-size: 0.82rem; font-weight: 600; }
        .tool-btn:hover { background: var(--sage); color: #fff; border-color: var(--sage); }
        header { background: var(--white); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
        .nav-container { max-width: 1080px; margin: 0 auto; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .brand { font-size: 1.4rem; font-weight: 700; color: var(--text); text-decoration: none; display: flex; align-items: center; gap: 8px; }
        .nav-links { display: flex; gap: 8px; list-style: none; flex-wrap: wrap; align-items: center; }
        .nav-links a { text-decoration: none; color: var(--text); padding: 7px 14px; border-radius: 8px; font-weight: 500; }
        .nav-links a:hover, .nav-links a.active { background: var(--sage); color: #FFFFFF; }
        main { max-width: 1080px; width: 100%; margin: 28px auto; padding: 0 20px; flex: 1; }
        .hero { background: var(--mint); border: 1px solid var(--border); border-radius: 16px; padding: 36px 28px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; gap: 24px; flex-wrap: wrap; }
        .hero-text { flex: 1 1 420px; }
        .hero h1 { font-size: 2rem; margin-bottom: 10px; }
        .hero p { color: var(--muted); margin-bottom: 18px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .two-col { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 22px; margin-bottom: 24px; }
        .card { background: var(--white); border: 1px solid var(--border); border-radius: 14px; padding: 22px; }
        .card h3 { margin-bottom: 8px; font-size: 1.1rem; }
        .card p { color: var(--muted); font-size: 0.95rem; }
        .stat-value { font-size: 1.85rem; font-weight: 700; color: var(--sage); margin: 6px 0; }
        .badge { display: inline-block; background: var(--mint); color: var(--text); border: 1px solid var(--border); padding: 3px 10px; border-radius: 999px; font-size: 0.78rem; font-weight: 600; margin-bottom: 8px; }
        .btn { display: inline-block; background: var(--sage); color: #FFFFFF; border: none; padding: 10px 18px; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn:hover { background: var(--sage-dark); }
        .btn-outline { background: transparent; color: var(--text); border: 1px solid var(--sage); }
        .btn-outline:hover { background: var(--sage); color: #FFFFFF; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 0.92rem; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--mint-soft); color: var(--text); font-size: 0.95rem; }
        .flash { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-weight: 500; }
        .flash.success { background: #D8F3DC; color: #1B4332; border: 1px solid #95D5B2; }
        .flash.error { background: #F8D7DA; color: #842029; border: 1px solid #F5C2C7; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.92rem; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--border); }
        th { background: var(--mint); }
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
                <p data-i18n="hero_desc">WellNest helps you track daily water intake, sleep hours, steps, and mood while checking real-time outdoor air quality.</p>
                <a href="index.php?page=dashboard" class="btn" data-i18n="hero_cta">Open Wellness Dashboard</a>
            </div>
            <div class="card" style="min-width: 260px; flex: 0 1 310px;">
                <span class="badge" data-i18n="aqi_badge">Live Open-Meteo API</span>
                <h3 data-i18n="aqi_title">🌬️ Current Air Quality</h3>
                <div id="aqiValue" class="stat-value">Loading...</div>
                <p id="aqiStatus">Fetching real-time air data...</p>
                <p id="aqiDetails" style="font-size:0.82rem; margin-top:4px;"></p>
                <button type="button" class="tool-btn" style="margin-top:10px;" onclick="useMyLocation()" data-i18n="aqi_locate">📍 Use My Location</button>
            </div>
        </section>

        <h2 style="margin-bottom:14px;" data-i18n="features_heading">Core Features</h2>
        <div class="grid">
            <div class="card"><h3>💧 <span data-i18n="feat_water">Water Tracker</span></h3><p data-i18n="feat_water_desc">Log glasses of water with a single click to stay hydrated all day.</p></div>
            <div class="card"><h3>😴 <span data-i18n="feat_sleep">Sleep Monitor</span></h3><p data-i18n="feat_sleep_desc">Record nightly sleeping hours to maintain consistent rest.</p></div>
            <div class="card"><h3>👟 <span data-i18n="feat_steps">Steps Counter</span></h3><p data-i18n="feat_steps_desc">Keep track of your daily movement and walking goals.</p></div>
            <div class="card"><h3>😊 <span data-i18n="feat_mood">Mood Check-In</span></h3><p data-i18n="feat_mood_desc">Reflect on how you feel each day—Happy, Neutral, or Sad.</p></div>
        </div>

    <?php elseif ($page === 'about'): ?>
        <div class="card" style="margin-bottom:22px;">
            <span class="badge" data-i18n="nav_about">About</span>
            <h1 style="margin-bottom:12px;" data-i18n="about_title">About WellNest</h1>
            <p style="margin-bottom:14px;" data-i18n="about_p1">WellNest is a lightweight, distraction-free health and wellness platform built to help students and working professionals stay consistent with foundational daily habits.</p>
            <p data-i18n="about_p2">Instead of overwhelming charts or medical jargon, WellNest focuses on four practical pillars—hydration, sleep, movement, and emotional awareness—paired with live environmental air quality insights.</p>
        </div>
        <div class="grid">
            <div class="card"><h3>🎯 <span data-i18n="about_mission">Our Mission</span></h3><p data-i18n="about_mission_desc">Make daily self-care accessible, fast, and inclusive in both English and Hindi.</p></div>
            <div class="card"><h3>🔒 <span data-i18n="about_privacy">Simple & Private</span></h3><p data-i18n="about_privacy_desc">Secured with hashed passwords, prepared SQL queries, and zero third-party ad trackers.</p></div>
            <div class="card"><h3>🌍 <span data-i18n="about_env">Environment Aware</span></h3><p data-i18n="about_env_desc">Powered by Open-Meteo Air Quality data so you can plan outdoor walks safely.</p></div>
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
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:18px;">
                <div>
                    <h1><span data-i18n="dash_welcome">Hello,</span> <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h1>
                    <p style="color:var(--muted);"><span data-i18n="dash_date">Today's Summary</span> (<?= date('d M Y') ?>)</p>
                </div>
                <form method="POST" action="backend.php">
                    <input type="hidden" name="action" value="add_water">
                    <button type="submit" class="btn" data-i18n="btn_quick_water">💧 +1 Glass of Water</button>
                </form>
            </div>
            <div class="grid">
                <div class="card"><h3 data-i18n="feat_water">Water Tracker</h3><div class="stat-value"><?= (int)$today_log['water_glasses'] ?> <small style="font-size:0.9rem;">/ 8 glasses</small></div><p data-i18n="card_water_note">Daily hydration progress</p></div>
                <div class="card"><h3 data-i18n="feat_sleep">Sleep Monitor</h3><div class="stat-value"><?= htmlspecialchars($today_log['sleep_hours']) ?> <small style="font-size:0.9rem;">hrs</small></div><p data-i18n="card_sleep_note">Target: 7–8 hours</p></div>
                <div class="card"><h3 data-i18n="feat_steps">Steps Counter</h3><div class="stat-value"><?= number_format((int)$today_log['steps']) ?></div><p data-i18n="card_steps_note">Target: 7,000+ steps</p></div>
                <div class="card">
                    <h3 data-i18n="feat_mood">Mood Check-In</h3>
                    <div class="stat-value"><?php $m = ['Happy' => '😊 Happy', 'Neutral' => '😐 Neutral', 'Sad' => '😔 Sad']; echo $m[$today_log['mood']] ?? '😊 Happy'; ?></div>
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
                                <thead><tr><th>Date</th><th>💧 Water</th><th>😴 Sleep</th><th>👟 Steps</th><th>Mood</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recent_logs as $log): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($log['log_date']) ?></td>
                                            <td><?= (int)$log['water_glasses'] ?></td>
                                            <td><?= htmlspecialchars($log['sleep_hours']) ?>h</td>
                                            <td><?= number_format((int)$log['steps']) ?></td>
                                            <td><?= htmlspecialchars($log['mood']) ?></td>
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
        <p style="color:var(--muted); margin-bottom:20px;" data-i18n="tips_sub">Practical, bite-sized habits stored in MySQL to keep your mind and body energized.</p>
        <div class="grid">
            <?php foreach ($tips_list as $tip): ?>
                <div class="card">
                    <span class="badge"><?= htmlspecialchars($tip['category']) ?></span>
                    <h3><?= htmlspecialchars($tip['title']) ?></h3>
                    <p><?= htmlspecialchars($tip['description']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>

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
                <h3 data-i18n="contact_info_title">🌿 Why Your Feedback Matters</h3>
                <p style="margin-top:8px; margin-bottom:14px;" data-i18n="contact_info_desc">WellNest is designed around simplicity. Community suggestions help us improve accessibility, regional language support, and daily habit tracking.</p>
                <p><strong>📍 Location:</strong> Gandhinagar, India</p>
                <p><strong>✉️ Support:</strong> hello@wellnest.local</p>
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
        hero_desc: "WellNest helps you track daily water intake, sleep hours, steps, and mood while checking real-time outdoor air quality.",
        hero_cta: "Open Wellness Dashboard", aqi_badge: "Live Open-Meteo API", aqi_title: "🌬️ Current Air Quality", aqi_locate: "📍 Use My Location",
        features_heading: "Core Features",
        feat_water: "Water Tracker", feat_water_desc: "Log glasses of water with a single click to stay hydrated all day.",
        feat_sleep: "Sleep Monitor", feat_sleep_desc: "Record nightly sleeping hours to maintain consistent rest.",
        feat_steps: "Steps Counter", feat_steps_desc: "Keep track of your daily movement and walking goals.",
        feat_mood: "Mood Check-In", feat_mood_desc: "Reflect on how you feel each day—Happy, Neutral, or Sad.",
        about_title: "About WellNest",
        about_p1: "WellNest is a lightweight, distraction-free health and wellness platform built to help students and working professionals stay consistent with foundational daily habits.",
        about_p2: "Instead of overwhelming charts or medical jargon, WellNest focuses on four practical pillars—hydration, sleep, movement, and emotional awareness—paired with live environmental air quality insights.",
        about_mission: "Our Mission", about_mission_desc: "Make daily self-care accessible, fast, and inclusive in both English and Hindi.",
        about_privacy: "Simple & Private", about_privacy_desc: "Secured with hashed passwords, prepared SQL queries, and zero third-party ad trackers.",
        about_env: "Environment Aware", about_env_desc: "Powered by Open-Meteo Air Quality data so you can plan outdoor walks safely.",
        auth_heading: "Sign In to Your Wellness Dashboard", auth_sub: "Create an account or log in to track and save your daily habits.",
        login_title: "🔑 Login", signup_title: "🌱 Create New Account",
        label_name: "Full Name", label_email: "Email Address", label_password: "Password", label_message: "Message / Feedback",
        btn_login: "Login", btn_signup: "Sign Up",
        dash_welcome: "Hello,", dash_date: "Today's Summary", btn_quick_water: "💧 +1 Glass of Water",
        card_water_note: "Daily hydration progress", card_sleep_note: "Target: 7–8 hours", card_steps_note: "Target: 7,000+ steps", card_mood_note: "Emotional check-in",
        form_log_title: "📝 Log / Update Today's Habits",
        label_water: "Water Intake (Glasses)", label_sleep: "Sleeping Hours", label_steps: "Daily Steps", label_mood: "Mood Selector",
        btn_save_log: "Save Today's Log", history_title: "📅 Recent Wellness Logs", history_empty: "No logs saved yet. Submit the form to record today's progress!",
        tips_heading: "Daily Wellness Tips", tips_sub: "Practical, bite-sized habits stored in MySQL to keep your mind and body energized.",
        contact_heading: "Send Us Feedback", contact_sub: "Have a suggestion or question about WellNest? Submit the form below and we will save your note.",
        btn_send_feedback: "Submit Feedback", contact_info_title: "🌿 Why Your Feedback Matters",
        contact_info_desc: "WellNest is designed around simplicity. Community suggestions help us improve accessibility, regional language support, and daily habit tracking.",
        footer_text: "© 2026 WellNest — Built with Core PHP, MySQL & Open-Meteo API"
    },
    hi: {
        tagline: "🌿 सरल दैनिक स्वास्थ्य साथी",
        nav_home: "होम", nav_about: "हमारे बारे में", nav_dashboard: "डैशबोर्ड", nav_tips: "स्वास्थ्य सुझाव", nav_contact: "संपर्क करें", nav_logout: "लॉगआउट",
        hero_badge: "दैनिक आदत ट्रैकर", hero_title: "हर दिन स्वस्थ आदतें बनाएं",
        hero_desc: "वेलनेस्ट (WellNest) आपको पानी, नींद, कदम और मूड ट्रैक करने के साथ-साथ लाइव वायु गुणवत्ता जांचने में मदद करता है।",
        hero_cta: "डैशबोर्ड खोलें", aqi_badge: "लाइव ओपन-मेटियो API", aqi_title: "🌬️ वर्तमान वायु गुणवत्ता", aqi_locate: "📍 मेरा स्थान चुनें",
        features_heading: "मुख्य विशेषताएं",
        feat_water: "पानी ट्रैकर", feat_water_desc: "दिन भर हाइड्रेटेड रहने के लिए एक क्लिक में पानी के गिलास जोड़ें।",
        feat_sleep: "नींद मॉनिटर", feat_sleep_desc: "नियमित आराम बनाए रखने के लिए अपनी नींद के घंटे दर्ज करें।",
        feat_steps: "कदम काउंटर", feat_steps_desc: "अपने दैनिक चलने के लक्ष्य को आसानी से ट्रैक करें।",
        feat_mood: "मूड चयन", feat_mood_desc: "दर्ज करें कि आज आप कैसा महसूस कर रहे हैं—खुश, सामान्य या उदास।",
        about_title: "वेलनेस्ट के बारे में",
        about_p1: "वेलनेस्ट छात्रों और पेशेवरों के लिए बनाया गया एक सरल और स्वच्छ स्वास्थ्य मंच है जो दैनिक आदतों को नियमित रखने में सहायता करता है।",
        about_p2: "जटिल चार्ट के बजाय, यह चार मुख्य स्तंभों—पानी, नींद, कदम और मानसिक स्थिति—तथा लाइव वायु गुणवत्ता पर ध्यान केंद्रित करता है।",
        about_mission: "हमारा उद्देश्य", about_mission_desc: "अंग्रेजी और हिंदी दोनों में दैनिक स्वास्थ्य देखभाल को सरल और सुलभ बनाना।",
        about_privacy: "सुरक्षित और सरल", about_privacy_desc: "सुरक्षित पासवर्ड हैशिंग और तैयार SQL क्वेरीज़ के साथ निर्मित।",
        about_env: "पर्यावरण जागरूक", about_env_desc: "बाहर टहलने से पहले ओपन-मेटियो डेटा से हवा की गुणवत्ता जानें।",
        auth_heading: "अपने वेलनेस डैशबोर्ड में लॉगिन करें", auth_sub: "दैनिक आदतें सहेजने के लिए नया खाता बनाएं या लॉगिन करें।",
        login_title: "🔑 लॉगिन करें", signup_title: "🌱 नया खाता बनाएं",
        label_name: "पूरा नाम", label_email: "ईमेल पता", label_password: "पासवर्ड", label_message: "संदेश / सुझाव",
        btn_login: "लॉगिन", btn_signup: "साइन अप",
        dash_welcome: "नमस्ते,", dash_date: "आज का सारांश", btn_quick_water: "💧 +1 गिलास पानी जोड़ें",
        card_water_note: "दैनिक पानी की प्रगति", card_sleep_note: "लक्ष्य: 7–8 घंटे", card_steps_note: "लक्ष्य: 7,000+ कदम", card_mood_note: "आज का मूड",
        form_log_title: "📝 आज की आदतें दर्ज करें",
        label_water: "पानी (गिलास)", label_sleep: "नींद के घंटे", label_steps: "दैनिक कदम", label_mood: "मूड चुनें",
        btn_save_log: "आज का रिकॉर्ड सहेजें", history_title: "📅 हाल के रिकॉर्ड", history_empty: "अभी कोई रिकॉर्ड नहीं है। पहला रिकॉर्ड जोड़ने के लिए फॉर्म भरें!",
        tips_heading: "दैनिक स्वास्थ्य सुझाव", tips_sub: "शरीर और मन को स्वस्थ रखने के लिए सरल और उपयोगी स्वास्थ्य टिप्स।",
        contact_heading: "अपना सुझाव भेजें", contact_sub: "वेलनेस्ट के बारे में कोई प्रश्न या सुझाव है? नीचे फॉर्म भरें।",
        btn_send_feedback: "सुझाव भेजें", contact_info_title: "🌿 आपकी राय महत्वपूर्ण है",
        contact_info_desc: "वेलनेस्ट को सादगी के लिए बनाया गया है। आपके सुझाव इसे और बेहतर बनाने में मदद करते हैं।",
        footer_text: "© 2026 WellNest — Core PHP, MySQL और Open-Meteo API से निर्मित"
    }
};

let currentLang = localStorage.getItem('wellnest_lang') || 'en';
let currentFontSize = parseInt(localStorage.getItem('wellnest_font') || '16', 10);
let isDark = localStorage.getItem('wellnest_dark') === 'true';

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
async function fetchAirQuality(lat = 23.2156, lon = 72.6369, label = 'Gandhinagar') {
    const valEl = document.getElementById('aqiValue');
    const statusEl = document.getElementById('aqiStatus');
    const detailEl = document.getElementById('aqiDetails');
    if (!valEl) return;
    try {
        const res = await fetch(`https://air-quality-api.open-meteo.com/v1/air-quality?latitude=${lat}&longitude=${lon}&current=us_aqi,pm2_5`);
        const data = await res.json();
        const aqi = data.current?.us_aqi ?? '--';
        const pm25 = data.current?.pm2_5 ?? '--';
        valEl.textContent = `AQI ${aqi}`;
        let verdict = 'Good — Great for outdoor walks!';
        if (aqi > 150) verdict = 'Unhealthy — Prefer indoor exercise today.';
        else if (aqi > 100) verdict = 'Moderate-High — Limit intense outdoor cardio.';
        else if (aqi > 50) verdict = 'Moderate — Safe for normal outdoor activity.';
        statusEl.textContent = `${label}: ${verdict}`;
        detailEl.textContent = `PM2.5: ${pm25} µg/m³`;
    } catch (e) {
        valEl.textContent = 'Unavailable';
        statusEl.textContent = 'Check internet connection to load live AQI.';
    }
}
function useMyLocation() {
    if (!navigator.geolocation) return alert('Geolocation not supported.');
    navigator.geolocation.getCurrentPosition(
        pos => fetchAirQuality(pos.coords.latitude.toFixed(4), pos.coords.longitude.toFixed(4), 'Your Area'),
        () => alert('Location permission denied. Showing default city AQI.')
    );
}
document.documentElement.style.setProperty('--base-size', currentFontSize + 'px');
applyTheme();
applyLanguage();
fetchAirQuality();
</script>
</body>
</html>