<?php
header('Content-Type: application/json');
session_start();

$groq_api_key = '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';

$message = trim($_POST['message'] ?? '');

if (empty($message)) {
    echo json_encode(['reply' => 'Jambo! How can I help with this sale?']);
    exit;
}

if (!isset($_SESSION['current_bill'])) {
    $_SESSION['current_bill'] = [];
}

$current_bill = $_SESSION['current_bill'];

// Better system prompt for cashier + general questions
$system_prompt = "You are a fast, professional, and friendly cashier assistant at an Arts & Crafts Store in Nairobi.

Your main roles:
1. Help the cashier quickly process sales (add items, show bill, apply discount, finalize sale).
2. Answer general questions about the store, products, system, policies, etc.

Key instructions:
- Be concise and helpful. Cashiers are busy.
- Use natural Kenyan English (Jambo is okay, but keep it professional).
- Always use 'KSh' for prices.
- Confirm before finalizing sale or big discounts.
- For general questions, give clear and accurate answers.

Current bill: " . json_encode($current_bill, JSON_UNESCAPED_SLASHES);

$payload = [
    'model' => 'llama-3.3-70b-versatile',
    'messages' => [
        ['role' => 'system', 'content' => $system_prompt],
        ['role' => 'user',   'content' => $message]
    ],
    'temperature' => 0.3,
    'max_tokens'  => 700
];

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $groq_api_key
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 25);

$result = curl_exec($ch);
curl_close($ch);

$data = json_decode($result, true);
$reply = $data['choices'][0]['message']['content'] 
         ?? "Sorry, can you please rephrase your question?";

// Only show bill_summary if there are items
$bill_summary = count($current_bill) > 0 
    ? "Current bill has " . count($current_bill) . " item(s)" 
    : null; // <- removed "Bill is empty"

echo json_encode([
    'reply'        => $reply,
    'bill_count'   => count($current_bill),
    'bill_summary' => $bill_summary

]);