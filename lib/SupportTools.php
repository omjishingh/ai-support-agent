<?php

declare(strict_types=1);

final class SupportTools
{
    private ?PDO $pdo;
    private array $config;

    public function __construct(?PDO $pdo, array $config)
    {
        $this->pdo = $pdo;
        $this->config = $config;
    }

    public static function definitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'lookup_user',
                    'description' => 'Find PlasticShark user by registered email or numeric user ID.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'email' => ['type' => 'string', 'description' => 'User email on PlasticShark'],
                            'user_id' => ['type' => 'integer', 'description' => 'Numeric user ID'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_deposits',
                    'description' => 'Get wallet deposit transactions for a user. Use for pending/completed deposit issues.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'user_id' => ['type' => 'integer'],
                            'status' => [
                                'type' => 'string',
                                'enum' => ['all', 'pending', 'completed', 'failed'],
                                'description' => 'Filter by status',
                            ],
                            'limit' => ['type' => 'integer', 'description' => 'Max rows, default 5'],
                        ],
                        'required' => ['user_id'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_wallet',
                    'description' => 'Get current wallet balance for a user.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'user_id' => ['type' => 'integer'],
                        ],
                        'required' => ['user_id'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_orders',
                    'description' => 'Get recent orders for a user.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'user_id' => ['type' => 'integer'],
                            'limit' => ['type' => 'integer'],
                        ],
                        'required' => ['user_id'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'escalate_to_telegram',
                    'description' => 'Escalate complex/unresolved case to admin via Telegram. Creates support topic + join link for user. Use when issue needs human admin.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'user_id' => ['type' => 'integer'],
                            'user_email' => ['type' => 'string'],
                            'issue_summary' => ['type' => 'string', 'description' => 'Short summary in English'],
                            'issue_details' => ['type' => 'string', 'description' => 'Full details from chat'],
                            'priority' => ['type' => 'string', 'enum' => ['normal', 'high', 'urgent']],
                        ],
                        'required' => ['issue_summary', 'issue_details'],
                    ],
                ],
            ],
        ];
    }

    public function run(string $name, array $args): array
    {
        if ($this->pdo === null) {
            return ['ok' => false, 'error' => 'Database not connected. Admin ko config.php me DB credentials set karne honge.'];
        }

        return match ($name) {
            'lookup_user' => $this->lookupUser($args),
            'check_deposits' => $this->checkDeposits($args),
            'check_wallet' => $this->checkWallet($args),
            'check_orders' => $this->checkOrders($args),
            'escalate_to_telegram' => $this->escalateToTelegram($args),
            default => ['ok' => false, 'error' => 'Unknown tool: ' . $name],
        };
    }

    private function lookupUser(array $args): array
    {
        $email = trim($args['email'] ?? '');
        $userId = (int) ($args['user_id'] ?? 0);

        if ($email === '' && $userId <= 0) {
            return ['ok' => false, 'error' => 'Email ya user_id chahiye'];
        }

        if ($userId > 0) {
            $stmt = $this->pdo->prepare('SELECT id, email, created_at FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT id, email, created_at FROM users WHERE email = :e LIMIT 1');
            $stmt->execute([':e' => $email]);
        }

        $user = $stmt->fetch();
        if (!$user) {
            return ['ok' => true, 'found' => false, 'message' => 'User nahi mila is email/ID se'];
        }

        return [
            'ok' => true,
            'found' => true,
            'user' => [
                'id' => (int) $user['id'],
                'email' => $user['email'],
                'member_since' => $user['created_at'],
            ],
        ];
    }

    private function checkDeposits(array $args): array
    {
        $userId = (int) ($args['user_id'] ?? 0);
        $status = strtolower($args['status'] ?? 'all');
        $limit = min(10, max(1, (int) ($args['limit'] ?? 5)));

        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'user_id required'];
        }

        $sql = "SELECT id, type, amount, currency, status, reference, created_at
                FROM wallet_txns WHERE user_id = :u AND type = 'credit'";
        $params = [':u' => $userId];

        if ($status !== 'all') {
            $sql .= ' AND status = :st';
            $params[':st'] = $status;
        }

        $sql .= ' ORDER BY id DESC LIMIT ' . $limit;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return ['ok' => true, 'deposits' => $stmt->fetchAll()];
    }

    private function checkWallet(array $args): array
    {
        $userId = (int) ($args['user_id'] ?? 0);
        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'user_id required'];
        }

        $stmt = $this->pdo->prepare('SELECT currency, balance FROM wallets WHERE user_id = :u');
        $stmt->execute([':u' => $userId]);

        return ['ok' => true, 'wallets' => $stmt->fetchAll()];
    }

    private function checkOrders(array $args): array
    {
        $userId = (int) ($args['user_id'] ?? 0);
        $limit = min(10, max(1, (int) ($args['limit'] ?? 5)));

        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'user_id required'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, status, total, currency, created_at FROM orders WHERE user_id = :u ORDER BY id DESC LIMIT ' . $limit
        );
        $stmt->execute([':u' => $userId]);

        return ['ok' => true, 'orders' => $stmt->fetchAll()];
    }

    private function escalateToTelegram(array $args): array
    {
        $telegram = new TelegramEscalation($this->config['telegram'] ?? []);
        return $telegram->escalate($args);
    }
}
