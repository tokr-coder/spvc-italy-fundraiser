<?php
declare(strict_types=1);

header('Content-Type: application/json');
$raw = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);
$user = $payload['messages'][1]['content'] ?? '';
$blob = is_string($user) ? $user : (string) json_encode($user);

if (str_contains($blob, 'UNPARSED_AI')) {
    echo json_encode([
        'choices' => [
            ['message' => ['content' => 'not-json']],
        ],
    ]);
    return;
}

$flagged = str_contains($blob, 'FLAG_ME');
echo json_encode([
    'choices' => [
        [
            'message' => [
                'content' => json_encode([
                    'flagged' => $flagged,
                    'categories' => $flagged ? ['test_flag'] : [],
                    'reason' => $flagged ? 'mock flag' : '',
                ]),
            ],
        ],
    ],
]);
