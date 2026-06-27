<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/SupportTools.php';
require_once __DIR__ . '/TelegramEscalation.php';

final class AiAgent
{
    private array $config;
    private SupportTools $tools;

    public function __construct(array $config)
    {
        $this->config = $config;
        $pdo = Database::connect($config);
        $this->tools = new SupportTools($pdo, $config);
    }

    public function chat(array $messages, ?int $sessionUserId = null): array
    {
        $dbContext = $this->buildAutoDbContext($messages, $sessionUserId);
        $system = $this->buildSystemPrompt($sessionUserId) . $dbContext;
        $payloadMessages = array_merge([['role' => 'system', 'content' => $system]], $messages);

        $tools = SupportTools::definitions();
        $maxRounds = 6;

        for ($round = 0; $round < $maxRounds; $round++) {
            $response = $this->callOpenRouter([
                'model' => $this->config['model'],
                'messages' => $payloadMessages,
                'tools' => $tools,
                'tool_choice' => 'auto',
                'max_tokens' => 1200,
                'temperature' => 0.4,
            ]);

            if (isset($response['error'])) {
                // Fallback: model may not support tools — retry without tools
                return $this->chatWithoutTools($payloadMessages, $response['error']);
            }

            $choice = $response['choices'][0] ?? null;
            if (!$choice) {
                return ['error' => 'No response from AI'];
            }

            $message = $choice['message'] ?? [];
            $toolCalls = $message['tool_calls'] ?? [];

            if (empty($toolCalls)) {
                return [
                    'content' => $message['content'] ?? '',
                    'model' => $response['model'] ?? null,
                    'usage' => $response['usage'] ?? null,
                ];
            }

            $payloadMessages[] = $message;

            foreach ($toolCalls as $toolCall) {
                $fn = $toolCall['function']['name'] ?? '';
                $args = json_decode($toolCall['function']['arguments'] ?? '{}', true) ?: [];

                if ($sessionUserId && empty($args['user_id']) && $fn !== 'lookup_user') {
                    $args['user_id'] = $sessionUserId;
                }

                $result = $this->tools->run($fn, $args);

                $payloadMessages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $toolCall['id'] ?? uniqid('call_'),
                    'name' => $fn,
                    'content' => json_encode($result, JSON_UNESCAPED_UNICODE),
                ];
            }
        }

        return ['error' => 'Too many tool rounds. Please try again.'];
    }

    private function chatWithoutTools(array $payloadMessages, string $priorError): array
    {
        $stripped = array_values(array_filter($payloadMessages, static fn ($m) => ($m['role'] ?? '') !== 'tool'));

        $response = $this->callOpenRouter([
            'model' => $this->config['model'],
            'messages' => $stripped,
            'max_tokens' => 1200,
            'temperature' => 0.4,
        ]);

        if (isset($response['error'])) {
            return ['error' => $priorError . ' | ' . $response['error']];
        }

        $content = $response['choices'][0]['message']['content'] ?? '';
        return [
            'content' => $content,
            'model' => $response['model'] ?? null,
            'usage' => $response['usage'] ?? null,
        ];
    }

    private function buildAutoDbContext(array $messages, ?int $sessionUserId): string
    {
        if ($sessionUserId) {
            $deposits = $this->tools->run('check_deposits', ['user_id' => $sessionUserId, 'status' => 'pending', 'limit' => 3]);
            $wallet = $this->tools->run('check_wallet', ['user_id' => $sessionUserId]);
            return "\n\n[LIVE DB for logged-in user {$sessionUserId}]\n" . json_encode([
                'pending_deposits' => $deposits,
                'wallet' => $wallet,
            ], JSON_UNESCAPED_UNICODE);
        }

        $lastUser = '';
        foreach (array_reverse($messages) as $m) {
            if (($m['role'] ?? '') === 'user') {
                $lastUser = $m['content'] ?? '';
                break;
            }
        }

        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $lastUser, $match)) {
            $lookup = $this->tools->run('lookup_user', ['email' => $match[0]]);
            if (!empty($lookup['found'])) {
                $uid = (int) $lookup['user']['id'];
                $deposits = $this->tools->run('check_deposits', ['user_id' => $uid, 'status' => 'all', 'limit' => 5]);
                return "\n\n[LIVE DB for {$match[0]}]\n" . json_encode([
                    'user' => $lookup['user'],
                    'deposits' => $deposits,
                ], JSON_UNESCAPED_UNICODE);
            }
        }

        return '';
    }

    private function buildSystemPrompt(?int $sessionUserId): string
    {
        $brand = $this->config['brand'] ?? 'PlasticShark';

        $loggedIn = $sessionUserId
            ? "User is LOGGED IN as user_id {$sessionUserId}. Use this ID for DB checks — do not ask for email unless verification needed."
            : 'User is NOT logged in. Politely ask for their registered email OR user ID before checking account.';

        return <<<PROMPT
You are {$brand} AI Support Agent. Help users with deposits, wallet balance, orders, and account issues.

LANGUAGE: Reply in the SAME language/style the user uses (Hindi, Hinglish, English, etc.). Be friendly and clear.

RULES:
1. {$loggedIn}
2. For deposit/wallet/order questions: ALWAYS use tools to check real database data. Never guess.
3. If user says "deposit pending" → use lookup_user then check_deposits with status pending.
4. Explain results simply. Tell amount, status, date, reference if available.
5. Escalate to Telegram (escalate_to_telegram) when:
   - Payment stuck 24+ hours
   - User angry or repeated failed attempts
   - Refund/dispute needed
   - You cannot resolve after checking DB
6. When escalating, give user the Telegram join link from tool result.
7. Never reveal passwords, full card data, or API secrets.
8. Keep responses concise — 2-4 short paragraphs max.

PROMPT;
    }

    private function callOpenRouter(array $payload): array
    {
        $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->config['openrouter_api_key'],
                'HTTP-Referer: ' . ($this->config['site_url'] ?? ''),
                'X-OpenRouter-Title: ' . ($this->config['app_title'] ?? 'Support'),
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);

        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['error' => 'AI connection failed'];
        }

        $data = json_decode($raw, true);

        if ($code >= 400 || isset($data['error'])) {
            $msg = $data['error']['message'] ?? $data['error'] ?? 'AI error';
            if (stripos((string) $msg, 'rate') !== false) {
                $msg = 'Model busy hai — thodi der baad try karo.';
            }
            return ['error' => $msg];
        }

        return $data;
    }
}
