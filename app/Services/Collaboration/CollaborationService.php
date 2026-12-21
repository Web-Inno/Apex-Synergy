<?php

namespace App\Services\Collaboration;

use App\Models\Collaboration;
use App\Models\CollaborationParticipant;
use App\Models\CollaborationProposal;
use App\Models\FinancialTransaction;
use App\Services\Finance\FinancialLedgerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CollaborationService
{
    public function __construct(
        private readonly AgreementService $agreements,
        private readonly FinancialLedgerService $ledger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $actorId): Collaboration
    {
        return DB::transaction(function () use ($data, $actorId): Collaboration {
            $startsAt = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : null;
            $endsAt = isset($data['ends_at']) ? Carbon::parse($data['ends_at']) : null;

            if ($startsAt !== null && $endsAt !== null && $endsAt->lte($startsAt)) {
                throw new InvalidArgumentException('Collaboration end date must be after start date.');
            }

            $collaboration = Collaboration::create([
                'reference' => 'COL-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'title' => $data['title'],
                'collaboration_type' => $data['collaboration_type'],
                'description' => $data['description'] ?? null,
                'promotional_campaign_id' => $data['promotional_campaign_id'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'commission_rate_override' => $data['commission_rate_override'] ?? null,
                'fixed_fee' => round((float) ($data['fixed_fee'] ?? 0), 2),
                'revenue_share_pct' => $data['revenue_share_pct'] ?? null,
                'shared_budget' => round((float) ($data['shared_budget'] ?? 0), 2),
                'currency' => $data['currency'] ?? 'MMK',
                'status' => Collaboration::STATUS_DRAFT,
                'created_by' => $actorId,
            ]);

            foreach ($data['participants'] ?? [] as $participant) {
                CollaborationParticipant::create([
                    'collaboration_id' => $collaboration->id,
                    'participant_type' => $participant['participant_type'],
                    'restaurant_profile_id' => $participant['restaurant_profile_id'] ?? null,
                    'business_partner_id' => $participant['business_partner_id'] ?? null,
                    'role' => $participant['role'] ?? 'partner',
                    'invitation_status' => CollaborationParticipant::INVITATION_INVITED,
                    'invited_at' => now(),
                ]);
            }

            return $collaboration->load('participants');
        });
    }

    public function activate(Collaboration $collaboration, int $adminUserId): Collaboration
    {
        return DB::transaction(function () use ($collaboration, $adminUserId): Collaboration {
            $locked = Collaboration::query()
                ->with(['participants', 'agreement.currentVersion'])
                ->whereKey($collaboration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->agreements->hasAllRequiredAcceptances($locked)) {
                throw new InvalidArgumentException('Collaboration cannot be activated until all required participants accept the current agreement version.');
            }

            if ($locked->commission_rate_override !== null) {
                $this->assertNoOverlappingCommissionCollaboration($locked);
            }

            $locked->forceFill([
                'status' => Collaboration::STATUS_ACTIVE,
                'approved_by' => $adminUserId,
                'approved_at' => now(),
            ])->save();

            if ((float) $locked->fixed_fee > 0) {
                $amount = round((float) $locked->fixed_fee, 2);
                $this->ledger->record([
                    'transaction_type' => FinancialTransaction::TYPE_PARTNERSHIP_FEE,
                    'amount' => $amount,
                    'reference' => 'PFEE-'.$locked->reference,
                    'idempotency_key' => 'collaboration:'.$locked->id.':fixed_fee',
                    'source_type' => Collaboration::class,
                    'source_id' => $locked->id,
                    'description' => 'Partnership fee for '.$locked->title,
                    'created_by' => $adminUserId,
                ], [
                    ['account_code' => '1010', 'account_name' => 'Platform Clearing', 'debit' => $amount, 'memo' => 'Partnership fee '.$locked->reference],
                    ['account_code' => '4050', 'account_name' => 'Partnership Revenue', 'credit' => $amount, 'memo' => 'Partnership revenue '.$locked->reference],
                ]);
            }

            return $locked->refresh()->load(['participants', 'agreement.currentVersion']);
        });
    }

    public function reviewProposal(
        CollaborationProposal $proposal,
        string $status,
        int $adminUserId,
        ?string $notes = null
    ): CollaborationProposal {
        return DB::transaction(function () use ($proposal, $status, $adminUserId, $notes): CollaborationProposal {
            $locked = CollaborationProposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            $locked->forceFill([
                'status' => $status,
                'reviewed_by' => $adminUserId,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ])->save();

            if ($status === CollaborationProposal::STATUS_APPROVED && $locked->collaboration_id === null) {
                $collab = $this->create([
                    'title' => $locked->title,
                    'collaboration_type' => $locked->collaboration_type,
                    'description' => $locked->description,
                    'promotional_campaign_id' => $locked->promotional_campaign_id,
                    'starts_at' => $locked->proposed_starts_at,
                    'ends_at' => $locked->proposed_ends_at,
                    'shared_budget' => $locked->proposed_budget,
                    'participants' => [
                        [
                            'participant_type' => 'restaurant',
                            'restaurant_profile_id' => $locked->restaurant_profile_id,
                            'role' => 'proposer',
                        ],
                    ],
                ], $adminUserId);

                $locked->forceFill(['collaboration_id' => $collab->id])->save();
            }

            return $locked->refresh()->load('collaboration');
        });
    }

    private function assertNoOverlappingCommissionCollaboration(Collaboration $collaboration): void
    {
        $restaurantIds = $collaboration->participants
            ->where('participant_type', 'restaurant')
            ->pluck('restaurant_profile_id')
            ->filter()
            ->values()
            ->all();

        if ($restaurantIds === []) {
            return;
        }

        $conflict = Collaboration::query()
            ->whereKeyNot($collaboration->id)
            ->where('status', Collaboration::STATUS_ACTIVE)
            ->whereNotNull('commission_rate_override')
            ->whereHas('participants', fn ($q) => $q->whereIn('restaurant_profile_id', $restaurantIds))
            ->when($collaboration->starts_at !== null && $collaboration->ends_at !== null, function ($q) use ($collaboration) {
                $q->where(function ($inner) use ($collaboration) {
                    $inner->whereNull('starts_at')->orWhere('starts_at', '<=', $collaboration->ends_at);
                })->where(function ($inner) use ($collaboration) {
                    $inner->whereNull('ends_at')->orWhere('ends_at', '>=', $collaboration->starts_at);
                });
            })
            ->exists();

        if ($conflict) {
            throw new InvalidArgumentException('An overlapping active collaboration with a commission override already exists for a participating restaurant.');
        }
    }
}
