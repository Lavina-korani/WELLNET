<?php
session_start();
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli("127.0.0.1", "root", "", "wellnest_db", 3307);
if ($conn->connect_error) {
    $conn = @new mysqli("127.0.0.1", "root", "", "wellnest_db", 3306);
}
if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;max-width:560px;margin:40px auto;padding:20px;background:#fdecea;color:#842029;border-radius:10px;'><h3>Database Connection Failed</h3><p>Ensure MySQL is running and <code>database.sql</code> is imported.</p></div>");
}
$conn->set_charset("utf8mb4");

function setFlash($message, $type = "success") {
    $_SESSION['flash_msg'] = $message;
    $_SESSION['flash_type'] = $type;
}

function registerUser($conn, $name, $email, $password) {
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $check->close();
        return "Email already registered. Please log in.";
    }
    $check->close();

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $hashed);
    if ($stmt->execute()) {
        $_SESSION['user_id'] = $stmt->insert_id;
        $_SESSION['user_name'] = $name;
        $stmt->close();
        return true;
    }
    $stmt->close();
    return "Registration failed. Please try again.";
}

function loginUser($conn, $email, $password) {
    $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        return true;
    }
    return false;
}

function adjustWater($conn, $user_id, $delta) {
    if ($delta > 0) {
        $stmt = $conn->prepare("INSERT INTO wellness_logs (user_id, log_date, water_glasses, sleep_hours, steps, mood) VALUES (?, CURDATE(), 1, 0.0, 0, 'Happy') ON DUPLICATE KEY UPDATE water_glasses = water_glasses + 1");
    } else {
        $stmt = $conn->prepare("UPDATE wellness_logs SET water_glasses = GREATEST(0, water_glasses - 1) WHERE user_id = ? AND log_date = CURDATE()");
    }
    $stmt->bind_param("i", $user_id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function saveWellnessLog($conn, $user_id, $water, $sleep, $steps, $mood) {
    if (!in_array($mood, ['Happy', 'Neutral', 'Sad'], true)) $mood = 'Happy';
    $stmt = $conn->prepare("INSERT INTO wellness_logs (user_id, log_date, water_glasses, sleep_hours, steps, mood) VALUES (?, CURDATE(), ?, ?, ?, ?) ON DUPLICATE KEY UPDATE water_glasses=VALUES(water_glasses), sleep_hours=VALUES(sleep_hours), steps=VALUES(steps), mood=VALUES(mood)");
    $stmt->bind_param("iidis", $user_id, $water, $sleep, $steps, $mood);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function deleteWellnessLog($conn, $user_id, $log_date) {
    $stmt = $conn->prepare("DELETE FROM wellness_logs WHERE user_id = ? AND log_date = ?");
    $stmt->bind_param("is", $user_id, $log_date);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getTodayWellness($conn, $user_id) {
    $stmt = $conn->prepare("SELECT water_glasses, sleep_hours, steps, mood FROM wellness_logs WHERE user_id = ? AND log_date = CURDATE()");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: ['water_glasses' => 0, 'sleep_hours' => 0.0, 'steps' => 0, 'mood' => 'Happy'];
}

function getRecentLogs($conn, $user_id) {
    $stmt = $conn->prepare("SELECT log_date, water_glasses, sleep_hours, steps, mood FROM wellness_logs WHERE user_id = ? ORDER BY log_date DESC LIMIT 7");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function getWeeklyStats($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS days_logged, COALESCE(ROUND(AVG(water_glasses),1),0) AS avg_water, COALESCE(ROUND(AVG(sleep_hours),1),0) AS avg_sleep, COALESCE(ROUND(AVG(steps),0),0) AS avg_steps FROM wellness_logs WHERE user_id = ? AND log_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: ['days_logged' => 0, 'avg_water' => 0, 'avg_sleep' => 0, 'avg_steps' => 0];
}

function getWellnessTips($conn) {
    $res = $conn->query("SELECT category, title, description FROM wellness_tips ORDER BY id DESC");
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function addWellnessTip($conn, $cat, $title, $desc) {
    if (!in_array($cat, ['Hydration', 'Sleep', 'Movement', 'Mindfulness', 'Nutrition', 'Environment'], true)) $cat = 'Mindfulness';
    $stmt = $conn->prepare("INSERT INTO wellness_tips (category, title, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $cat, $title, $desc);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function saveFeedback($conn, $name, $email, $message) {
    $stmt = $conn->prepare("INSERT INTO feedback (name, email, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $message);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getRecentFeedback($conn) {
    $res = $conn->query("SELECT name, message, DATE_FORMAT(created_at, '%d %b %Y') AS submitted_on FROM feedback ORDER BY id DESC LIMIT 4");
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

if (isset($_GET['action'])) {
    if ($_GET['action'] === 'logout') {
        session_unset();
        session_destroy();
        header("Location: index.php?page=home");
        exit;
    }
    if ($_GET['action'] === 'export_csv' && isset($_SESSION['user_id'])) {
        $uid = (int)$_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT log_date, water_glasses, sleep_hours, steps, mood FROM wellness_logs WHERE user_id = ? ORDER BY log_date DESC");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $res = $stmt->get_result();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="wellnest_logs.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Water (Glasses)', 'Sleep (Hours)', 'Steps', 'Mood']);
        while ($r = $res->fetch_assoc()) fputcsv($out, $r);
        fclose($out);
        $stmt->close();
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'signup') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            setFlash("Enter a valid name, email, and 6+ character password.", "error");
        } else {
            $res = registerUser($conn, $name, $email, $pass);
            $res === true ? setFlash("Welcome to WellNest, " . htmlspecialchars($name) . "!") : setFlash($res, "error");
        }
        header("Location: index.php?page=dashboard"); exit;
    }
    if ($action === 'login') {
        if (loginUser($conn, trim($_POST['email'] ?? ''), $_POST['password'] ?? '')) {
            setFlash("Welcome back, " . htmlspecialchars($_SESSION['user_name']) . "!");
        } else {
            setFlash("Invalid email or password.", "error");
        }
        header("Location: index.php?page=dashboard"); exit;
    }
    if ($action === 'add_water' && isset($_SESSION['user_id'])) {
        adjustWater($conn, (int)$_SESSION['user_id'], 1);
        setFlash("+1 glass of water logged!");
        header("Location: index.php?page=dashboard"); exit;
    }
    if ($action === 'remove_water' && isset($_SESSION['user_id'])) {
        adjustWater($conn, (int)$_SESSION['user_id'], -1);
        setFlash("-1 glass adjusted.");
        header("Location: index.php?page=dashboard"); exit;
    }
    if ($action === 'save_wellness' && isset($_SESSION['user_id'])) {
        $w = max(0, (int)($_POST['water_glasses'] ?? 0));
        $sl = max(0, min(24, (float)($_POST['sleep_hours'] ?? 0)));
        $st = max(0, (int)($_POST['steps'] ?? 0));
        $m = $_POST['mood'] ?? 'Happy';
        saveWellnessLog($conn, (int)$_SESSION['user_id'], $w, $sl, $st, $m) ? setFlash("Today's wellness log saved!") : setFlash("Save failed.", "error");
        header("Location: index.php?page=dashboard"); exit;
    }
    if ($action === 'delete_log' && isset($_SESSION['user_id'])) {
        deleteWellnessLog($conn, (int)$_SESSION['user_id'], $_POST['log_date'] ?? '');
        setFlash("Wellness log deleted.");
        header("Location: index.php?page=dashboard"); exit;
    }
    if ($action === 'add_tip' && isset($_SESSION['user_id'])) {
        $t = trim($_POST['title'] ?? ''); $d = trim($_POST['description'] ?? '');
        if ($t !== '' && $d !== '' && addWellnessTip($conn, $_POST['category'] ?? 'Mindfulness', $t, $d)) {
            setFlash("Community wellness tip added to MySQL!");
        } else {
            setFlash("Please fill in all tip fields.", "error");
        }
        header("Location: index.php?page=tips"); exit;
    }
    if ($action === 'contact') {
        $n = trim($_POST['name'] ?? ''); $e = trim($_POST['email'] ?? ''); $msg = trim($_POST['message'] ?? '');
        if ($n !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) && $msg !== '' && saveFeedback($conn, $n, $e, $msg)) {
            setFlash("Thank you! Your feedback has been saved to MySQL.");
        } else {
            setFlash("Please enter a valid name, email, and message.", "error");
        }
        header("Location: index.php?page=contact"); exit;
    }
}