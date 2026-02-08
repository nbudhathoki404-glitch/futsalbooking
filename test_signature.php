<?php
/**
 * eSewa Signature Test Tool
 * Use this to verify your signature generation is correct
 */

require_once 'esewa_config.php';

// Test values from eSewa documentation
$test_total_amount = "110";
$test_transaction_uuid = "241028";
$test_product_code = "EPAYTEST";

// Generate message
$message = $test_total_amount . "," . $test_transaction_uuid . "," . $test_product_code;

// Generate signature
$signature = generateEsewaSignature($message);

// Expected signature from eSewa docs
$expected_signature = "i94zsd3oXF6ZsSr/kGqT4sSzYQzjj1W/waxjWyRwaME=";

?>
<!DOCTYPE html>
<html>
<head>
    <title>eSewa Signature Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }
        .result {
            background: #f0f0f0;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .code { 
            background: #e9ecef; 
            padding: 2px 6px; 
            border-radius: 3px;
            font-family: monospace;
        }
        h3 { margin-top: 30px; }
    </style>
</head>
<body>
    <h1>🔐 eSewa Signature Test Tool</h1>
    
    <h3>1. Test with eSewa Documentation Example</h3>
    <div class="result">
        <strong>Message:</strong> <span class="code"><?php echo $message; ?></span><br>
        <strong>Secret Key:</strong> <span class="code"><?php echo ESEWA_SECRET_KEY; ?></span><br>
        <strong>Generated Signature:</strong> <span class="code"><?php echo $signature; ?></span><br>
        <strong>Expected Signature:</strong> <span class="code"><?php echo $expected_signature; ?></span>
    </div>
    
    <div class="result <?php echo ($signature === $expected_signature) ? 'success' : 'error'; ?>">
        <?php if ($signature === $expected_signature): ?>
            ✓ <strong>SUCCESS!</strong> Signature matches eSewa documentation example.
        <?php else: ?>
            ✗ <strong>FAILED!</strong> Signature does not match. Check your secret key and hash_hmac implementation.
        <?php endif; ?>
    </div>

    <h3>2. Test Your Own Values</h3>
    <form method="POST">
        <div style="margin: 10px 0;">
            <label>Total Amount: </label>
            <input type="text" name="amount" value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : '100'; ?>" required>
        </div>
        <div style="margin: 10px 0;">
            <label>Transaction UUID: </label>
            <input type="text" name="uuid" value="<?php echo isset($_POST['uuid']) ? htmlspecialchars($_POST['uuid']) : 'TEST123'; ?>" required>
        </div>
        <div style="margin: 10px 0;">
            <label>Product Code: </label>
            <input type="text" name="product_code" value="<?php echo isset($_POST['product_code']) ? htmlspecialchars($_POST['product_code']) : ESEWA_MERCHANT_CODE; ?>" required>
        </div>
        <button type="submit">Generate Signature</button>
    </form>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <?php
        $custom_amount = $_POST['amount'];
        $custom_uuid = $_POST['uuid'];
        $custom_product = $_POST['product_code'];
        $custom_message = $custom_amount . "," . $custom_uuid . "," . $custom_product;
        $custom_signature = generateEsewaSignature($custom_message);
        ?>
        <div class="result">
            <strong>Your Message:</strong> <span class="code"><?php echo htmlspecialchars($custom_message); ?></span><br>
            <strong>Your Signature:</strong> <span class="code"><?php echo $custom_signature; ?></span>
        </div>
    <?php endif; ?>

    <h3>3. Current Configuration</h3>
    <div class="result">
        <strong>Merchant Code:</strong> <span class="code"><?php echo ESEWA_MERCHANT_CODE; ?></span><br>
        <strong>Secret Key:</strong> <span class="code"><?php echo ESEWA_SECRET_KEY; ?></span><br>
        <strong>Payment URL:</strong> <span class="code"><?php echo ESEWA_PAYMENT_URL; ?></span><br>
        <strong>Verify URL:</strong> <span class="code"><?php echo ESEWA_VERIFY_URL; ?></span>
    </div>

    <h3>4. Common Issues</h3>
    <div class="result">
        <ul>
            <li><strong>Wrong secret key:</strong> Make sure it's exactly <code>8gBm/:&EnhH.1/q</code> for UAT</li>
            <li><strong>Extra spaces:</strong> Message should have no spaces except what you intend</li>
            <li><strong>Wrong decimal format:</strong> Use dot (.) not comma (,) for decimals</li>
            <li><strong>Field order:</strong> Must be exactly: total_amount,transaction_uuid,product_code</li>
            <li><strong>Type mismatch:</strong> All values should be strings when building message</li>
        </ul>
    </div>

    <h3>5. Test Form Submission to eSewa</h3>
    <form action="<?php echo ESEWA_PAYMENT_URL; ?>" method="POST" target="_blank">
        <input type="hidden" name="amount" value="100">
        <input type="hidden" name="tax_amount" value="10">
        <input type="hidden" name="total_amount" value="110">
        <input type="hidden" name="transaction_uuid" value="TEST-<?php echo time(); ?>">
        <input type="hidden" name="product_code" value="EPAYTEST">
        <input type="hidden" name="product_service_charge" value="0">
        <input type="hidden" name="product_delivery_charge" value="0">
        <input type="hidden" name="success_url" value="<?php echo (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/esewa_success.php'; ?>">
        <input type="hidden" name="failure_url" value="<?php echo (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/esewa_failure.php'; ?>">
        <input type="hidden" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
        <input type="hidden" name="signature" value="<?php echo generateEsewaSignature('110,TEST-' . time() . ',EPAYTEST'); ?>">
        <button type="submit" style="padding: 10px 20px; background: #60a05b; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Test Direct Payment to eSewa
        </button>
    </form>
    <p style="color: #666; font-size: 0.9em;">This will open eSewa payment page in a new tab with test data</p>

</body>
</html>