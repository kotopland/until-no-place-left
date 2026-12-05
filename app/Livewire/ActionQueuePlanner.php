<?php

namespace App\Livewire;

use App\Enums\MinistryActionType;
use App\Enums\NpcNeedState;
use App\Enums\QueuedActionStatus;
use App\Enums\ReceptivityStatus;
use App\Models\Church;
use App\Models\GameSession;
use App\Models\MovementCelebration;
use App\Models\Npc;
use App\Models\QueuedMonthlyAction;
use App\Models\User;
use App\Models\Ward;
use App\Services\AiColaborerService;
use App\Services\FourFieldsEngine;
use App\Services\NagoyaMiniMapService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read ?QueuedMonthlyAction $activeWorkerRhythm
 * @property-read bool $isCurrentDayBlocked
 * @property-read bool $isCurrentWeekBlocked
 */
class ActionQueuePlanner extends Component
{
    #[Url(as: 'view')]
    public string $hqSubView = 'planner'; // 'planner' or 'rhythms'

    public ?int $selectedWardId = null;

    public ?int $selectedNpcId = null;

    public ?string $selectedActionType = null;

    public ?string $selectedAction {
        get => $this->selectedActionType;
        set(?string $value) {
            $this->selectedActionType = $value;
        }
    }

    public ?string $infoActionType = null;

    public bool $showActionInfoModal = false;

    public bool $showWeeklyDevelopmentsModal = false;

    public bool $hideWelcomeGuide = false;

    public string $notes = '';

    public bool $filterEligibleOnly = false;

    public int $mobileStep = 2;

    public ?User $player = null;

    public ?GameSession $session = null;

    /** @var array<string, string> */
    protected $listeners = [
        'day-advanced' => 'refreshPlayerState',
        'week-advanced' => 'refreshPlayerState',
        'action-queued' => '$refresh',
        'home-ward-selected' => 'onHomeWardSelected',
        'set-hq-subview' => 'setHqSubView',
    ];

    #[On('set-hq-subview')]
    public function setHqSubView(string $view): void
    {
        $this->hqSubView = in_array($view, ['planner', 'rhythms'], true) ? $view : 'planner';
    }

    public function boot(): void
    {
        $this->player = auth()->user() ?? $this->player ?? User::first();
        $this->player?->refresh();
        $this->player?->loadMissing('homeWard');
        $this->session = $this->player->currentGameSession ?? $this->session ?? GameSession::first();
        $this->session?->refresh();
    }

    public function mount(): void
    {
        $this->boot();

        $isLanguageCommitted = (bool) ($this->player?->committed_to_language_training);
        $this->hideWelcomeGuide = $isLanguageCommitted || (bool) ($this->player?->hide_welcome_guide ?? session('hide_welcome_guide', false));

        // Mark player active (online)
        $this->player?->touchActive();

        // Default viewing selection to player's home ward, or Naka-ku (without auto-assigning residence)
        $defaultWard = $this->player->homeWard ?? Ward::where('slug', 'naka-ku')->first() ?? Ward::first();
        $this->selectedWardId = $defaultWard?->id;
    }

    public function refreshPlayerState(): void
    {
        $this->boot();
        $this->selectedActionType = null;
        $isLanguageCommitted = (bool) ($this->player?->committed_to_language_training);
        $this->hideWelcomeGuide = $isLanguageCommitted || (bool) ($this->player?->hide_welcome_guide ?? session('hide_welcome_guide', false));
    }

    public function toggleWelcomeGuide(): void
    {
        $this->hideWelcomeGuide = ! $this->hideWelcomeGuide;

        if ($this->player) {
            $this->player->update(['hide_welcome_guide' => $this->hideWelcomeGuide]);
        }
        session()->put('hide_welcome_guide', $this->hideWelcomeGuide);
    }

    public function dismissWelcomeGuide(): void
    {
        $this->hideWelcomeGuide = true;

        if ($this->player) {
            $this->player->update(['hide_welcome_guide' => true]);
        }
        session()->put('hide_welcome_guide', true);
    }

    public function openWeeklyDevelopmentsModal(): void
    {
        $this->showWeeklyDevelopmentsModal = true;
    }

    public function closeWeeklyDevelopmentsModal(): void
    {
        $this->showWeeklyDevelopmentsModal = false;
    }

