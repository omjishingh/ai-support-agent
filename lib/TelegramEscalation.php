<?php

declare(strict_types=1);

final class TelegramEscalation
{
    private array $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    public function escalate(array $args): array
    {
        $token = $this->cfg['bot_token'] ?? '';
        $groupId = $this->cfg['support_group_id'] ?? '';
        $adminId = $this->cfg['admin_chat_id'] ?? '';

        if ($token === '' || str_contains($groupId, 'XXXX')) {
            return [
                'ok' => false,
                'error' => 'Telegram not configured. config.php me support_group_id set karo.',
            ];
        }

        $userId = (int) ($args['user_id'] ?? 0);
        $email = trim($args['user_email'] ?? '');
        $summary = trim($args['issue_summary'] ?? 'Support case');
        $details = trim($args['issue_details'] ?? '');
        $priority = strtoupper($args['priority'] ?? 'normal');

        $caseId = 'PS-' . date('ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        $topicName = substr("{$caseId} {$summary}", 0, 128);

        $adminText = $this->buildAdminMessage($caseId, $userId, $email, $priority, $summary, $details);

        // Forum topic in support supergroup (Topics must be ON)
        $topic = $this->api('createForumTopic', [
            'chat_id' => $groupId,
            'name' => $topicName,
            'icon_color' => $priority === 'URGENT' ? 0xFF0000 : 0x6FB9F0,
        ]);

        $threadId = $topic['result']['message_thread_id'] ?? null;

        if ($threadId) {
            $this->api('sendMessage', [
                'chat_id' => $groupId,
                'message_thread_id' => $threadId,
                'text' => $adminText,
                'parse_mode' => 'HTML',
            ]);
        } else {
            $this->api('sendMessage', [
                'chat_id' => $groupId,
                'text' => $adminText,
                'parse_mode' => 'HTML',
            ]);
        }

        // Invite link for user to join support group
        $invite = $this->api('createChatInviteLink', [
            'chat_id' => $groupId,
            'name' => $caseId,
            'member_limit' => 1,
            'creates_join_request' => false,
        ]);

        $inviteLink = $invite['result']['invite_link'] ?? null;

        if ($adminId !== '') {
            $this->api('sendMessage', [
                'chat_id' => $adminId,
                'text' => "🚨 New escalated case <b>{$caseId}</b>\nPriority: {$priority}\nUser: " . ($email ?: "ID {$userId}"),
                'parse_mode' => 'HTML',
            ]);
        }

        $this->logCase($caseId, $userId, $email, $summary, $inviteLink);

        return [
            'ok' => true,
            'case_id' => $caseId,
            'telegram_topic' => $topicName,
            'user_join_link' => $inviteLink,
            'message' => $inviteLink
                ? "Case {$caseId} admin team ko bhej diya. User ko yeh link do: {$inviteLink}"
                : "Case {$caseId} admin group me post ho gaya. Invite link manually share karo.",
        ];
    }

    private function buildAdminMessage(
        string $caseId,
        int $userId,
        string $email,
        string $priority,
        string $summary,
        string $details
    ): string {
        $lines = [
            "<b>🦈 PlasticShark Escalation</b>",
            "<b>Case:</b> {$caseId}",
            "<b>Priority:</b> {$priority}",
            "<b>User ID:</b> " . ($userId > 0 ? (string) $userId : 'Unknown'),
            "<b>Email:</b> " . ($email !== '' ? htmlspecialchars($email) : 'Not provided'),
            "<b>Summary:</b> " . htmlspecialchars($summary),
            "",
            "<b>Details:</b>",
            htmlspecialchars($details),
            "",
            "<i>Reply in this topic. User has been given join link.</i>",
        ];

        return implode("\n", $lines);
    }

    private function api(string $method, array $params): array
    {
        $token = $this->cfg['bot_token'] ?? '';
        $url = "https://api.telegram.org/bot{$token}/{$method}";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($params),
            CURLOPT_TIMEOUT => 30,
        ]);

        $raw = curl_exec($ch);
        curl_close($ch);

        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : ['ok' => false];
    }

    private function logCase(string $caseId, int $userId, string $email, string $summary, ?string $link): void
    {
        $dir = __DIR__ . '/../data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $row = [
            'case_id' => $caseId,
            'user_id' => $userId,
            'email' => $email,
            'summary' => $summary,
            'invite_link' => $link,
            'created_at' => date('c'),
        ];

        @file_put_contents($dir . '/cases.jsonl', json_encode($row) . PHP_EOL, FILE_APPEND);
    }
}
