<?php
session_start();
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli("127.0.0.1", "root", "", "wellnest_db", 3307);
if ($conn->connect_error) {
    $conn = @new mysqli("127.0.0.1", "root", "", "wellnest_db", 3306);
}

if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;max-width:560px;margin:40px auto;padding:20px;background:#fdecea;color:#842029;border-radius:10px;'>
        <h3>Database Connection Failed</h3>
        <p>Make sure MySQL is running and <code>database.sql</code> has been imported.</p>
    </div>");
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
        return "Email is already registered. Please log in.";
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

function addWaterGlass($conn, $user_id) {
    $stmt = $conn->prepare("
        INSERT INTO wellness_logs (user_id, log_date, water_glasses, sleep_hours, steps, mood)
        VALUES (?, CURDATE(), 1, 0.0, 0, 'Happy')
        ON DUPLICATE KEY UPDATE water_glasses = water_glasses + 1
    ");
    $stmt->bind_param("i", $user_id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function saveWellnessLog($conn, $user_id, $water, $sleep, $steps, $mood) {
    $allowed_moods = ['Happy', 'Neutral', 'Sad'];
    if (!in_array($mood, $allowed_moods, true)) {
        $mood = 'Happy';
    }
    $stmt = $conn->prepare("
        INSERT INTO wellness_logs (user_id, log_date, water_glasses, sleep_hours, steps, mood)
        VALUES (?, CURDATE(), ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            water_glasses = VALUES(water_glasses),
            sleep_hours = VALUES(sleep_hours),
            steps = VALUES(steps),
            mood = VALUES(mood)
    ");
    $stmt->bind_param("iidis", $user_id, $water, $sleep, $steps, $mood);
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

function getWellnessTips($conn) {
    $result = $conn->query("SELECT category, title, description FROM wellness_tips ORDER BY id ASC");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function saveFeedback($conn, $name, $email, $message) {
    $stmt = $conn->prepare("INSERT INTO feedback (name, email, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $message);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: index.php?page=home");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'signup') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            setFlash("Enter a valid name, email, and a password of at least 6 characters.", "error");
        } else {
            $res = registerUser($conn, $name, $email, $pass);
            if ($res === true) {
                setFlash("Account created! Welcome to WellNest, " . htmlspecialchars($name) . ".");
            } else {
                setFlash($res, "error");
            }
        }
        header("Location: index.php?page=dashboard");
        exit;
    }

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        if (loginUser($conn, $email, $pass)) {
            setFlash("Welcome back, " . htmlspecialchars($_SESSION['user_name']) . "!");
        } else {
            setFlash("Invalid email or password.", "error");
        }
        header("Location: index.php?page=dashboard");
        exit;
    }

    if ($action === 'add_water' && isset($_SESSION['user_id'])) {
        addWaterGlass($conn, (int)$_SESSION['user_id']);
        setFlash("+1 glass of water added for today!");
        header("Location: index.php?page=dashboard");
        exit;
    }

    if ($action === 'save_wellness' && isset($_SESSION['user_id'])) {
        $water = max(0, (int)($_POST['water_glasses'] ?? 0));
        $sleep = max(0, min(24, (float)($_POST['sleep_hours'] ?? 0)));
        $steps = max(0, (int)($_POST['steps'] ?? 0));
        $mood  = $_POST['mood'] ?? 'Happy';

        if (saveWellnessLog($conn, (int)$_SESSION['user_id'], $water, $sleep, $steps, $mood)) {
            setFlash("Today's wellness habits have been saved!");
        } else {
            setFlash("Could not save record. Please try again.", "error");
        }
        header("Location: index.php?page=dashboard");
        exit;
    }

    if ($action === 'contact') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
            setFlash("Please complete all contact fields with a valid email.", "error");
        } elseif (saveFeedback($conn, $name, $email, $message)) {
            setFlash("Thank you! Your feedback has been saved.");
        } else {
            setFlash("Something went wrong. Please try again.", "error");
        }
        header("Location: index.php?page=contact");
        exit;
    }
}