    /**
     * Accept an active No Place Left training invite (Level 1, 2, or 3), deducting AP and unlocking its actions.
     */
    public function acceptTrainingInvite(int $level): void
    {
        $this->boot();

        if (! $this->player) {
            return;
        }

        if (! $this->player->isEligibleForTrainingInvite($level)) {
            $this->dispatch('notify', [
                'type' => 'warning',
                'message' => 'You are not currently eligible for this training invite.',
            ]);

            return;
        }

        $details = User::trainingInviteDetails($level);
        $apCost = $details['ap_cost'];

        if ($this->player->action_points < $apCost) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "Insufficient Action Points! Attending {$details['title']} requires {$apCost} AP (you have {$this->player->action_points} AP).",
            ]);

            return;
        }

        $this->player->decrement('action_points', $apCost);
        $this->player->training_level = $level;

        if ($level === 1) {
            $this->player->level_1_completed_month = $this->player->current_game_month;
        } elseif ($level === 2) {
            $this->player->level_2_completed_month = $this->player->current_game_month;
        } elseif ($level === 3) {
            $this->player->level_3_completed_month = $this->player->current_game_month;
        }

        $this->player->save();
        $this->player->refresh();

        $this->dispatch('day-advanced');
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => "🎓 Completed Level {$level}: {$details['title']} (-{$apCost} AP)! New No Place Left actions are now unlocked.",
        ]);
    }

    public function onHomeWardSelected(int $wardId): void
    {
        $this->refreshPlayerState();
        $this->selectedWardId = $wardId;
    }

    public function moveToWard(int $wardId): void
    {
        if (! $this->player) {
            return;
        }

        $ward = Ward::find($wardId);
        if (! $ward) {
            return;
        }

        $previousWard = $this->player->homeWard;
        $this->player->update(['home_ward_id' => $ward->id]);
        $this->player->refresh();

        $fromText = $previousWard ? "from {$previousWard->name} " : '';
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => "🏡 Relocated your residence {$fromText}to {$ward->name}! You are now an embedded neighbor here (+25% relational trust bonus and zero transit friction).",
        ]);
        $this->selectedWardId = $ward->id;
    }

    public function conductJointPrayerWalk(int $coLaborerId): void
    {
        if (! $this->player || ! $this->selectedWardId) {
            return;
        }

        $ward = Ward::find($this->selectedWardId);
        $coLaborer = User::find($coLaborerId);

        if (! $ward || ! $coLaborer) {
            return;
        }

        $commuteApCost = $this->player->commuteApCostForWard($ward);
        $requiredAp = 2 + $commuteApCost;

        if ($this->player->action_points < $requiredAp) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "Not enough Action Points. Joint Prayer Walk in {$ward->name} requires {$requiredAp} AP (2 base + {$commuteApCost} commute). You have {$this->player->action_points} AP.",
            ]);

            return;
        }

        $aiService = app(AiColaborerService::class);
        $walkStatus = $aiService->getJointPrayerWalkStatus($this->player);

        if (! $walkStatus['allowed']) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "👣 {$walkStatus['reason']}",
            ]);

            return;
        }

        $this->player->decrement('action_points', $requiredAp);

        $aiService = app(AiColaborerService::class);
        $outcome = $aiService->conductJointPrayerWalk($this->player, $coLaborer, $ward);

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => "🤝 Joint MAWL Prayer Walk with {$coLaborer->name} completed! Earned +15 Co-op Synergy Points. {$outcome->narrativeOutcome}",
        ]);

        $this->player->refresh();
        $this->dispatch('action-queued');
    }

    public function conductIronOnIron(int $coLaborerId): void
    {
        if (! $this->player) {
            return;
        }

        $coLaborer = User::find($coLaborerId);
        if (! $coLaborer) {
            return;
        }

        $aiService = app(AiColaborerService::class);
        $status = $aiService->getIronOnIronStatus($this->player, $coLaborer);

        if (! $status['allowed']) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "⚔️ {$status['reason']}",
            ]);

            return;
        }

        $result = $aiService->conductIronOnIron($this->player, $coLaborer);

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => "⚔️ Iron-on-Iron with {$coLaborer->name}: +{$result['bonus_ap']} AP, +{$result['coop_points']} Co-op Points! {$result['coaching_tip']}",
        ]);

        $this->player->refresh();
        $this->dispatch('action-queued');
    }

    public function setMobileStep(int $step): void
    {
        $this->mobileStep = max(1, min(3, $step));
    }

    public function openActionInfoModal(?string $type = null): void
    {
        $this->infoActionType = $type ?? $this->selectedActionType;
        $this->showActionInfoModal = true;
    }

    public function closeActionInfoModal(): void
    {
        $this->showActionInfoModal = false;
        $this->infoActionType = null;
    }

    public function selectActionFromModal(string $type): void
    {
        $this->selectedActionType = $type;
        $this->showActionInfoModal = false;
        $this->infoActionType = null;
        $this->dispatch('scroll-to-queue-box');
    }

    public function touchHeartbeat(): void
    {
        try {
            $this->player?->touchActive();
        } catch (\Throwable $e) {
            // Heartbeat touch is non-essential; avoid failing request if another process holds user lock
            report($e);
        }
    }

    public function selectWard(int $wardId): void
    {
        $this->selectedWardId = $wardId;
        $this->selectedNpcId = null;
        $this->selectedActionType = null;
        $this->mobileStep = 2;
    }

    public function toggleFilterEligibleOnly(): void
    {
        $this->filterEligibleOnly = ! $this->filterEligibleOnly;
    }

    public function selectNpc(int $npcId): void
    {
        $this->selectedNpcId = $npcId;
        $this->selectedActionType = null;
        $this->mobileStep = 3;
    }

    public function selectWardPlatformAction(?string $actionType = null): void
    {
        $this->selectedNpcId = null;
        if ($actionType) {
            $this->selectedActionType = $actionType;
        } else {
            $this->selectedActionType = MinistryActionType::PrayerWalk->value;
        }
        $this->mobileStep = 3;
    }

    public function getActiveWorkerRhythmProperty(): ?QueuedMonthlyAction
    {
        if (! $this->player) {
            return null;
        }

        $currentWeek = $this->player->current_game_week ?: 1;
        $currentDay = $this->player->current_game_day ?: 1;

        return QueuedMonthlyAction::where('user_id', $this->player->id)
            ->where('game_month', $this->player->current_game_month)
            ->where(function ($q) use ($currentWeek, $currentDay) {
                $q->where('game_week', $currentWeek)
                    ->orWhere('game_day', $currentDay);
            })
            ->where('status', QueuedActionStatus::Pending)
            ->whereIn('action_type', [
                MinistryActionType::FastingRetreat,
                MinistryActionType::MidLevelConference,
            ])
            ->first();
    }

    public function getIsCurrentDayBlockedProperty(): bool
    {
        return $this->activeWorkerRhythm !== null;
    }

    public function getIsCurrentWeekBlockedProperty(): bool
    {
        return $this->activeWorkerRhythm !== null;
    }

    public function queueAction(): void
    {
        if (! $this->player || ! $this->session) {
            $this->refreshPlayerState();
        }

        if (! $this->player || ! $this->session) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Unable to queue action: Player profile or game session not initialized.',
            ]);

            return;
        }

        if ($this->player->is_burned_out) {
            $monthsLeft = $this->player->burnoutMonthsRemaining($this->player->current_game_month);
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "🚨 BURNOUT LEAVE: You collapsed from severe ministry overwork without rest. You are on mandatory medical leave for {$monthsLeft} more month(s) (until Month {$this->player->burned_out_until_game_month}). Advance months to complete your sabbatical recovery.",
            ]);

            return;
        }

        if ($this->player->hasCompletedMonth) {
            $this->dispatch('notify', [
                'type' => 'info',
                'message' => "Month {$this->player->current_game_month} has completed all 4 weeks! The server will automatically resolve and advance to Month ".($this->player->current_game_month + 1).' tonight at midnight.',
            ]);

            return;
        }

        if ($this->player->hasReachedDailyPlayLimit) {
            $this->dispatch('notify', [
                'type' => 'warning',
                'message' => 'Daily play limit reached: You have completed all 4 game weeks for today. The new month will begin tonight at midnight!',
            ]);

            return;
        }

        if ($this->isCurrentDayBlocked) {
            $rhythm = $this->activeWorkerRhythm;
            $this->dispatch('notify', [
                'type' => 'warning',
                'message' => "Time Blocked: You are participating in {$rhythm?->actionTitle} in Week {$this->player->current_game_week}. All other field actions are blocked during this activity.",
            ]);

            return;
        }

        if (! $this->selectedActionType) {
            $this->dispatch('notify', [
                'type' => 'warning',
                'message' => 'Please select an action to schedule.',
            ]);

            return;
        }

        $actionEnum = MinistryActionType::tryFrom($this->selectedActionType);
        if (! $actionEnum) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Invalid action type selected.',
            ]);

            return;
        }

        if (! $actionEnum->isUnlockedFor($this->player)) {
            $lockReason = $actionEnum->trainingLockReason($this->player) ?? 'Requires additional training.';
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "Training Required: {$lockReason}",
            ]);

            return;
        }

        $baseApCost = $actionEnum->apCost();
        $targetWard = Ward::find($this->selectedWardId);
        $commuteApCost = $this->player->commuteApCostForWard($targetWard);
        $totalApCost = $baseApCost + $commuteApCost;

        // Refresh player state
        $this->player->refresh();

        if ($this->player->action_points < $totalApCost) {
            $commuteDetail = $commuteApCost > 0
                ? " ({$baseApCost} AP base + {$commuteApCost} AP transit commute from {$this->player->homeWard?->name})"
                : '';
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "Insufficient Action Points! You have {$this->player->action_points} AP, but {$actionEnum->label()} requires {$totalApCost} AP{$commuteDetail}.",
            ]);

            return;
        }

        $targetNpc = $this->selectedNpcId ? Npc::find($this->selectedNpcId) : null;

        if ($actionEnum->requiresTargetNpc() && ! $targetNpc) {
            $this->dispatch('notify', [
                'type' => 'warning',
                'message' => 'Please select a resident NPC in the ward before scheduling this action.',
            ]);

            return;
        }

        // Validate 5 Levels of Leadership readiness
        if ($targetNpc && ! $actionEnum->isEligibleFor($targetNpc)) {
            $reason = $actionEnum->ineligibilityReason($targetNpc);
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "Action Blocked: {$reason}",
            ]);

            return;
        }

        // Enforce daily rate limits for Iron on Iron (max 1 per person per day, max 3 per day total)
        if ($actionEnum === MinistryActionType::IronOnIron) {
            $aiService = app(AiColaborerService::class);
            $ioiStatus = $aiService->getIronOnIronStatus($this->player, null, $targetNpc);
            if (! $ioiStatus['allowed']) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => "⚔️ {$ioiStatus['reason']}",
                ]);

                return;
            }
        }

        // Enforce once-per-week rate limit for Church Circles coaching (minimum 7 days between sessions)
        if ($actionEnum === MinistryActionType::ChurchCircles) {
            $church = $targetNpc->church
                ?? Church::where('leader_npc_id', $targetNpc?->id)->first()
                ?? Church::where('ward_id', $this->selectedWardId)->first();

            if ($church) {
                $eligibility = $church->coachingEligibility($this->player->current_game_month ?: 1, $this->player->current_game_week ?: 1, $this->player->current_game_day ?: 1);
                if (! $eligibility['allowed']) {
                    $this->dispatch('notify', [
                        'type' => 'error',
                        'message' => "⛪ {$eligibility['reason']}",
                    ]);

                    return;
                }
            }
        }

        // Deduct player AP (including transit commute surcharge) and mark active for current month
        $playerUpdates = [
            'action_points' => max(0, $this->player->action_points - $totalApCost),
            'consecutive_inactive_months' => 0,
            'last_played_game_month' => $this->player->current_game_month ?: 1,
        ];

        if ($this->player->next_weekly_tick_at === null || $this->player->next_weekly_tick_at->isPast()) {
            $playerUpdates['next_weekly_tick_at'] = now()->addMinutes(15);
            if ($this->session && ($this->session->next_weekly_tick_at === null || $this->session->next_weekly_tick_at->isPast() || $this->session->next_daily_tick_at?->isPast())) {
                $this->session->update([
                    'next_weekly_tick_at' => now()->addMinutes(15),
                    'next_daily_tick_at' => now()->addMinutes(15),
                ]);
            }
        }

        $this->player->update($playerUpdates);
        $this->player->refresh();

        // Queue action for the daily/monthly resolution tick (supports joint prayer walking with a resident)
        $targetNpcId = match ($actionEnum) {
            MinistryActionType::PrayerWalk => $this->selectedNpcId,
            MinistryActionType::InternationalEvent => null,
            default => $actionEnum->requiresTargetNpc() ? $this->selectedNpcId : null,
        };

        QueuedMonthlyAction::create([
            'game_session_id' => $this->session->id,
            'user_id' => $this->player->id,
            'ward_id' => $this->selectedWardId,
            'target_npc_id' => $targetNpcId,
            'action_type' => $actionEnum,
            'status' => QueuedActionStatus::Pending,
            'game_month' => $this->player->current_game_month ?: 1,
            'game_week' => $this->player->current_game_week ?: 1,
            'game_day' => $this->player->current_game_day ?: 1,
            'ap_cost' => $totalApCost,
            'notes' => $this->notes,
        ]);

        $this->notes = '';
        $this->selectedActionType = null;
        $this->mobileStep = 2;
        $this->dispatch('action-queued');
        $this->dispatch('scroll-to-step-2');
        $commuteMsg = $commuteApCost > 0 ? " (includes +{$commuteApCost} AP transit)" : '';
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => "Successfully queued {$actionEnum->label()} for Week {$this->player->current_game_week} / Month {$this->player->current_game_month}! ({$totalApCost} AP consumed{$commuteMsg})",
        ]);
    }

    /**
     * Schedules a worker spiritual rhythm or retreat that blocks field time for its duration.
     */
    public function scheduleWorkerRhythm(string $rhythmType, bool $clearConflicts = false): void
    {
        if (! $this->player || ! $this->session) {
            $this->refreshPlayerState();
        }

        if (! $this->player || ! $this->session) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Unable to schedule activity: Player profile or game session not initialized.',
            ]);

            return;
        }

        if ($this->player->is_burned_out) {
            $monthsLeft = $this->player->burnoutMonthsRemaining($this->player->current_game_month);
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "🚨 BURNOUT LEAVE: You are on mandatory medical leave for {$monthsLeft} more month(s). Advance months to complete your sabbatical recovery.",
            ]);

            return;
        }

        $currentWeek = max(1, $this->player->current_game_week ?? 1);
        $currentDay = max(1, $this->player->current_game_day ?? 1);
        $currentMonth = $this->player->current_game_month ?? $this->session->current_game_month ?? 1;

        if ($this->player->hasCompletedMonth) {
            $this->dispatch('notify', [
                'type' => 'info',
                'message' => "Month {$currentMonth} has completed all 4 weeks! The server will automatically resolve and advance to Month ".($currentMonth + 1).' tonight at midnight.',
            ]);

            return;
        }

        if ($this->player->hasReachedDailyPlayLimit) {
            $this->dispatch('notify', [
                'type' => 'warning',
                'message' => 'Daily play limit reached: You have completed all 4 game weeks for today. The new month will begin tonight at midnight!',
            ]);

            return;
        }

        if ($rhythmType === 'mid_level_conference') {
            $rhythmType = 'midlevel_conference';
        }

        $rhythmEnum = MinistryActionType::tryFrom($rhythmType);
        if (! $rhythmEnum || ! $rhythmEnum->isWorkerRhythm()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Invalid spiritual rhythm or retreat selected.',
            ]);

            return;
        }

        if (! $rhythmEnum->isUnlockedFor($this->player)) {
            $lockReason = $rhythmEnum->trainingLockReason($this->player) ?? 'Requires additional training.';
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "Training Required: {$lockReason}",
            ]);

            return;
        }

        // If a full-week blocking retreat is active, other activities cannot be scheduled
        if ($this->isCurrentWeekBlocked) {
            $rhythm = $this->activeWorkerRhythm;
            $this->dispatch('notify', [
                'type' => 'warning',
                'message' => "Time Blocked: You are participating in {$rhythm?->actionTitle} in Week {$currentWeek}. Other activities cannot be scheduled this week.",
            ]);

            return;
        }

        // Full retreats (Fasting Retreat, Mid-Level Conference) require dedicating the entire week
        if ($rhythmEnum->blocksEntireWeek()) {
            $existingActions = QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->where('status', QueuedActionStatus::Pending)
                ->get();

            if ($existingActions->isNotEmpty()) {
                if (! $clearConflicts) {
                    $this->dispatch('notify', [
                        'type' => 'warning',
                        'message' => "Time Conflict: You already have {$existingActions->count()} action(s) scheduled for Week {$currentWeek}. Cancel them or use 'Dedicate Entire Week' to refund your AP and dedicate this week to {$rhythmEnum->label()}.",
                    ]);

                    return;
                }

                // Auto-refund AP for conflicting pending actions and remove them
                $refundedAp = 0;
                foreach ($existingActions as $action) {
                    $refundedAp += (int) $action->ap_cost;
                    $action->delete();
                }

                if ($refundedAp > 0) {
                    $this->player->increment('action_points', $refundedAp);
                    $this->player->refresh();
                }
            }
        }

        // Check bandwidth AP cost (e.g. 3 AP for Sabbath, 3 AP for Mentoring)
        $apCost = $rhythmEnum->apCost();
        if ($this->player->action_points < $apCost) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => "Insufficient Action Points! {$rhythmEnum->label()} requires {$apCost} AP of weekly bandwidth, but you only have {$this->player->action_points} AP remaining.",
            ]);

            return;
        }

        // Enforce frequency constraints
        if ($rhythmEnum === MinistryActionType::SabbathRest) {
            $recentSabbath = QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::SabbathRest)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->exists();

            if ($recentSabbath) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => 'Weekly Sabbath can only be taken once per week.',
                ]);

                return;
            }
        } elseif ($rhythmEnum === MinistryActionType::ReceiveMentoring) {
            $recentMentoring = QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::ReceiveMentoring)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->exists();

            if ($recentMentoring) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => 'Movement mentoring can be scheduled at most once per week.',
                ]);

                return;
            }
        } elseif ($rhythmEnum === MinistryActionType::SupporterLetterAndAdmin) {
            $recentLetter = QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::SupporterLetterAndAdmin)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->exists();

            if ($recentLetter) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => 'Supporter prayer letter & admin can be scheduled at most once per week.',
                ]);

                return;
            }
        } elseif ($rhythmEnum === MinistryActionType::FastingRetreat) {
            $hadFasting = QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::FastingRetreat)
                ->exists();

            if ($hadFasting) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => "You have already completed or scheduled a Fasting Retreat in Month {$currentMonth} (limit 1 per month).",
                ]);

                return;
            }
        } elseif ($rhythmEnum === MinistryActionType::MidLevelConference) {
            $hadConference = QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::MidLevelConference)
                ->exists();

            if ($hadConference) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => "You have already attended or scheduled an NPL Mid-Level Conference in Month {$currentMonth} (limit 1 per month).",
                ]);

                return;
            }
        }

        // Deduct AP if applicable and mark active for current month
        $playerUpdates = [
            'action_points' => max(0, $this->player->action_points - $apCost),
            'consecutive_inactive_months' => 0,
            'last_played_game_month' => $currentMonth,
        ];

        if ($this->player->next_weekly_tick_at === null || $this->player->next_weekly_tick_at->isPast()) {
            $playerUpdates['next_weekly_tick_at'] = now()->addMinutes(15);
            if ($this->session && ($this->session->next_weekly_tick_at === null || $this->session->next_weekly_tick_at->isPast() || $this->session->next_daily_tick_at?->isPast())) {
                $this->session->update([
                    'next_weekly_tick_at' => now()->addMinutes(15),
                    'next_daily_tick_at' => now()->addMinutes(15),
                ]);
            }
        }

        $this->player->update($playerUpdates);
        $this->player->refresh();

        // Schedule record for the week
        $wardId = $this->player->home_ward_id ?? $this->selectedWardId ?? Ward::first()->id;

        QueuedMonthlyAction::create([
            'game_session_id' => $this->session->id,
            'user_id' => $this->player->id,
            'ward_id' => $wardId,
            'target_npc_id' => null,
            'action_type' => $rhythmEnum,
            'status' => QueuedActionStatus::Pending,
            'game_month' => $currentMonth,
            'game_week' => $currentWeek,
            'game_day' => $currentDay,
            'ap_cost' => $apCost,
            'notes' => $rhythmEnum->label(),
        ]);

        $bandwidthDetail = $apCost > 0
            ? " ({$apCost} AP deducted, {$this->player->action_points} AP remaining for field actions)"
            : ' (dedicated week)';

        $this->dispatch('action-queued');
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => "Successfully scheduled {$rhythmEnum->label()} for Week {$currentWeek}!{$bandwidthDetail}",
        ]);
    }

    public function dedicateWeekToRhythm(string $rhythmType): void
    {
        $this->scheduleWorkerRhythm($rhythmType, clearConflicts: true);
    }

    public function cancelAllPendingActions(): void
    {
        if (! $this->player) {
            return;
        }

        $pending = QueuedMonthlyAction::where('user_id', $this->player->id)
            ->where('game_month', $this->player->current_game_month ?: 1)
            ->where('status', QueuedActionStatus::Pending)
            ->get();

        if ($pending->isEmpty()) {
            return;
        }

        $refundAp = 0;
        foreach ($pending as $action) {
            if ($action->ap_cost > 0) {
                $refundAp += $action->ap_cost;
            }
            $action->delete();
        }

        if ($refundAp > 0) {
            $this->player->increment('action_points', $refundAp);
            $this->player->refresh();
        }

        $this->dispatch('action-queued');
        $this->dispatch('notify', [
            'type' => 'info',
            'message' => "Cancelled {$pending->count()} pending action(s). {$refundAp} AP refunded.",
        ]);
    }

    public function cancelAction(int $actionId): void
    {
        $action = QueuedMonthlyAction::where('id', $actionId)
            ->where('user_id', $this->player->id)
            ->where('status', QueuedActionStatus::Pending)
            ->first();

        if ($action) {
            if ($action->action_type->blocksEntireWeek()) {
                // Cancel all related pending days of this rhythm in this month
                $count = QueuedMonthlyAction::where('user_id', $this->player->id)
                    ->where('game_month', $action->game_month)
                    ->where('action_type', $action->action_type)
                    ->where('status', QueuedActionStatus::Pending)
                    ->delete();

                $this->dispatch('notify', [
                    'type' => 'info',
                    'message' => "Cancelled {$action->action_type->label()} ({$count} week(s) unblocked).",
                ]);
            } else {
                // Refund AP
                if ($action->ap_cost > 0) {
                    $this->player->increment('action_points', $action->ap_cost);
                }
                $action->delete();

                $this->dispatch('notify', [
                    'type' => 'info',
                    'message' => $action->ap_cost > 0
                        ? "Action cancelled. {$action->ap_cost} AP refunded."
                        : 'Action cancelled.',
                ]);
            }
        }
    }

    /**
     * Advance to the next game week tick for this player.
     * Enforces the 4-week limit per real-life day without advancing other players.
     */
    public function advanceWeek(bool $isManual = true): void
    {
        if (! $this->player || ! $this->session) {
            return;
        }

        $this->player->refresh();
        $this->session->refresh();

        // If triggered automatically by the countdown timer, ensure a tick is actually due
        if (! $isManual && ! $this->player->isWeeklyTickDue && ! $this->player->isDailyTickDue) {
            return;
        }

        // Automatic ticks must never advance an empty week if the player has no pending queued actions
        if (! $isManual) {
            $hasPendingActions = QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $this->player->current_game_month ?: 1)
                ->where('status', QueuedActionStatus::Pending)
                ->where(function ($q): void {
                    $q->where('game_week', '<=', $this->player->current_game_week ?: 1)
                        ->orWhere('game_day', '<=', $this->player->current_game_day ?: 1);
                })
                ->exists();

            if (! $hasPendingActions) {
                return;
            }
        }

        // Check if player has reached the 4-week limit for this real-life day
        if ($this->player->hasReachedDailyPlayLimit) {
            if ($isManual) {
                $this->dispatch('notify', [
                    'type' => 'warning',
                    'message' => 'Daily play limit reached: You have completed all 4 game weeks for today. The new month will begin tonight at midnight!',
                ]);
            }

            return;
        }

        // Check if the current 4-week month cycle is completed
        if ($this->player->weeks_processed_this_month >= 4 || $this->player->days_processed_this_month >= 30) {
            if ($isManual) {
                $this->dispatch('notify', [
                    'type' => 'info',
                    'message' => "Month {$this->player->current_game_month} has completed all 4 weeks! The server will automatically resolve and advance to Month ".($this->player->current_game_month + 1).' tonight at midnight.',
                ]);
            }

            return;
        }

        $engine = app(FourFieldsEngine::class);
        $result = $engine->resolveWeeklyTick($this->session, specificUser: $this->player, force: true);

        $this->player->refresh();
        $this->session->refresh();
        $this->selectedActionType = null;
        $this->notes = '';

        $this->dispatch('week-advanced');
        $this->dispatch('day-advanced');
        if ($isManual) {
            $message = $this->player->weeks_processed_this_month >= 4
                ? "Completed Week 4 / 4 (Month {$this->player->current_game_month} complete)! Processed {$result?->actionsProcessed} queued action(s). Bandwidth replenished to {$this->player->action_points} AP."
                : "Advanced to Week {$this->player->current_game_week} / 4! Processed {$result?->actionsProcessed} queued action(s). Bandwidth replenished to {$this->player->action_points} AP.";

            $this->dispatch('notify', [
                'type' => 'success',
                'message' => $message,
            ]);
        }
    }

    public function advanceDay(bool $isManual = true): void
    {
        $this->advanceWeek($isManual);
    }

    public function dismissCelebration(?int $celebrationId = null): void
    {
        if ($celebrationId) {
            MovementCelebration::where('id', $celebrationId)->update(['is_dismissed' => true]);
            $this->dispatch('celebration-dismissed', celebrationId: $celebrationId);
        }
    }

    /**
     * Manual month advance is disabled for players; only the server advances month at midnight.
     */
    public function advanceMonth(): void
    {
        if (! $this->player || ! $this->session) {
            return;
        }

        $this->player->refresh();

        $this->dispatch('notify', [
            'type' => 'info',
            'message' => "Month {$this->player->current_game_month} will be resolved tonight at midnight by the server tick. Players cannot manually advance to the next month.",
        ]);
    }

    public function render(): View
    {
        $this->player?->refresh();
        $this->session?->refresh();

        $wards = Ward::orderBy('name')->get();
        $selectedWard = Ward::find($this->selectedWardId);
        $wardMapData = app(NagoyaMiniMapService::class)->getInteractiveWardMapData($wards, 340, 360);

        $npcs = $this->selectedWardId
            ? Npc::where('game_session_id', $this->session?->id)
                ->where('ward_id', $this->selectedWardId)
                ->with([
                    'oikosConnections.relatedNpc',
                    'church',
                    'ledChurches' => fn ($q) => $q->where('is_dissolved', false),
                ])
                ->orderByDesc('is_person_of_peace')
                ->orderByDesc('trust_level')
                ->get()
            : collect();

        $leadingGroupNpcs = collect();
        $inGroupNpcs = collect();
        $acceptedJesusNpcs = collect();
        $yellowNpcs = collect();
        $redNpcs = collect();

        foreach ($npcs as $npcItem) {
            if ($npcItem->ledChurches->isNotEmpty()) {
                $leadingGroupNpcs->push($npcItem);
            } elseif ($npcItem->church_id !== null && $npcItem->church && ! $npcItem->church->is_dissolved) {
                $inGroupNpcs->push($npcItem);
            } elseif ($npcItem->hasPrayedSalvation || $npcItem->status === ReceptivityStatus::Green) {
                $acceptedJesusNpcs->push($npcItem);
            } elseif ($npcItem->status === ReceptivityStatus::Yellow) {
                $yellowNpcs->push($npcItem);
            } else {
                $redNpcs->push($npcItem);
            }
        }

        $hasNonRedNpcs = $leadingGroupNpcs->isNotEmpty()
            || $inGroupNpcs->isNotEmpty()
            || $acceptedJesusNpcs->isNotEmpty()
            || $yellowNpcs->isNotEmpty();

        $npcGroups = [
            [
                'key' => 'leading_groups',
                'label' => 'Leading Group(s)',
                'icon' => '⛪',
                'badgeClasses' => 'bg-indigo-100 text-indigo-900 border-indigo-300 dark:bg-indigo-950/70 dark:text-indigo-300 dark:border-indigo-700/60',
                'defaultOpen' => true,
                'npcs' => $leadingGroupNpcs,
            ],
            [
                'key' => 'in_group',
                'label' => 'In a Group',
                'icon' => '👥',
                'badgeClasses' => 'bg-purple-100 text-purple-900 border-purple-300 dark:bg-purple-950/70 dark:text-purple-300 dark:border-purple-700/60',
                'defaultOpen' => true,
                'npcs' => $inGroupNpcs,
            ],
            [
                'key' => 'accepted_jesus',
                'label' => 'Accepted Jesus',
                'icon' => '✝️',
                'badgeClasses' => 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-300 dark:border-emerald-700/60',
                'defaultOpen' => true,
                'npcs' => $acceptedJesusNpcs,
            ],
            [
                'key' => 'yellow',
                'label' => 'Yellow (Seeking)',
                'icon' => '🟡',
                'badgeClasses' => 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/70 dark:text-amber-300 dark:border-amber-700/60',
                'defaultOpen' => true,
                'npcs' => $yellowNpcs,
            ],
            [
                'key' => 'red',
                'label' => 'Red (Not Yet Seeking)',
                'icon' => '🔴',
                'badgeClasses' => 'bg-rose-100 text-rose-900 border-rose-300 dark:bg-rose-950/70 dark:text-rose-300 dark:border-rose-700/60',
                'defaultOpen' => ! $hasNonRedNpcs || $redNpcs->contains('id', $this->selectedNpcId),
                'npcs' => $redNpcs,
            ],
        ];

        $selectedNpc = $this->selectedNpcId ? Npc::with(['oikosConnections.relatedNpc', 'ward'])->find($this->selectedNpcId) : null;

        $targetMonth = $this->player ? ($this->player->current_game_month ?: 1) : 1;

        $queuedActions = QueuedMonthlyAction::where('user_id', $this->player?->id)
            ->where('game_month', $targetMonth)
            ->where('status', QueuedActionStatus::Pending)
            ->when($this->session?->id, fn ($q) => $q->where('game_session_id', $this->session->id))
            ->with(['targetNpc', 'ward'])
            ->latest()
            ->get();

        $allProcessedOutcomes = QueuedMonthlyAction::where('user_id', $this->player?->id)
            ->where('status', QueuedActionStatus::Processed)
            ->whereNotNull('outcome_notes')
            ->when($this->session?->id, fn ($q) => $q->where('game_session_id', $this->session->id))
            ->with(['targetNpc', 'ward'])
            ->latest('updated_at')
            ->get();

        $currentMonth = (int) ($this->player?->current_game_month ?: 1);
        $currentWeek = (int) ($this->player?->current_game_week ?: 1);
        $currentAbsWeek = ($currentMonth - 1) * 4 + $currentWeek;

        $hasPendingActionsThisWeek = $queuedActions->where('status', QueuedActionStatus::Pending)
            ->contains(function (QueuedMonthlyAction $a) use ($currentWeek): bool {
                return ($a->game_week ?: 1) <= $currentWeek || ($a->game_day ?: 1) <= $currentWeek;
            });

        $targetWeeks = [];
        for ($i = 0; $i < 4; $i++) {
            $abs = $currentAbsWeek - $i;
            if ($abs >= 1) {
                $m = (int) intdiv($abs - 1, 4) + 1;
                $w = (int) (($abs - 1) % 4) + 1;
                $targetWeeks[] = [
                    'month' => $m,
                    'week' => $w,
                    'label' => "Month {$m}, Week {$w}",
                    'is_current' => ($m === $currentMonth && $w === $currentWeek),
                ];
            }
        }

        $recentWeeksDevelopments = [];
        foreach ($targetWeeks as $target) {
            $actions = $allProcessedOutcomes->filter(function ($action) use ($target) {
                $aMonth = $action->game_month ?: 1;
                $aWeek = $action->game_week ?: ($action->game_day > 4 ? min(4, (int) ceil($action->game_day / 7)) : ($action->game_day ?: 1));

                return $aMonth === $target['month'] && $aWeek === $target['week'];
            })->values();

            $recentWeeksDevelopments[] = [
                'month' => $target['month'],
                'week' => $target['week'],
                'label' => $target['label'],
                'is_current' => $target['is_current'],
                'actions' => $actions,
            ];
        }

        $recentOutcomesCount = collect($recentWeeksDevelopments)->sum(fn ($w) => $w['actions']->count());
        $latestWeeklyOutcome = $allProcessedOutcomes->first();
        $recentOutcomes = $allProcessedOutcomes->take(5);

        $activeCelebrations = MovementCelebration::where('game_session_id', $this->session?->id)
            ->where('is_dismissed', false)
            ->with(['npc.church', 'npc.disciplerNpc', 'user', 'ward', 'church.leaderNpc', 'church.leaderUser', 'church.ward'])
            ->latest()
            ->get();

        $allFieldActionTypes = array_values(array_filter(
            MinistryActionType::cases(),
            fn (MinistryActionType $action) => ! $action->isWorkerRhythm()
        ));

        $actionTypes = ($this->filterEligibleOnly && $selectedNpc)
            ? array_values(array_filter(
                $allFieldActionTypes,
                fn (MinistryActionType $action) => $action->isUnlockedFor($this->player) && $action->isEligibleFor($selectedNpc)
            ))
            : $allFieldActionTypes;

        $recommendedActionType = null;
        if ($selectedNpc) {
            if ($selectedNpc->need_state !== NpcNeedState::None) {
                $recommendedActionType = $selectedNpc->need_state->recommendedAction()->value;
            } elseif ($selectedNpc->status === ReceptivityStatus::Green || $selectedNpc->hasPrayedSalvation) {
                if (! $selectedNpc->trained_411) {
                    $recommendedActionType = MinistryActionType::Train411->value;
                } elseif (! $selectedNpc->is_baptized) {
                    $recommendedActionType = MinistryActionType::CommandsOfChrist->value;
                } elseif ($selectedNpc->leadership_tier->level() === 1) {
                    $recommendedActionType = MinistryActionType::MentorTimothy->value;
                } elseif ($selectedNpc->leadership_tier->level() === 2) {
                    $recommendedActionType = MinistryActionType::IronOnIron->value;
                } else {
                    $recommendedActionType = MinistryActionType::SwarmTraining->value;
                }
            } elseif ($selectedNpc->status === ReceptivityStatus::Yellow) {
                $recommendedActionType = MinistryActionType::Share3Circles->value;
            } else {
                $recommendedActionType = MinistryActionType::CasualTalk->value;
            }
        }

        $infoActionEnum = $this->infoActionType ? MinistryActionType::tryFrom($this->infoActionType) : null;

        $commuteApCost = $this->player ? $this->player->commuteApCostForWard($selectedWard) : 0;
        $commuteMinutes = $this->player ? $this->player->commuteTransitMinutesForWard($selectedWard) : 0;
        $commuteDistanceKm = $this->player ? $this->player->distanceToWard($selectedWard) : 0.0;
        $isHomeWard = $this->player && $selectedWard && $this->player->home_ward_id === $selectedWard->id;

        $residentMissionariesByWard = User::where('current_game_session_id', $this->session?->id)
            ->whereNotNull('home_ward_id')
            ->get()
            ->groupBy('home_ward_id');

        $aiCoLaborersInWard = ($this->session?->isCoopMode && $selectedWard)
            ? User::where('current_game_session_id', $this->session->id)
                ->where('is_ai_colaborer', true)
                ->where('home_ward_id', $selectedWard->id)
                ->get()
            : collect();

        $jointWalkStatus = $this->player
            ? app(AiColaborerService::class)->getJointPrayerWalkStatus($this->player)
            : ['allowed' => true, 'reason' => null, 'walks_today' => 0, 'walks_this_week' => 0, 'remaining_this_week' => 3];

        $todayIoIActions = $this->player
            ? QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('action_type', MinistryActionType::IronOnIron)
                ->where('game_month', $targetMonth)
                ->where('game_day', $this->player->current_game_day ?: 1)
                ->whereIn('status', [QueuedActionStatus::Pending, QueuedActionStatus::Processed])
                ->get()
            : collect();

        $totalIoIToday = $todayIoIActions->count();
        $remainingIoIToday = max(0, 3 - $totalIoIToday);

        $doneColaborerIdsToday = $todayIoIActions
            ->filter(fn ($a) => $a->notes && str_contains($a->notes, 'colaborer:'))
            ->map(function ($a) {
                if (preg_match('/colaborer:(\d+)/', (string) $a->notes, $matches)) {
                    return (int) $matches[1];
                }

                return null;
            })
            ->filter()
            ->values()
            ->all();

        $doneNpcIdsToday = $todayIoIActions
            ->pluck('target_npc_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $currentDay = $this->player->current_game_day ?? 1;
        $currentMonth = $this->player->current_game_month ?? 1;

        // Active rhythm on current week/day
        $currentWeek = $this->player->current_game_week ?? 1;
        $activeWorkerRhythm = $this->activeWorkerRhythm;
        $isDayBlocked = $this->isCurrentDayBlocked;

        // Recent Sabbath & Mentoring constraints
        $recentSabbath = $this->player
            ? QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::SabbathRest)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->first()
            : null;

        $recentMentoring = $this->player
            ? QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::ReceiveMentoring)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->first()
            : null;

        $recentSupporterLetter = $this->player
            ? QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::SupporterLetterAndAdmin)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->first()
            : null;

        $hasFastingThisMonth = $this->player
            ? QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::FastingRetreat)
                ->exists()
            : false;

        $hasMidLevelThisMonth = $this->player
            ? QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where('action_type', MinistryActionType::MidLevelConference)
                ->exists()
            : false;

        $hasExistingActionsThisWeek = $this->player
            ? QueuedMonthlyAction::where('user_id', $this->player->id)
                ->where('game_month', $currentMonth)
                ->where(function ($q) use ($currentWeek, $currentDay) {
                    $q->where('game_week', $currentWeek)
                        ->orWhere('game_day', $currentDay);
                })
                ->where('status', QueuedActionStatus::Pending)
                ->exists()
            : false;

        $playerAp = $this->player->action_points ?? 0;
        $hasCompletedMonth = $this->player?->hasCompletedMonth ?? false;

        $workerRhythmStatuses = [
            MinistryActionType::ReceiveMentoring->value => [
                'actionType' => MinistryActionType::ReceiveMentoring,
                'type' => MinistryActionType::ReceiveMentoring,
                'ap_cost' => MinistryActionType::ReceiveMentoring->apCost(),
                'days' => 1,
                'duration' => 1,
                'points' => 30,
                'active' => $recentMentoring !== null,
                'eligible' => ! $isDayBlocked && ! $hasCompletedMonth && ! $recentMentoring && ($playerAp >= MinistryActionType::ReceiveMentoring->apCost()),
                'allowed' => ! $isDayBlocked && ! $hasCompletedMonth && ! $recentMentoring && ($playerAp >= MinistryActionType::ReceiveMentoring->apCost()),
                'reason' => $isDayBlocked ? 'Worker is already on a dedicated retreat this week.' : ($hasCompletedMonth ? "Month {$currentMonth} has completed all 4 weeks." : ($recentMentoring ? 'Movement mentoring has already been scheduled for this week.' : ($playerAp < MinistryActionType::ReceiveMentoring->apCost() ? 'Requires '.MinistryActionType::ReceiveMentoring->apCost()." AP bandwidth (you have {$playerAp} AP)." : null))),
            ],
            MinistryActionType::SabbathRest->value => [
                'actionType' => MinistryActionType::SabbathRest,
                'type' => MinistryActionType::SabbathRest,
                'ap_cost' => MinistryActionType::SabbathRest->apCost(),
                'days' => 1,
                'duration' => 1,
                'points' => 25,
                'active' => $recentSabbath !== null,
                'eligible' => ! $isDayBlocked && ! $hasCompletedMonth && ! $recentSabbath && ($playerAp >= MinistryActionType::SabbathRest->apCost()),
                'allowed' => ! $isDayBlocked && ! $hasCompletedMonth && ! $recentSabbath && ($playerAp >= MinistryActionType::SabbathRest->apCost()),
                'reason' => $isDayBlocked ? 'Worker is already on a dedicated retreat this week.' : ($hasCompletedMonth ? "Month {$currentMonth} has completed all 4 weeks." : ($recentSabbath ? 'Weekly Sabbath has already been scheduled for this week.' : ($playerAp < MinistryActionType::SabbathRest->apCost() ? 'Requires '.MinistryActionType::SabbathRest->apCost()." AP bandwidth (you have {$playerAp} AP)." : null))),
            ],
            MinistryActionType::FastingRetreat->value => [
                'actionType' => MinistryActionType::FastingRetreat,
                'type' => MinistryActionType::FastingRetreat,
                'days' => 1,
                'duration' => 1,
                'points' => 100,
                'active' => $activeWorkerRhythm?->action_type === MinistryActionType::FastingRetreat,
                'hasExistingActions' => $hasExistingActionsThisWeek,
                'isMonthComplete' => $hasCompletedMonth,
                'eligible' => ! $isDayBlocked && ! $hasCompletedMonth && ! $hasFastingThisMonth && ! $hasExistingActionsThisWeek,
                'allowed' => ! $isDayBlocked && ! $hasCompletedMonth && ! $hasFastingThisMonth && ! $hasExistingActionsThisWeek,
                'reason' => $isDayBlocked ? 'Worker is already on a retreat/activity this week.' : ($hasCompletedMonth ? 'All 4 weeks of Month '.$currentMonth.' have been completed.' : ($hasExistingActionsThisWeek ? "Week {$currentWeek} already has scheduled actions. Retreat requires a dedicated, empty week." : ($hasFastingThisMonth ? 'Fasting Retreat can only be joined once per month.' : null))),
            ],
            MinistryActionType::MidLevelConference->value => [
                'actionType' => MinistryActionType::MidLevelConference,
                'type' => MinistryActionType::MidLevelConference,
                'days' => 1,
                'duration' => 1,
                'points' => 75,
                'active' => $activeWorkerRhythm?->action_type === MinistryActionType::MidLevelConference,
                'hasExistingActions' => $hasExistingActionsThisWeek,
                'isMonthComplete' => $hasCompletedMonth,
                'eligible' => MinistryActionType::MidLevelConference->isUnlockedFor($this->player) && ! $isDayBlocked && ! $hasCompletedMonth && ! $hasMidLevelThisMonth && ! $hasExistingActionsThisWeek,
                'allowed' => MinistryActionType::MidLevelConference->isUnlockedFor($this->player) && ! $isDayBlocked && ! $hasCompletedMonth && ! $hasMidLevelThisMonth && ! $hasExistingActionsThisWeek,
                'reason' => ! MinistryActionType::MidLevelConference->isUnlockedFor($this->player)
                    ? MinistryActionType::MidLevelConference->trainingLockReason($this->player)
                    : ($isDayBlocked ? 'Worker is already on a retreat/activity this week.' : ($hasCompletedMonth ? 'All 4 weeks of Month '.$currentMonth.' have been completed.' : ($hasExistingActionsThisWeek ? "Week {$currentWeek} already has scheduled actions. Conference requires a dedicated, empty week." : ($hasMidLevelThisMonth ? 'NPL Mid-Level Conference can only be joined once per month.' : null)))),
            ],
            MinistryActionType::SupporterLetterAndAdmin->value => [
                'actionType' => MinistryActionType::SupporterLetterAndAdmin,
                'type' => MinistryActionType::SupporterLetterAndAdmin,
                'ap_cost' => MinistryActionType::SupporterLetterAndAdmin->apCost(),
                'days' => 1,
                'duration' => 1,
                'points' => 30,
                'active' => $recentSupporterLetter !== null,
                'eligible' => ! $isDayBlocked && ! $hasCompletedMonth && ! $recentSupporterLetter && ($playerAp >= MinistryActionType::SupporterLetterAndAdmin->apCost()),
                'allowed' => ! $isDayBlocked && ! $hasCompletedMonth && ! $recentSupporterLetter && ($playerAp >= MinistryActionType::SupporterLetterAndAdmin->apCost()),
                'reason' => $isDayBlocked ? 'Worker is already on a dedicated retreat this week.' : ($hasCompletedMonth ? "Month {$currentMonth} has completed all 4 weeks." : ($recentSupporterLetter ? 'Supporter prayer letter & admin has already been scheduled for this week.' : ($playerAp < MinistryActionType::SupporterLetterAndAdmin->apCost() ? 'Requires '.MinistryActionType::SupporterLetterAndAdmin->apCost()." AP bandwidth (you have {$playerAp} AP)." : null))),
            ],
        ];

        $trainingLevel = (int) ($this->player?->training_level ?? 0);
        $availableTrainingInvite = $this->player?->nextAvailableTrainingInvite();
        $availableTrainingInviteDetails = $availableTrainingInvite ? User::trainingInviteDetails($availableTrainingInvite) : null;
        $nextTrainingMilestoneHint = null;
        if (! $availableTrainingInvite && $this->player) {
            if ($trainingLevel === 1 && $this->player->level_1_completed_month !== null) {
                $unlocksMonth = $this->player->level_1_completed_month + 2;
                $nextTrainingMilestoneHint = "Level 2 Invite (Gospel Conversations / Four Fields • 12 AP) will arrive in Month {$unlocksMonth} (2 months after Level 1).";
            } elseif ($trainingLevel === 2) {
                $nextTrainingMilestoneHint = 'Level 3 Invite (Mid-Level / Strategy Training • 12 AP) unlocks once you start a Three Third (3/3rds) group (Church Circles).';
            }
        }

        return view('livewire.action-queue-planner', [
            'wards' => $wards,
            'wardMapData' => $wardMapData,
            'selectedWard' => $selectedWard,
            'npcs' => $npcs,
            'npcGroups' => $npcGroups,
            'selectedNpc' => $selectedNpc,
            'queuedActions' => $queuedActions,
            'recentOutcomes' => $recentOutcomes,
            'recentWeeksDevelopments' => $recentWeeksDevelopments,
            'recentOutcomesCount' => $recentOutcomesCount,
            'latestWeeklyOutcome' => $latestWeeklyOutcome,
            'actionTypes' => $actionTypes,
            'allActionTypes' => $allFieldActionTypes,
            'recommendedActionType' => $recommendedActionType,
            'infoActionEnum' => $infoActionEnum,
            'commuteApCost' => $commuteApCost,
            'commuteMinutes' => $commuteMinutes,
            'commuteDistanceKm' => $commuteDistanceKm,
            'isHomeWard' => $isHomeWard,
            'residentMissionariesByWard' => $residentMissionariesByWard,
            'aiCoLaborersInWard' => $aiCoLaborersInWard,
            'jointWalkStatus' => $jointWalkStatus,
            'totalIoIToday' => $totalIoIToday,
            'remainingIoIToday' => $remainingIoIToday,
            'doneColaborerIdsToday' => $doneColaborerIdsToday,
            'doneNpcIdsToday' => $doneNpcIdsToday,
            'workerRhythmStatuses' => $workerRhythmStatuses,
            'activeWorkerRhythm' => $activeWorkerRhythm,
            'isDayBlocked' => $isDayBlocked,
            'hasPendingActionsThisWeek' => $hasPendingActionsThisWeek,
            'hqSubView' => $this->hqSubView,
            'activeCelebration' => $activeCelebrations->first(),
            'totalCelebrations' => $activeCelebrations->count(),
            'trainingLevel' => $trainingLevel,
            'availableTrainingInvite' => $availableTrainingInvite,
            'availableTrainingInviteDetails' => $availableTrainingInviteDetails,
            'nextTrainingMilestoneHint' => $nextTrainingMilestoneHint,
        ]);
    }
}
