<?php

namespace App\Support;

class DefectSwitch
{
    public function active(string $key): bool
    {
        if (! in_array($this->environment(), ['local', 'lab', 'testing'], true)) {
            return false;
        }

        return (bool) ($this->defects()[$key] ?? false);
    }

    public function isPracticeBuild(): bool
    {
        return $this->pack() !== 'reference'
            && in_array(true, $this->defects(), true);
    }

    private function environment(): string
    {
        if ($this->laravelIsReady()) {
            return (string) app()->environment();
        }

        return (string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production');
    }

    private function pack(): string
    {
        $pack = $this->laravelIsReady()
            ? (string) config('lab.pack', 'reference')
            : (string) ($_ENV['LAB_DEFECT_PACK'] ?? getenv('LAB_DEFECT_PACK') ?: 'reference');

        return preg_match('/^[a-z0-9_-]+$/', $pack) ? $pack : 'reference';
    }

    /** @return array<string, bool> */
    private function defects(): array
    {
        if ($this->laravelIsReady()) {
            return (array) config('lab.defects', []);
        }

        $pack = $this->pack();
        $packFile = dirname(__DIR__, 2)."/instructor-private/defect-packs/{$pack}.php";

        return $pack !== 'reference' && is_file($packFile)
            ? (array) require $packFile
            : [];
    }

    private function laravelIsReady(): bool
    {
        return function_exists('app') && app()->bound('config');
    }
}
