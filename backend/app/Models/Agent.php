<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'hostname',
        'ip_address',
        'platform',
        'distro',
        'distro_version',
        'distro_family',
        'package_manager',
        'kernel_version',
        'init_system',
        'container',
        'architecture',
        'metadata',
        'last_seen_at',
        'status',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_seen_at' => 'datetime',
    ];

    /**
     * Machine names that mean the same architecture to an operator.
     */
    public const ARCHITECTURE_ALIASES = [
        'x86_64' => ['x86_64', 'amd64', 'x64', 'x86-64'],
        'aarch64' => ['aarch64', 'arm64', 'armv8', 'armv8l'],
        'i686' => ['i386', 'i486', 'i586', 'i686', 'x86'],
        'armv7l' => ['armv7l', 'armv7', 'armhf'],
        'ppc64le' => ['ppc64le', 'ppc64el'],
        'riscv64' => ['riscv64'],
        's390x' => ['s390x'],
    ];

    /**
     * Every spelling of an architecture, so amd64 matches x86_64 and back.
     */
    public static function architectureAliases(string $architecture): array
    {
        $architecture = strtolower(trim($architecture));

        if ($architecture === '') {
            return [];
        }

        foreach (self::ARCHITECTURE_ALIASES as $aliases) {
            if (in_array($architecture, $aliases, true)) {
                return $aliases;
            }
        }

        return [$architecture];
    }

    /**
     * Store one canonical spelling (x86_64 instead of AMD64, ...).
     */
    public static function canonicalArchitecture(string $architecture): string
    {
        $architecture = strtolower(trim($architecture));

        foreach (self::ARCHITECTURE_ALIASES as $canonical => $aliases) {
            if (in_array($architecture, $aliases, true)) {
                return $canonical;
            }
        }

        return $architecture;
    }

    public function commands()
    {
        return $this->hasMany(Command::class);
    }

    public function tags()
    {
        return $this->hasMany(AgentTag::class);
    }
}
