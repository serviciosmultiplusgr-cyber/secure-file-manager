<?php

namespace Tests\Unit;

use App\Policies\DocumentPolicy;
use PHPUnit\Framework\TestCase;

class DocumentPolicyTest extends TestCase
{
    public function test_roles_and_destinations(): void
    {
        foreach ([
            [1, [1], [], []], [2, [1, 2], [1], []],
            [3, [], [1, 2, 3], [1, 2, 3]], [99, [], [], []],
        ] as [$role, $own, $read, $delete]) {
            $p = new DocumentPolicy(10, $role, [5 => 'A']);
            self::assertSame($own, $p->ownRoles());
            self::assertSame($read, $p->sharedRoles(false));
            self::assertSame($delete, $p->sharedRoles(true));
            self::assertSame($role !== 99, $p->canUpload(5));
            self::assertFalse($p->canUpload(6));
            self::assertFalse($p->canUpload(null));
        }
        $admin = new DocumentPolicy(9, 4, []);
        self::assertTrue($admin->canUpload(null));
        self::assertFalse($admin->canUpload(5));
    }
}
