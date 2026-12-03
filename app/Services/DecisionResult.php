<?php

namespace App\Services;

class DecisionResult
{
    public string $decision;    // 'ALLOW' or 'BLOCK'
    public string $reasonCode;  // 'OK', 'OVERRIDE', 'FEE_BALANCE', 'ENROLMENT_INACTIVE', 'HOLD'
    public string $message;
    public array $metadata;

    public function __construct(string $decision, string $reasonCode, string $message = '', array $metadata = [])
    {
        $this->decision = $decision;
        $this->reasonCode = $reasonCode;
        $this->message = $message;
        $this->metadata = $metadata;
    }

    public function isAllowed(): bool
    {
        return $this->decision === 'ALLOW';
    }

    public function isBlocked(): bool
    {
        return $this->decision === 'BLOCK';
    }

    public function toArray(): array
    {
        return [
            'decision' => $this->decision,
            'reason_code' => $this->reasonCode,
            'message' => $this->message,
            'metadata' => $this->metadata,
        ];
    }
}
