<?php
require_once "../config/database.php";

if (isset($_POST['submit'])) {
    date_default_timezone_set('Africa/Nairobi');
    $phonenumber = trim($_POST['phonenumber']);
    $amount = trim($_POST['amount']);

    // 1️⃣ Insert pending transaction
    $stmt = $conn->prepare("INSERT INTO stk_push (phonenumber, amount, status) VALUES (?, ?, 'Pending')");
    $stmt->bind_param("sd", $phonenumber, $amount);
    $stmt->execute();
    $transactionId = $stmt->insert_id; // save inserted row ID

    /** ----------------------------------------------
     * M-PESA API CREDENTIALS
     * ---------------------------------------------- */
    $consumerKey    = 'K1UgfEkQVmaQyxAE1JlpK3TfPj0aCvS5lZ1z35KVG37j1oqG';
    $consumerSecret = 'QXQgVvQn9h00sEQ1Gl5ih0az2ZZkIRTGf9VleG1ZlodLC3CVGpLTMO3HfcfnxtQD';
    $BusinessShortCode = '174379';
    $Passkey = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';

    /** Transaction Details */
    $AccountReference = 'Pio Spices East Africa';
    $TransactionDesc  = 'Lipa na Mpesa STK Push';
    $PartyA = $phonenumber;
    $Amount = $amount;
    $Timestamp = date('YmdHis');
    $Password = base64_encode($BusinessShortCode . $Passkey . $Timestamp);

    // Generate Access Token
    $access_token_url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
    $curl = curl_init($access_token_url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json; charset=utf8'],
        CURLOPT_USERPWD        => $consumerKey . ':' . $consumerSecret,
    ]);
    $result = curl_exec($curl);
    curl_close($curl);

    $response = json_decode($result);
    if (!isset($response->access_token)) {
        die("Error: Access token not found. Response: " . htmlspecialchars($result));
    }
    $accessToken = $response->access_token;

    // Initiate STK Push
    $stkheader = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken,
    ];

    $initiate_url = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
    $CallBackURL = 'https://stk-push-php.herokuapp.com/callback.php';

    $curl_post_data = [
        'BusinessShortCode' => $BusinessShortCode,
        'Password'          => $Password,
        'Timestamp'         => $Timestamp,
        'TransactionType'   => 'CustomerPayBillOnline',
        'Amount'            => $Amount,
        'PartyA'            => $PartyA,
        'PartyB'            => $BusinessShortCode,
        'PhoneNumber'       => $PartyA,
        'CallBackURL'       => $CallBackURL,
        'AccountReference'  => $AccountReference,
        'TransactionDesc'   => $TransactionDesc,
    ];

    $curl = curl_init($initiate_url);
    curl_setopt_array($curl, [
        CURLOPT_HTTPHEADER     => $stkheader,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($curl_post_data),
    ]);
    $curl_response = curl_exec($curl);
    curl_close($curl);

    $decoded = json_decode($curl_response, true);

    // 2️⃣ Update transaction status
    $status = (isset($decoded['ResponseCode']) && $decoded['ResponseCode'] == "0") ? 'Success' : 'Failed';
    $stmt = $conn->prepare("UPDATE stk_push SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $transactionId);
    $stmt->execute();

    // ────────────────────────────────────────────────
    //              DISPLAY RESPONSE + BACK BUTTON
    // ────────────────────────────────────────────────
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>STK Push Response</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background-color: #f4f6f8;
                padding: 40px;
                margin: 0;
            }
            .response-box {
                background: white;
                border-radius: 12px;
                box-shadow: 0 4px 16px rgba(0,0,0,0.1);
                padding: 30px;
                max-width: 720px;
                margin: 0 auto;
            }
            h2 {
                text-align: center;
                color: #007bff;
                margin-bottom: 24px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            th, td {
                text-align: left;
                padding: 12px 16px;
                border-bottom: 1px solid #eee;
            }
            th {
                background-color: #f1f1f1;
                color: #333;
                width: 38%;
            }
            tr:nth-child(even) {
                background-color: #fafafa;
            }
            .status-message {
                font-size: 1.2rem;
                font-weight: bold;
                text-align: center;
                margin: 30px 0 40px;
            }
            .success { color: #28a745; }
            .failed  { color: #dc3545; }
            .back-btn {
                display: inline-block;
                background: #6c757d;
                color: white;
                padding: 12px 28px;
                border-radius: 6px;
                text-decoration: none;
                font-weight: 500;
                transition: background 0.2s;
            }
            .back-btn:hover {
                background: #5a6268;
            }
            .center {
                text-align: center;
            }
        </style>
    </head>
    <body>
        <div class='response-box'>
            <h2>M-PESA STK Push Response</h2>

            <table>";
    foreach ($decoded as $key => $value) {
        echo "<tr>
                <th>" . htmlspecialchars($key) . "</th>
                <td>" . htmlspecialchars(is_array($value) ? json_encode($value) : $value) . "</td>
              </tr>";
    }
    echo "</table>";

    if ($status == 'Success') {
        echo "<p class='status-message success'>✅ Success! Request accepted for processing.</p>";
    } else {
        echo "<p class='status-message failed'>❌ Failed! Please check credentials or network.</p>";
    }

    // Back button
    echo "<div class='center'>
            <a href='index.php' class='back-btn'>← Back to Home</a>
          </div>";

    echo "</div>
    </body>
    </html>";

} else {
    echo "Error: Form not submitted.";
}
?>