<?php
// ============================================================
// CarePlus AI chatbot settings
//
// HOW TO ADD YOUR FREE AI KEY (1 minute):
// 1. Go to https://console.groq.com and sign in (free).
// 2. Open "API Keys" -> "Create API Key" -> copy the key.
// 3. Paste it between the quotes on the 'api_key' line below:
//        'api_key' => 'gsk_your_key_here',
// 4. Save this file. The chatbot becomes a full AI assistant.
//
// No key? No problem: the chatbot still answers fees, timings,
// doctors and booking questions from the database + faq table.
//
// NEVER send your API key to anyone. Keep it only in this file.
// IMPORTANT: when you install a future CarePlus update zip, do
// NOT overwrite this file, or your key will be erased.
// ============================================================
return [
    'api_key'  => '',   // <-- PASTE YOUR KEY BETWEEN THE QUOTES
    'provider' => 'groq',
    'model'    => 'openai/gpt-oss-120b',
    'api_url'  => 'https://api.groq.com/openai/v1/chat/completions',
    // Using another OpenAI-compatible provider? Change 'api_url'
    // and 'model' above to that provider's values. Nothing else
    // needs to change.
];
