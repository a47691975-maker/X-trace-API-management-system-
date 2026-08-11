<?php
// ========== SESSION START ==========
session_start();

// ========== DATABASE CONFIG ==========
date_default_timezone_set('Asia/Kolkata');

// Vercel Environment Variables
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'api_manager');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('SITE_PASSWORD', 'ADARSH');

// ========== DATABASE CONNECTION ==========
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_PERSISTENT => true]
    );
    
    // Auto-create table
    $pdo->exec("CREATE TABLE IF NOT EXISTS apis (
        id INT AUTO_INCREMENT PRIMARY KEY,
        api_name VARCHAR(255) NOT NULL,
        api_key VARCHAR(500) NOT NULL,
        original_key VARCHAR(500) NOT NULL,
        expiry_date DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE
    )");
} catch(PDOException $e) {
    die("Database Connection Failed! Please check environment variables.");
}

// ========== LOGIN CHECK ==========
if(!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    // Show login form
    if(isset($_POST['login_password']) && $_POST['login_password'] === SITE_PASSWORD) {
        $_SESSION['authenticated'] = true;
        header('Location: /');
        exit();
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>API Manager - Login</title>
        <style>
            * { margin:0; padding:0; box-sizing:border-box; }
            body {
                font-family: Arial, sans-serif;
                background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            .login-box {
                background: white;
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.5);
                width: 100%;
                max-width: 400px;
                text-align: center;
            }
            .login-box h2 { color: #1a1a2e; margin-bottom: 10px; }
            .login-box p { color: #666; margin-bottom: 25px; }
            .login-box input {
                width: 100%;
                padding: 14px;
                margin: 10px 0;
                border: 2px solid #ddd;
                border-radius: 8px;
                font-size: 16px;
            }
            .login-box input:focus {
                outline: none;
                border-color: #667eea;
            }
            .login-box button {
                width: 100%;
                padding: 14px;
                background: linear-gradient(135deg, #667eea, #764ba2);
                color: white;
                border: none;
                border-radius: 8px;
                cursor: pointer;
                font-size: 18px;
                font-weight: 600;
            }
            .login-box button:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
            .error {
                color: #e74c3c;
                background: #f8d7da;
                padding: 10px;
                border-radius: 8px;
                margin: 10px 0;
            }
            .footer { margin-top: 20px; color: #999; font-size: 13px; }
            .footer strong { color: #667eea; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2>🔐 API Manager</h2>
            <p>Login to manage your Vercel APIs</p>
            <?php if(isset($_POST['login_password']) && $_POST['login_password'] !== SITE_PASSWORD): ?>
                <div class="error">❌ Incorrect password!</div>
            <?php endif; ?>
            <form method="POST">
                <input type="password" name="login_password" placeholder="Enter Password" required>
                <button type="submit">Login</button>
            </form>
            <div class="footer">Default Password: <strong>ADARSH</strong></div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// ========== CRUD OPERATIONS ==========

// ADD API
if(isset($_POST['add_api'])) {
    $api_name = trim($_POST['api_name']);
    $api_key = trim($_POST['api_key']);
    $original_key = trim($_POST['original_key']);
    $expiry_type = $_POST['expiry_type'];
    
    if(!empty($api_name) && !empty($api_key) && !empty($original_key)) {
        if($expiry_type === 'custom') {
            $expiry_date = $_POST['custom_date'];
        } else {
            $expiry_date = date('Y-m-d H:i:s', strtotime($expiry_type));
        }
        $stmt = $pdo->prepare("INSERT INTO apis (api_name, api_key, original_key, expiry_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$api_name, $api_key, $original_key, $expiry_date]);
        $success = "✅ API added successfully!";
    } else {
        $error = "⚠️ Please fill all fields!";
    }
}

// UPDATE API
if(isset($_POST['update_api'])) {
    $id = (int)$_POST['api_id'];
    $api_key = trim($_POST['api_key']);
    $original_key = trim($_POST['original_key']);
    $expiry_date = $_POST['expiry_date'];
    
    if(!empty($api_key) && !empty($original_key)) {
        $stmt = $pdo->prepare("UPDATE apis SET api_key = ?, original_key = ?, expiry_date = ? WHERE id = ?");
        $stmt->execute([$api_key, $original_key, $expiry_date, $id]);
        $success = "✅ API updated successfully!";
    }
}

// DELETE API
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM apis WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: /?deleted=1');
    exit();
}

// LOGOUT
if(isset($_GET['logout'])) {
    session_destroy();
    header('Location: /');
    exit();
}

// ========== FETCH APIs ==========
$apis = $pdo->query("SELECT * FROM apis ORDER BY created_at DESC")->fetchAll();

// Check expiry
foreach($apis as &$api) {
    $now = new DateTime();
    $expiry = new DateTime($api['expiry_date']);
    if($now > $expiry) {
        $api['is_active'] = false;
        $stmt = $pdo->prepare("UPDATE apis SET is_active = 0 WHERE id = ?");
        $stmt->execute([$api['id']]);
    }
}

$total = count($apis);
$active = count(array_filter($apis, fn($a) => $a['is_active']));
$expired = $total - $active;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Manager</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .header h1 { color: #1a1a2e; }
        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
        }
        .logout-btn:hover { background: #c0392b; }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-card .num { font-size: 28px; font-weight: bold; }
        .stat-card.total .num { color: #667eea; }
        .stat-card.active .num { color: #27ae60; }
        .stat-card.expired .num { color: #e74c3c; }
        .stat-card .label { color: #666; font-size: 13px; margin-top: 5px; }
        .alert {
            padding: 12px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .form-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .form-grid input {
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-grid input:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: white;
        }
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-sm { padding: 8px 15px; font-size: 13px; }
        .time-options {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin: 10px 0;
        }
        .time-options button {
            padding: 8px 16px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 8px;
            cursor: pointer;
        }
        .time-options button.selected {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .api-card {
            border: 1px solid #e8e8e8;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 15px;
        }
        .api-card:hover { box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        .api-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .api-name { font-size: 17px; font-weight: 600; color: #1a1a2e; }
        .status {
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status.active { background: #d4edda; color: #155724; }
        .status.expired { background: #f8d7da; color: #721c24; }
        .api-details {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            margin: 12px 0;
            padding: 12px 0;
            border-top: 1px solid #f0f0f0;
            border-bottom: 1px solid #f0f0f0;
        }
        .api-details code {
            background: #f5f5f5;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 13px;
            display: inline-block;
            margin-top: 4px;
            word-break: break-all;
        }
        .api-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .edit-form {
            display: none;
            margin-top: 15px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .edit-form.active { display: block; }
        .edit-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
        }
        .edit-grid input {
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 6px;
            width: 100%;
        }
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #888;
        }
        .empty-state .icon { font-size: 50px; margin-bottom: 10px; }
        .footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
            color: #999;
            font-size: 13px;
        }
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .api-details { grid-template-columns: 1fr; }
            .edit-grid { grid-template-columns: 1fr; }
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>🔑 API Manager</h1>
            <div>
                <span style="margin-right:15px; color:#666;"><?php echo date('d M Y'); ?></span>
                <a href="/?logout=1" class="logout-btn">🚪 Logout</a>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats">
            <div class="stat-card total"><div class="num"><?php echo $total; ?></div><div class="label">📦 Total</div></div>
            <div class="stat-card active"><div class="num"><?php echo $active; ?></div><div class="label">✅ Active</div></div>
            <div class="stat-card expired"><div class="num"><?php echo $expired; ?></div><div class="label">❌ Expired</div></div>
        </div>

        <!-- ALERTS -->
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if(isset($_GET['deleted'])): ?>
            <div class="alert alert-success">🗑️ API deleted!</div>
        <?php endif; ?>

        <!-- ADD API -->
        <div class="form-section">
            <h2>📌 Add Vercel Cloned API</h2>
            <form method="POST">
                <div class="form-grid">
                    <input type="text" name="api_name" placeholder="API Name (e.g., Google Maps)" required>
                    <input type="text" name="api_key" placeholder="New API Key" required>
                    <input type="text" name="original_key" placeholder="Original Vercel Key" required>
                    <div>
                        <label style="display:block; margin-bottom:8px; font-weight:500;">⏰ Expiry Time:</label>
                        <div class="time-options">
                            <button type="button" onclick="setExpiry('+1 hour', this)">1 Hour</button>
                            <button type="button" onclick="setExpiry('+15 days', this)">15 Days</button>
                            <button type="button" onclick="setExpiry('+1 month', this)">1 Month</button>
                            <button type="button" onclick="setExpiry('custom', this)">Custom</button>
                        </div>
                        <input type="hidden" name="expiry_type" id="expiry_type" value="">
                        <input type="datetime-local" name="custom_date" id="custom_date" style="display:none; margin-top:10px; width:100%; padding:10px; border:2px solid #ddd; border-radius:8px;">
                    </div>
                </div>
                <button type="submit" name="add_api" class="btn btn-primary" style="margin-top:15px;">➕ Add API</button>
            </form>
        </div>

        <!-- API LIST -->
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
                <h2>📋 Your APIs</h2>
                <span style="color:#888; font-size:14px;">Total: <?php echo $total; ?></span>
            </div>

            <?php if(count($apis) > 0): ?>
                <?php foreach($apis as $api): ?>
                    <div class="api-card">
                        <div class="api-header">
                            <span class="api-name"><?php echo htmlspecialchars($api['api_name']); ?></span>
                            <span class="status <?php echo $api['is_active'] ? 'active' : 'expired'; ?>">
                                <?php echo $api['is_active'] ? '✅ Active' : '❌ Expired'; ?>
                            </span>
                        </div>
                        <div class="api-details">
                            <div>
                                <strong>🔑 API Key</strong><br>
                                <code><?php echo htmlspecialchars($api['api_key']); ?></code>
                            </div>
                            <div>
                                <strong>📝 Original Key</strong><br>
                                <code><?php echo htmlspecialchars($api['original_key']); ?></code>
                            </div>
                            <div>
                                <strong>⏰ Expiry</strong><br>
                                <code><?php echo date('d M Y, h:i A', strtotime($api['expiry_date'])); ?></code>
                            </div>
                        </div>
                        <div class="api-actions">
                            <button onclick="toggleEdit(<?php echo $api['id']; ?>)" class="btn btn-primary btn-sm">✏️ Edit</button>
                            <a href="/?delete=<?php echo $api['id']; ?>" onclick="return confirm('Delete this API?')" class="btn btn-danger btn-sm">🗑️ Delete</a>
                        </div>
                        
                        <div class="edit-form" id="edit-<?php echo $api['id']; ?>">
                            <form method="POST">
                                <input type="hidden" name="api_id" value="<?php echo $api['id']; ?>">
                                <div class="edit-grid">
                                    <input type="text" name="api_key" value="<?php echo htmlspecialchars($api['api_key']); ?>" required>
                                    <input type="text" name="original_key" value="<?php echo htmlspecialchars($api['original_key']); ?>" required>
                                    <input type="datetime-local" name="expiry_date" value="<?php echo date('Y-m-d\TH:i', strtotime($api['expiry_date'])); ?>" required>
                                </div>
                                <button type="submit" name="update_api" class="btn btn-success btn-sm" style="margin-top:10px;">💾 Update</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">📭</div>
                    <h3>No APIs Found</h3>
                    <p>Add your first Vercel cloned API above!</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="footer">
            🚀 Deployed on Vercel | Password: <strong>ADARSH</strong>
        </div>
    </div>

    <script>
        function setExpiry(value, btn) {
            document.querySelectorAll('.time-options button').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            document.getElementById('expiry_type').value = value;
            document.getElementById('custom_date').style.display = value === 'custom' ? 'block' : 'none';
        }
        function toggleEdit(id) {
            document.getElementById('edit-' + id).classList.toggle('active');
        }
    </script>
</body>
</html>