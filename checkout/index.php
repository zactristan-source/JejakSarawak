<?php
// M4 UI prototype only. Replace demo data with authenticated session and database values during integration.
$demoItems = [
    ['name' => 'Pua Kumbu Table Runner', 'qty' => 1, 'price' => 189.90],
    ['name' => 'Sarawak Beaded Bracelet', 'qty' => 2, 'price' => 35.00],
];
$subtotal = array_reduce($demoItems, fn($sum, $item) => $sum + $item['qty'] * $item['price'], 0.0);
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout | JejakSarawak</title>
  <link rel="stylesheet" href="../assets/css/m4-checkout.css">
 <script src="../assets/js/m4-checkout.js?v=4" defer></script>
</head>
<body>
<header class="site-header"><a class="brand" href="#">✺ JejakSarawak</a><span>Checkout preview · M4</span></header>
<main class="container">
  <p class="eyebrow">SECURE CHECKOUT · UI PROTOTYPE</p>
  <h1>Complete your order</h1>
  <p class="intro">Review your delivery details and purchase summary. No real order or payment will be created in this preview.</p>
  <div class="layout">
   <form id="checkout-form" class="panel"
      method="POST" action="process.php" novalidate>
      <h2>Delivery information</h2>
      <label for="fullName">Full name</label>
      <input id="fullName" name="fullName" required minlength="3" maxlength="100" placeholder="Siti Aminah binti Ali" autocomplete="name">
      <label for="phone">Malaysian mobile number</label>
      <input id="phone" name="phone" required placeholder="0128765432" autocomplete="tel">
      <label for="address">Delivery address</label>
      <textarea id="address" name="address" required minlength="10" maxlength="200" rows="3" placeholder="Lot 12, Jalan Muara Tuang"></textarea>
      <div class="two-col">
        <div><label for="postcode">Postcode</label><input id="postcode" name="postcode" required inputmode="numeric" maxlength="5" placeholder="94300"></div>
        <div><label for="city">City</label><input id="city" name="city" required placeholder="Kota Samarahan"></div>
      </div>
      <label for="state">State</label>
      <select id="state" name="state" required><option value="">Select a state</option><option>Sarawak</option><option>Sabah</option><option>Johor</option><option>Kedah</option><option>Kelantan</option><option>Melaka</option><option>Negeri Sembilan</option><option>Pahang</option><option>Perak</option><option>Perlis</option><option>Pulau Pinang</option><option>Selangor</option><option>Terengganu</option><option>Kuala Lumpur</option><option>Putrajaya</option><option>Labuan</option></select>
      <h2>Dummy payment</h2>
      <p class="small">Choose a simulation outcome. This is a UI-only preview.</p>
      <div class="payment-options"><label><input type="radio" name="scenario" value="success" checked> Simulate success</label><label><input type="radio" name="scenario" value="failure"> Simulate failure</label></div>
      <button type="submit" id="place-order">Simulate payment</button>
      <div id="checkout-message" class="message" role="status" aria-live="polite"></div>
    </form>
    <aside class="panel summary">
      <h2>Order summary</h2>
      <?php foreach ($demoItems as $item): ?>
      <div class="item"><div><strong><?= e($item['name']) ?></strong><span>Qty <?= (int)$item['qty'] ?> · RM <?= number_format($item['price'], 2) ?> each</span></div><strong>RM <?= number_format($item['qty'] * $item['price'], 2) ?></strong></div>
      <?php endforeach; ?>
      <hr>
      <div class="amount"><span>Subtotal</span><span>RM <?= number_format($subtotal, 2) ?></span></div>
      <div class="amount total"><strong>Total</strong><strong>RM <?= number_format($subtotal, 2) ?></strong></div>
      <p class="notice">Demo values only. Final checkout totals must be recalculated on the PHP server from the shared database.</p>
    </aside>
  </div>
</main>
<footer>JejakSarawak · Sarawak crafts · Student development preview</footer>
</body>
</html>
