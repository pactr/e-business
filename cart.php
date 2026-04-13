<?php
session_start();

$host = "localhost";
$username = "root";
$password = "";
$database = "emarket";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

function findColumn(array $columns, array $candidates) {
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $columns, true)) {
            return $candidate;
        }
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'place_order') {
    header('Content-Type: application/json');

    $phone = trim($_POST['phone'] ?? '');
    $pin = trim($_POST['pin'] ?? '');
    $cartJson = $_POST['cart'] ?? '';
    $total = floatval($_POST['total'] ?? 0);
    $summary = trim($_POST['summary'] ?? '');
    $userId = $_SESSION['user_id'] ?? null;

    $cleanedPhone = preg_replace('/[^0-9+]/', '', $phone);
    if ($phone === '' || $pin === '' || $cartJson === '' || $total <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing order details.']);
        exit;
    }

    if (!preg_match('/^(0\d{9}|\+254\d{9})$/', $cleanedPhone)) {
        echo json_encode(['success' => false, 'message' => 'Enter a valid Safaricom number.']);
        exit;
    }

    $decodedCart = json_decode($cartJson, true);
    if (!is_array($decodedCart)) {
        echo json_encode(['success' => false, 'message' => 'Invalid cart data.']);
        exit;
    }

    if ($summary === '') {
        $summaryItems = [];
        foreach ($decodedCart as $item) {
            $qty = isset($item['quantity']) ? intval($item['quantity']) : 1;
            $name = $item['name'] ?? 'Item';
            $summaryItems[] = $qty . 'x ' . $name;
        }
        $summary = implode(', ', $summaryItems);
    }

    $orderColsResult = $conn->query("SHOW COLUMNS FROM orders");
    $orderColumns = [
        'user_id' => null,
        'summary' => null,
        'total' => null,
        'status' => null,
        'phone' => null,
        'created' => null,
    ];

    if ($orderColsResult) {
        $orderCols = [];
        while ($row = $orderColsResult->fetch_assoc()) {
            $orderCols[] = $row['Field'];
        }

        $orderColumns['user_id'] = findColumn($orderCols, ['user_id', 'customer_id', 'user', 'customer']);
        $orderColumns['summary'] = findColumn($orderCols, ['products_summary', 'product_summary', 'items', 'order_items', 'products', 'product_list']);
        $orderColumns['total'] = findColumn($orderCols, ['total_amount', 'amount', 'total', 'order_total', 'subtotal']);
        $orderColumns['status'] = findColumn($orderCols, ['status', 'order_status', 'payment_status']);
        $orderColumns['phone'] = findColumn($orderCols, ['phone', 'customer_phone', 'contact', 'mobile']);
        $orderColumns['created'] = findColumn($orderCols, ['created_at', 'order_date', 'created', 'date_created', 'timestamp']);
    }

    $insertColumns = [];
    $insertValues = [];

    if ($orderColumns['user_id']) {
        $insertColumns[] = $orderColumns['user_id'];
        $insertValues[] = $userId ? intval($userId) : 'NULL';
    }

    if ($orderColumns['summary']) {
        $insertColumns[] = $orderColumns['summary'];
        $insertValues[] = "'" . $conn->real_escape_string($summary) . "'";
    }

    if ($orderColumns['total']) {
        $insertColumns[] = $orderColumns['total'];
        $insertValues[] = $total;
    }

    if ($orderColumns['status']) {
        $insertColumns[] = $orderColumns['status'];
        $insertValues[] = "'Pending'";
    }

    if ($orderColumns['phone']) {
        $insertColumns[] = $orderColumns['phone'];
        $insertValues[] = "'" . $conn->real_escape_string($cleanedPhone) . "'";
    }

    if ($orderColumns['created']) {
        $insertColumns[] = $orderColumns['created'];
        $insertValues[] = 'NOW()';
    }

    if (empty($insertColumns)) {
        echo json_encode(['success' => false, 'message' => 'Order table is not configured correctly.']);
        exit;
    }

    $sql = "INSERT INTO orders (" . implode(', ', $insertColumns) . ") VALUES (" . implode(', ', $insertValues) . ")";

    if ($conn->query($sql) === true) {
        echo json_encode(['success' => true, 'message' => 'Order made successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel = "stylesheet" href="file.css">
    <link rel="stylesheet" 
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <section id = "header">
       <a href="#"><img src="icons/234183792-removebg-preview.png" class="logo" alt=""style = "width: 90px; height: auto;"></a>
      <div>
    <ul id="navbar">
        <li><a  href="index.php">Home</a></li>
        <li><a href="Shop.php">Shop</a></li>
        <li><a  href="about.php">About</a></li>
        <li><a  href="contact.php">Contact</a></li>
        <li id="ig-bag"><a  class="active" href="cart.php"><i class="fa-solid fa-cart-shopping"></i>
        <span id="cart-count">0</span></a></li>
         <a href ="#" id="close"><i class="fa-solid fa-xmark"></i></a>
    </ul>
</div>

<div id="mobile">
     <a href="cart.php"><i class="fa-solid fa-cart-shopping"></i></a>
      <i id="bar" class="fas fa-outdent"></i>
</div>
     </section>


        <section id = "page-header">
           
            <h2>#Let's talk.</h2>
            
            <p>LEAVE A MESSAGE, We would love to hear from you.</p>
            
    
     </section>

     <section id="cart"class="section-p1">
        <table width="100%">
            <thead>
                <tr>
                    <td>remove</td>
                     <td>image</td>
                      <td>product</td>
                       <td>price</td>
                        <td>Quantity</td>
                         <td>Subtotal</td>
                </tr>
            </thead>
            <tbody id="cart-items"></tbody>
   
        </table>
     </section>
     <section id="cart-add" class="section-p1">
    <div id="subtotals">
        <p>Cart Subtotal: Ksh <span id="subtotal">0</span></p>
        <button id="pay-now" style="padding: 10px 20px; background: #ff3f3f; color: white; border: none; cursor: pointer;">
            Pay Now
        </button>
    </div>
</section>

<div id="mpesa-modal" class="mpesa-modal">
    <div class="mpesa-modal-content">
        <form id="mpesa-form" method="POST">
            <input type="hidden" name="action" value="place_order">
            <input type="hidden" id="mpesa-cart" name="cart" value="">
            <input type="hidden" id="mpesa-total-hidden" name="total" value="0">
            <input type="hidden" id="mpesa-summary-hidden" name="summary" value="">

            <span id="mpesa-close" class="mpesa-close">&times;</span>
            <h2>Confirm Payment</h2>
            <p id="mpesa-confirm-text">Enter your Safaricom phone number to begin payment.</p>
            <p><strong>Pay to:</strong> STACIA COMPANY</p>
            <p><strong>Number:</strong> <span id="mpesa-company-number">0115072559</span></p>
            <input id="mpesa-phone" name="phone" type="tel" placeholder="07XXXXXXXX" />
            <input id="mpesa-pin" name="pin" type="password" placeholder="Enter M-Pesa PIN" style="display:none;" maxlength="6" />
            <div class="mpesa-actions">
                <button id="mpesa-action" type="button">Continue</button>
                <button id="mpesa-cancel" type="button" class="mpesa-cancel">Cancel</button>
            </div>
            <div id="mpesa-message" class="mpesa-message"></div>
        </form>
    </div>
</div>

    <footer class="  section-m1">
     <div class="col">
          <img class="logo" src="icons/234183792-removebg-preview.png">
          <p><strong>Adress:</strong> 60200 Meru Road, street 7, meru town</p>
            <p><strong>Phone:+254-</strong>115072559</p>
              <p><strong>opening hours:</strong>8:00 - 16:50 mon - sat</p>
              <div class="follow">
               <h4>follow us</h4>
              <div class="icon">
              <i class="fa-brands fa-facebook"></i>
              <i class="fa-brands fa-whatsapp"></i>
               <i class="fa-brands fa-instagram"></i>
               <i class="fa-brands fa-twitter"></i>
               <i class="fa-brands fa-linkedin"></i>

              </div>
              </div>
          </div>

          <div class ="col">
               <h4>About</h4>
               <a href="#">About us</a>
                <a href="#">Delivery information</a>
                 <a href="#">privacy policy</a>
                  <a href="#">Terms & conditions</a>
                   <a href="#">contact us</a>
          </div>
          
            <div class ="col">
               <h4>About</h4>
               <a href="#">my Account</a>
                <a href="#">sign in</a>
                 <a href="#">view cart</a>
                  <a href="#">track my order</a>
                   <a href="#">help</a>
          </div>
          <div class="col install">
               <h4>Install App</h4>
               <p>From App store or Google play</p>
               <div class="row">
                    <img src="icons/WhatsApp Image 2026-03-10 at 3.01.21 PM.jpeg"alt="">
                        <img src="icons/WhatsApp Image 2026-03-09 at 9.52.57 PM.jpeg"alt="">
               </div>
               <div class ="secured">
               <p>Secured payment gateways</p>
               <img src="icons/Airtel Money Uganda Logo PNG Vector (PDF) Free Download.jpeg"alt="">
               <img src="icons/download.jpeg"alt="">
               <img src="icons/download.png"alt="">
               </div>
          </div>
          
        
<div class="copyright">
               <p>© 2026 lewis patrick.co.ke</p>
          </div>
          
    </footer>
   
<script src="script.js"></script>
</body>
</html>
