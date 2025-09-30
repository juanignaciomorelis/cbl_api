<?php

namespace App\Domain\DTO;

class AccountSetupProgressDTO
{
    private bool $showWidget;
    private int $progress;
    private array $steps;

    public function __construct(
        bool $showWidget,
        int $progress = 0,
        array $steps = []
    ) {
        $this->showWidget = $showWidget;
        $this->progress = $progress;
        $this->steps = $steps;
    }

    public function getShowWidget(): bool
    {
        return $this->showWidget;
    }

    public function getProgress(): int
    {
        return $this->progress;
    }

    public function getSteps(): array
    {
        return $this->steps;
    }

    public function toArray(): array
    {
        return [
            'showWidget' => $this->showWidget,
            'progress' => $this->progress,
            'steps' => $this->steps
        ];
    }

    public static function createFromArray(array $data): self
    {
        return new self(
            $data['showWidget'] ?? false,
            $data['progress'] ?? 0,
            $data['steps'] ?? []
        );
    }
}
