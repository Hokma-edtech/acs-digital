<?php

namespace Tests\Feature;

use App\Domain\Audit\AuditLogger;
use App\Domain\Shared\ImmutableRecordException;
use App\Domain\Shared\SequenceGenerator;
use App\Models\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesActors;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    public function test_chain_is_valid_then_detects_tampering(): void
    {
        $this->seedReferences();
        $user = $this->actor('commercial');
        $this->customerFor($user);
        $this->customerFor($user);

        $audit = app(AuditLogger::class);
        $this->assertGreaterThanOrEqual(4, AuditEvent::count());
        $this->assertNull($audit->verify());

        $target = AuditEvent::orderBy('id')->skip(1)->first();
        DB::table('audit_events')->where('id', $target->id)->update(['reason' => 'altéré']);

        $this->assertSame($target->id, $audit->verify());
    }

    public function test_audit_events_cannot_be_modified_or_deleted_through_the_app(): void
    {
        $event = app(AuditLogger::class)->record('test.event');

        try {
            $event->update(['action' => 'autre']);
            $this->fail('Modification acceptée');
        } catch (ImmutableRecordException) {
        }

        $this->expectException(ImmutableRecordException::class);
        $event->delete();
    }

    public function test_sequence_format(): void
    {
        $seq = app(SequenceGenerator::class);
        $refs = DB::transaction(fn () => [$seq->next('order'), $seq->next('order'), $seq->next('customer')]);

        $year = now()->format('Y');
        $this->assertSame(["ACS-ORD-$year-000001", "ACS-ORD-$year-000002", 'ACS-CLI-000001'], $refs);
    }
}
