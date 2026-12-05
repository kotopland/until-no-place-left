@php
    $selectedActionEnum = $selectedActionType ? \App\Enums\MinistryActionType::tryFrom($selectedActionType) : null;
    $selectedActionCost = $selectedActionEnum ? ($selectedActionEnum->apCost() + $commuteApCost) : 0;
    $hasEnoughApForSelected = $selectedActionEnum && ($player?->action_points ?? 0) >= $selectedActionCost;
    $remainingApAfterQueue = $selectedActionEnum ? max(0, ($player?->action_points ?? 0) - $selectedActionCost) : ($player?->action_points ?? 0);
    $targetPersonLabel = $selectedNpc ? $selectedNpc->displayName : ($selectedWard?->name ? $selectedWard->name.' (Ward Action)' : 'Ward Action');
@endphp


<div class="space-y-6 pb-28 lg:pb-0" wire:poll.300s="touchHeartbeat" x-data="{ 
    mobileStep: @entangle('mobileStep'),
    scrollToQueue() {
        this.$nextTick(() => {
            setTimeout(() => {
                const target = document.getElementById('queue-action-button') || document.getElementById('queue-action-button-placeholder') || document.getElementById('ready-to-queue-box');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 60);
        });
    },
    scrollToStep2() {
        this.mobileStep = 2;
        this.$nextTick(() => {
            setTimeout(() => {
                const breadcrumb = document.getElementById('step-2-breadcrumb');
                const box = document.getElementById('step-2-box');
                // Only select breadcrumb if it is actually rendered and visible (on desktop)
                const isBreadcrumbVisible = breadcrumb && (breadcrumb.offsetParent !== null || breadcrumb.getBoundingClientRect().height > 0);
                const target = isBreadcrumbVisible ? breadcrumb : (box || breadcrumb);
                if (target) {
                    const rect = target.getBoundingClientRect();
                    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                    const navBar = document.querySelector('header.sticky') || document.querySelector('header');
                    const navHeight = navBar ? navBar.offsetHeight : 64;
                    // Generous extra offset so Step 2 scrolls higher up, avoiding sticky header obstruction with ample breathing room
                    const top = Math.max(0, rect.top + scrollTop - navHeight - 48);
                    window.scrollTo({ top: top, behavior: 'smooth' });
                }
            }, 60);
        });
    }
}" @scroll-to-queue-box.window="scrollToQueue()" @scroll-to-step-2.window="scrollToStep2()">
    <!-- Movement Breakthrough Celebration Info Banner -->
    @if(isset($activeCelebration) && $activeCelebration)
        <div class="mb-4">
            <x-movement-celebration-banner 
                :celebration="$activeCelebration" 
                :totalCelebrations="$totalCelebrations ?? 1"
                :currentIndex="0"
            />
        </div>
    @endif

    <!-- Welcome Guide Banner with Official Logo (Hideable) -->
    @unless($player?->committed_to_language_training)
        @if($hideWelcomeGuide)
            <div class="flex items-center justify-end">
                <button 
                    type="button" 
                    wire:click="toggleWelcomeGuide"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400 bg-slate-100 hover:bg-slate-200 dark:bg-slate-900/60 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800 transition cursor-pointer shadow-sm"
                    title="Show New to Nagoya Oikos guide"
                >
                    <span>📖</span>
                    <span>New to Nagoya Oikos? Show Field Guide</span>
                </button>
            </div>
        @else
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-100 via-indigo-50/60 to-slate-100 dark:from-slate-900 dark:via-indigo-950/40 dark:to-slate-900 border border-slate-200 dark:border-slate-800/80 p-4 shadow-sm dark:shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <img 
                        src="{{ asset('images/until-no-place-left-logo-small.png') }}" 
                        alt="Nagoya Oikos Logo" 
                        class="w-12 h-12 object-contain rounded-xl border border-indigo-500/30 shadow-md shrink-0"
                    >
                    <div>
                        <h3 class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                            <span>New to Nagoya Oikos?</span>
                            <span class="px-1.5 py-0.2 rounded bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 text-[10px] font-semibold border border-indigo-300 dark:border-indigo-700">Story & Field Guide</span>
                        </h3>
                        <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">
                            Explore the biblical narrative, the 5 Fields of CPM multiplication, and the rules of relational church planting in Japan.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-center shrink-0">
                    <a 
                        href="{{ route('welcome') }}" 
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white border border-indigo-400/40 transition shrink-0 flex items-center gap-1.5 cursor-pointer shadow"
                    >
                        <span>📖</span>
                        <span>Read Story & Rules</span>
                    </a>
                    <button 
                        type="button" 
                        wire:click="toggleWelcomeGuide"
                        class="px-2.5 py-2 rounded-xl text-xs font-medium text-slate-400 hover:text-slate-600 dark:text-slate-400 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-800 border border-transparent hover:border-slate-300 dark:hover:border-slate-700 transition cursor-pointer"
                        title="Hide this welcome banner"
                        aria-label="Hide welcome banner"
                    >
                        <span class="hidden sm:inline">Hide</span>
                        <span>✕</span>
                    </button>
                </div>
            </div>
        @endif
    @endunless

    <!-- Recent Weekly Developments Banner (Click to open last 4 weeks modal) -->
    <div 
        wire:click="openWeeklyDevelopmentsModal"
        class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-emerald-500/10 via-teal-500/10 to-indigo-500/10 dark:from-emerald-950/40 dark:via-teal-950/30 dark:to-indigo-950/40 border border-emerald-500/30 dark:border-emerald-500/20 p-4 shadow-sm hover:shadow-md hover:border-emerald-500/50 transition cursor-pointer group"
        role="button"
        tabindex="0"
        wire:keydown.enter="openWeeklyDevelopmentsModal"
        title="Click to view developments from the last 4 weeks"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-500/20 dark:bg-emerald-500/30 border border-emerald-500/40 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    🌱
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-xs font-bold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors flex items-center gap-1.5">
                            <span>Recent Weekly Developments</span>
                        </h3>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                            Last 4 Weeks
                        </span>
                        @if($recentOutcomesCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 border border-indigo-300 dark:border-indigo-700">
                                {{ $recentOutcomesCount }} {{ Str::plural('outcome', $recentOutcomesCount) }}
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5 line-clamp-1">
                        @if($latestWeeklyOutcome)
                            <span class="font-medium text-emerald-600 dark:text-emerald-400">Latest:</span>
                            {{ $latestWeeklyOutcome->actionTitle }} in {{ $latestWeeklyOutcome->ward->name }} — {{ Str::limit($latestWeeklyOutcome->outcome_notes, 90) }}
                        @else
                            Review field outcomes, fruit, and story updates from across Nagoya • Click to view developments
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-center shrink-0">
                <span class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 group-hover:bg-emerald-500 text-white border border-emerald-400/40 transition flex items-center gap-1.5 shadow">
                    <span>📋</span>
                    <span>View 4-Week Log</span>
                    <span class="text-[10px] opacity-80 group-hover:translate-x-0.5 transition-transform">→</span>
                </span>
            </div>
        </div>
    </div>

    <!-- Header: Time & Energy Bandwidth Status Bar -->
    <div class="bg-gradient-to-r from-white via-indigo-50/50 to-white dark:from-slate-900 dark:via-indigo-950/60 dark:to-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm dark:shadow-xl">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xl">🗾</span>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white tracking-tight">Nagoya Relational Action HQ</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 border border-indigo-300 dark:border-indigo-700">
                        {{ $session?->monthLabel ?? 'Month 1' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/80 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400 animate-pulse"></span>
                        <span>Week {{ $player?->current_game_week ?? 1 }} / 4</span>
                    </span>
                    @if($player?->isOnline)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-cyan-100 dark:bg-cyan-950 text-cyan-800 dark:text-cyan-300 border border-cyan-300 dark:border-cyan-800">
                            🟢 Online (15m Ticks Active)
                        </span>
                    @endif
                </div>

                <!-- Chosen Home Ward -->
                <div class="flex flex-wrap items-center gap-2 mt-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/70">
                        <span>🏡</span>
                        <span>Home Ward:</span>
                        <strong class="font-bold text-indigo-800 dark:text-indigo-200">
                            {{ $player?->homeWard?->name ?? 'None' }}
                            @if($player?->homeWard?->name_ja)
                                <span class="font-normal opacity-85">({{ $player->homeWard->name_ja }})</span>
                            @endif
                        </strong>
                    </span>
                    @if($player?->homeWard?->district_type)
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                            • {{ $player->homeWard->district_type }}
                        </span>
                    @endif
                </div>

                @unless($player?->committed_to_language_training)
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 font-medium leading-relaxed">
                        Relational evangelization takes steady faithfulness. 1 Game Week processes every 15 min while online (max 4 weeks/day). Daily month ticks resolve autonomous multiplication!
                    </p>
                @endunless
            </div>

            <!-- AP Bandwidth Meter, Weekly Limit & Digital Countdown Clock -->
            <div class="flex flex-wrap items-center gap-4 bg-slate-100/90 dark:bg-slate-950/90 px-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm dark:shadow-xl">
                <!-- Action Points Bandwidth -->
                <div class="pr-2">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="text-slate-600 dark:text-slate-400 font-medium">Weekly AP:</span>
                        <span class="font-bold text-slate-900 dark:text-white ml-2">{{ $player?->action_points ?? 0 }} / {{ $player?->max_action_points ?? 26 }} AP</span>
                    </div>
                    <div class="w-28 h-2 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-indigo-500 to-emerald-400 rounded-full transition-all duration-300" style="width: {{ $player?->remainingBandwidthPercent ?? 0 }}%"></div>
                    </div>
                </div>

                <!-- Overwork Fatigue & Burnout Status Meter -->
                <div class="border-l border-slate-200 dark:border-slate-800 pl-4 pr-2">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="text-slate-600 dark:text-slate-400 font-medium">Vitality:</span>
                        <span class="font-bold ml-2 text-xs {{ $player?->is_burned_out ? 'text-rose-500' : (($player?->fatigue_penalty_ap ?? 0) > 0 || ($player?->hasAdminClutterPenalty ?? false) ? 'text-amber-500' : 'text-emerald-500') }}">
                            @if($player?->is_burned_out)
                                🚨 Burnout ({{ $player?->burnoutMonthsRemaining($player?->current_game_month) }}m leave)
                            @elseif(($player?->fatigue_penalty_ap ?? 0) > 0)
                                ⚠️ -{{ $player->fatigue_penalty_ap }} AP Fatigue
                            @elseif($player?->hasAdminClutterPenalty)
                                📑 -1 AP Admin Clutter
                            @elseif(($player?->consecutive_exhaustion_weeks ?? $player?->consecutive_exhaustion_days ?? 0) > 0)
                                ⚡ Overworked (Wk {{ $player?->consecutive_exhaustion_weeks ?? $player?->consecutive_exhaustion_days }})
                            @else
                                🕊️ Rested &amp; Healthy
                            @endif
                        </span>
                    </div>
                    <div class="w-32 h-2 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                        @php
                            $consecutiveWeeks = $player?->consecutive_exhaustion_weeks ?? $player?->consecutive_exhaustion_days ?? 0;
                            $fatigueWidth = $player?->is_burned_out ? 100 : min(100, ($consecutiveWeeks / 4) * 100);
                            $fatigueBarColor = $player?->is_burned_out ? 'bg-rose-500 animate-pulse' : ($consecutiveWeeks >= 2 || ($player?->hasAdminClutterPenalty ?? false) ? 'bg-amber-500' : 'bg-emerald-500');
                        @endphp
                        <div class="h-full {{ $fatigueBarColor }} rounded-full transition-all duration-300" style="width: {{ $fatigueWidth }}%"></div>
                    </div>
                    <span class="text-[9px] text-slate-500 dark:text-slate-400 block mt-0.5 truncate max-w-[130px]">
                        @if($player?->is_burned_out)
                            Mandatory Sabbatical
                        @elseif($player?->hasAdminClutterPenalty)
                            Neglected admin backlog
                        @elseif($consecutiveWeeks)
                            {{ $consecutiveWeeks }}w overwork without rest
                        @else
                            Sabbath rhythm active
                        @endif
                    </span>
                </div>

                @if($player?->hasOverseasPrayerShield)
                    <!-- Active Overseas Prayer Shield Indicator -->
                    <div class="border-l border-slate-200 dark:border-slate-800 pl-4 pr-2">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">Prayer Shield:</span>
                            <span class="font-bold text-xs text-indigo-500 ml-2">Active</span>
                        </div>
                        <span class="text-[10px] font-bold text-indigo-500 dark:text-indigo-400 block truncate max-w-[140px]" title="{{ $player->prayerFocusLabel }}">
                            🛡️ {{ $player->prayerFocusLabel }}
                        </span>
                        <span class="text-[9px] text-slate-500 dark:text-slate-400 block mt-0.5">
                            Thru Month {{ $player->prayer_shield_expires_at_month }}
                        </span>
                    </div>
                @endif

                <!-- Daily Real-Life Play Cap (4 Weeks Max) -->
                @php
                    $playedTodayCount = ($player?->isPlayedToday() ?? false) ? ($player->weeks_played_today ?? 0) : 0;
                    $currentWeek = $player?->current_game_week ?? 1;
                    $isFinalWeekOfMonth = $currentWeek >= 4;
                @endphp
                <div class="border-l border-slate-200 dark:border-slate-800 pl-4 pr-2">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="text-slate-600 dark:text-slate-400 font-medium">Played Today:</span>
                        <span class="font-bold {{ $playedTodayCount >= 4 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-slate-200' }} ml-2">
                            {{ $playedTodayCount }} / 4 Weeks
                        </span>
                    </div>
                    <div class="w-28 h-2 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                        <div class="h-full {{ $playedTodayCount >= 4 ? 'bg-amber-500 shadow-sm shadow-amber-400' : 'bg-cyan-500' }} rounded-full transition-all duration-300" style="width: {{ min(100, round(($playedTodayCount / 4) * 100)) }}%"></div>
                    </div>
                    <span class="text-[9px] text-slate-500 dark:text-slate-400 block mt-0.5">Week {{ $currentWeek }} / 4 • New month nightly</span>
                </div>

                <!-- Digital Clock Visualizer (15m Countdown) -->
                <div 
                    wire:key="digital-clock-{{ $player?->current_game_week }}-{{ $player?->weeks_processed_this_month }}-{{ $player?->weeks_played_today }}-{{ ($hasPendingActionsThisWeek ?? false) ? 'pending' : 'idle' }}"
                    x-data="digitalClock({{ max(0, $player?->secondsUntilNextWeeklyTick ?? 900) }}, '{{ $player?->next_weekly_tick_at?->toIso8601String() }}', {{ (!($player?->hasReachedDailyPlayLimit ?? false) && ($player?->weeks_processed_this_month ?? 0) < 4 && ($hasPendingActionsThisWeek ?? false)) ? 'true' : 'false' }})"
                    x-init="init()"
                    class="border-l border-slate-200 dark:border-slate-800 pl-4 flex items-center gap-3"
                >
                    <div>
                        <div class="text-[9px] uppercase font-bold tracking-wider mb-1 flex items-center gap-1.5 {{ ($player?->hasReachedDailyPlayLimit ?? false) ? 'text-amber-600 dark:text-amber-400' : 'text-slate-600 dark:text-slate-400' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ ($player?->hasReachedDailyPlayLimit ?? false) ? 'bg-amber-500' : 'bg-emerald-500 animate-pulse' }}"></span>
                            <span>{{ ($player?->hasReachedDailyPlayLimit ?? false) ? 'Night Rest • 4w Cap' : (($player?->weeks_processed_this_month ?? 0) >= 4 ? 'Month Done' : 'Auto Week Tick (15m)') }}</span>
                        </div>
                        
                        <!-- Digital LED Clock Face -->
                        <div class="led-display bg-black/95 border border-slate-800/90 rounded-xl px-2.5 py-1 flex items-center justify-center shadow-[inset_0_2px_6px_rgba(0,0,0,0.9)]">
                            @if($player?->hasReachedDailyPlayLimit ?? false)
                                <div class="font-mono text-base font-black tracking-widest text-amber-400 led-digit drop-shadow-[0_0_6px_rgba(245,158,11,0.6)]">
                                    <span>4</span><span class="font-bold">:</span><span>4</span>
                                </div>
                            @elseif(($player?->weeks_processed_this_month ?? 0) >= 4)
                                <div class="font-mono text-base font-black tracking-widest text-indigo-400 led-digit drop-shadow-[0_0_6px_rgba(129,140,248,0.6)]">
                                    <span>MONTH</span>
                                </div>
                            @else
                                <div class="font-mono text-base font-black tracking-widest text-emerald-400 led-digit drop-shadow-[0_0_8px_rgba(52,211,153,0.7)] flex items-center">
                                    <span class="tabular-nums" x-text="minutes">14</span>
                                    <span class="font-bold animate-pulse text-emerald-300">:</span>
                                    <span class="tabular-nums" x-text="seconds">59</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Turn Advance / Month Advance Button -->
                    <div class="pt-3.5">
                        @if(($player?->weeks_processed_this_month ?? 0) >= 4)
                            <div class="px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-2 bg-slate-900/90 text-indigo-300 border border-indigo-500/30 shadow-lg" title="All 4 weeks completed for Month {{ $player?->current_game_month ?? 1 }}. The server will resolve this month tonight at midnight.">
                                <span class="text-sm">🌙</span>
                                <div>
                                    <div class="leading-tight">Month {{ $player?->current_game_month ?? 1 }} Complete</div>
                                    <div class="text-[10px] text-slate-400 font-medium">Server resolves at midnight</div>
                                </div>
                            </div>
                        @else
                            <button 
                                type="button" 
                                wire:click="advanceWeek(true)"
                                wire:loading.attr="disabled"
                                @disabled($player?->hasReachedDailyPlayLimit ?? false)
                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-md cursor-pointer {{ ($player?->hasReachedDailyPlayLimit ?? false) ? 'bg-slate-900 text-slate-500 border border-slate-800 cursor-not-allowed' : 'bg-gradient-to-r from-emerald-600 to-indigo-600 hover:from-emerald-500 hover:to-indigo-500 text-white border border-emerald-400/40 shadow-emerald-950/40 hover:scale-[1.02] active:scale-[0.98]' }}"
                                title="{{ ($player?->hasReachedDailyPlayLimit ?? false) ? 'Daily limit of 4 weeks reached. Next month starts tonight!' : 'Manually advance to the next game week tick now' }}"
                            >
                                <span wire:loading.remove wire:target="advanceWeek,advanceDay">⏭️</span>
                                <span wire:loading wire:target="advanceWeek,advanceDay" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                <span wire:loading.remove wire:target="advanceWeek,advanceDay">
                                    @if($player?->hasReachedDailyPlayLimit ?? false)
                                        Daily Cap (4/4 Weeks)
                                    @elseif($isFinalWeekOfMonth)
                                        Complete Week 4
                                    @else
                                        Turn to Week {{ $currentWeek + 1 }}
                                    @endif
                                </span>
                                <span wire:loading wire:target="advanceWeek,advanceDay">Advancing...</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            @if($player?->isLanguageTrainingActive)
                <div class="w-full mt-3 p-3.5 rounded-2xl bg-gradient-to-r from-indigo-500/10 via-purple-500/10 to-emerald-500/10 border border-indigo-500/30 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-3">
                        <span class="text-2xl">📚</span>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-900 dark:text-white">
                                    Intensive Japanese Language School Foundation
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 border border-indigo-300 dark:border-indigo-800">
                                    Month {{ $player->languageTrainingCurrentMonthNumber }} of 4 ({{ $player->languageTrainingMonthsRemaining }}m remaining)
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">
                                70% Bandwidth Dedicated: <strong class="text-indigo-600 dark:text-indigo-400">Japanese Language Studies ({{ $player->languageSchoolWeeklyAp }} AP)</strong>. 30% AP ({{ $player->action_points }} AP) available for field actions.
                            </p>
                        </div>
                    </div>
                    <div class="shrink-0 flex items-center gap-1.5 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                        <span>✨ Building Cultural Trust &amp; 411 Mastery</span>
                    </div>
                </div>
            @elseif($player?->hasLanguageBarrierHandicap)
                <div class="w-full mt-3 p-3.5 rounded-2xl bg-gradient-to-r from-amber-500/10 via-rose-500/10 to-amber-500/10 border border-amber-500/30 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-3">
                        <span class="text-2xl">⚠️</span>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-amber-700 dark:text-amber-300">
                                    Language &amp; Cultural Barrier Handicap Active
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                                    -{{ \App\Models\User::LANGUAGE_BARRIER_AP_PENALTY }} AP Effort Friction Penalty
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">
                                Operating without Japanese Language School Foundation. Actions take extra effort and time, reducing weekly received AP to <strong class="text-amber-600 dark:text-amber-400">{{ $player->availableFieldWeeklyAp }} AP</strong> (instead of {{ $player->weekly_action_points ?: 21 }} AP).
                            </p>
                        </div>
                    </div>
                    <div class="shrink-0 flex items-center gap-2">
                        <button 
                            type="button" 
                            wire:click="$dispatch('open-host-welcome-modal')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-500 text-white shadow-sm transition cursor-pointer flex items-center gap-1.5"
                        >
                            <span>🗾</span>
                            <span>Host Orientation</span>
                        </button>
                    </div>
                </div>
            @elseif($player?->language_training_completed)
                <div class="w-full mt-3 p-3 rounded-2xl bg-gradient-to-r from-emerald-500/10 to-teal-500/10 border border-emerald-500/30 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xl">🎓</span>
                        <div>
                            <span class="font-bold text-emerald-700 dark:text-emerald-300">Language &amp; L1 Certified</span>
                            <span class="text-[11px] text-slate-600 dark:text-slate-400 ml-1.5">• Full unhindered 100% AP restored (0 cultural barrier handicap).</span>
                        </div>
                    </div>
                    <span class="text-[10px] font-black px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300">
                        Foundation Complete
                    </span>
                </div>
            @endif
        </div>
    </div>

    <!-- Action HQ Mode / Sub-Menu Navigation Switcher -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-2 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl mb-4 shadow-sm">
        <div class="flex items-center gap-2 flex-wrap">
            <!-- Sub-tab 1: Field Actions (Steps 1, 2, 3) -->
            <button 
                type="button" 
                wire:click="setHqSubView('planner')" 
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $hqSubView === 'planner' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30 ring-2 ring-indigo-400/40' : 'bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/80' }}"
            >
                <span class="text-base">🎯</span>
                <span class="tracking-wide">Field Actions (Steps 1–3)</span>
                @if($queuedActions->count() > 0)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $hqSubView === 'planner' ? 'bg-indigo-800 text-white' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' }}">
                        {{ $queuedActions->count() }} queued
                    </span>
                @endif
            </button>

            <!-- Sub-tab 2: Spiritual Rhythms & Movement Retreats -->
            <button 
                type="button" 
                wire:click="setHqSubView('rhythms')" 
                class="px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $hqSubView === 'rhythms' ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30 ring-2 ring-indigo-400/40' : 'bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/80' }}"
            >
                <span class="text-base">🕊️</span>
                <span class="tracking-wide">Spiritual Rhythms &amp; Retreats</span>
                @if($isDayBlocked)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/40 flex items-center gap-1 animate-pulse">
                        <span>⛔</span>
                        <span>Active</span>
                    </span>
                @else
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $hqSubView === 'rhythms' ? 'bg-indigo-800 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                        5 Rhythms
                    </span>
                @endif
            </button>
        </div>

        @if($isDayBlocked)
            <!-- Compact Active Retreat Indicator in Sub-Menu -->
            <div class="hidden sm:flex items-center gap-2 px-3 py-1 rounded-xl bg-amber-50 text-amber-900 border border-amber-200 dark:bg-amber-950/60 dark:border-amber-800/60 dark:text-amber-300 text-xs">
                <span>{{ $activeWorkerRhythm?->action_type?->icon() ?? '🕊️' }}</span>
                <span class="font-bold truncate max-w-[200px]">Today: {{ $activeWorkerRhythm?->actionTitle ?? 'Worker Rhythm' }}</span>
                @if($hqSubView === 'planner')
                    <button 
                        type="button" 
                        wire:click="setHqSubView('rhythms')" 
                        class="text-[11px] underline font-bold hover:text-amber-950 dark:hover:text-white cursor-pointer ml-1"
                    >
                        Details →
                    </button>
                @endif
            </div>
        @endif
    </div>

    @if($hqSubView === 'rhythms')
        <!-- Dedicated Sub-View: Worker Spiritual Rhythms & Movement Retreats -->
        <div class="bg-white dark:bg-slate-900/80 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm dark:shadow-xl mb-4 transition-all space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-slate-200 dark:border-slate-800/80">
                <div class="flex items-center gap-2.5">
                    <span class="text-2xl">🕊️</span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-black text-slate-900 dark:text-white uppercase tracking-wider">
                                Worker Spiritual Rhythms &amp; Strategy Retreats
                            </h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-300 dark:bg-indigo-950/90 dark:text-indigo-300 dark:border-indigo-700/60">
                                Time-Blocking Rest &amp; Strategy
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                            Gain points and spiritual renewal through mentoring, sabbath, fasting retreats, and NPL mid-level strategy conferences. These activities block time for all other actions.
                        </p>
                    </div>
                </div>

                <button 
                    type="button" 
                    wire:click="setHqSubView('planner')"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white transition flex items-center gap-1.5 cursor-pointer shadow"
                >
                    <span>➔</span>
                    <span>Back to Field Actions (Steps 1–3)</span>
                </button>
            </div>

            @if($player?->hasCompletedMonth)
                <div class="p-3.5 rounded-xl bg-indigo-50 dark:bg-slate-900 border border-indigo-200 dark:border-indigo-800/60 flex items-center gap-3">
                    <span class="text-2xl">🌙</span>
                    <div>
                        <div class="text-xs font-bold text-slate-900 dark:text-white">
                            Month {{ $player?->current_game_month ?? 1 }} Complete (All 4 Weeks Resolved)
                        </div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                            All 4 weekly turns have completed for this month. New spiritual rhythms and retreats can be scheduled when Month {{ ($player?->current_game_month ?? 1) + 1 }} begins tonight at midnight!
                        </p>
                    </div>
                </div>
            @endif

            <!-- Active Retreat Notice Banner if currently time-blocked -->
            @if($isDayBlocked && $activeWorkerRhythm)
                <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-gradient-to-r dark:from-amber-950/40 dark:via-indigo-950/40 dark:to-slate-900 border border-amber-200 dark:border-amber-700/50 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2.5">
                        <span class="text-2xl">{{ $activeWorkerRhythm->action_type->icon() }}</span>
                        <div>
                            <div class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <span>Currently Active This Week: {{ $activeWorkerRhythm->actionTitle }}</span>
                                <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400">+{{ $activeWorkerRhythm->action_type->rhythmPoints() }} pts upon week advance</span>
                            </div>
                            <p class="text-[11px] text-amber-900 dark:text-amber-200/90 mt-0.5">
                                Week {{ $player?->current_game_week ?? 1 }} is reserved. All other field actions are blocked until this rhythm completes or is cancelled.
                            </p>
                        </div>
                    </div>
                    <button 
                        type="button" 
                        wire:click="cancelAction({{ $activeWorkerRhythm->id }})"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold text-rose-700 hover:text-rose-900 bg-rose-100 hover:bg-rose-200 border border-rose-300 dark:text-rose-300 dark:bg-rose-950/60 dark:hover:bg-rose-900/80 dark:border-rose-800 transition cursor-pointer"
                        title="Cancel rhythm and unblock week"
                    >
                        Cancel Rhythm ✕
                    </button>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-1">
                @foreach($workerRhythmStatuses as $key => $status)
                    @php
                        $actionEnum = $status['actionType'];
                    @endphp
                    <div class="p-4 rounded-2xl border flex flex-col justify-between transition-all {{ $status['active'] ? 'bg-indigo-50 border-2 border-indigo-400 dark:bg-indigo-950/40 dark:border-indigo-500/60 shadow-md ring-1 ring-indigo-400/50 dark:ring-indigo-500/40' : 'bg-white dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700 shadow-sm' }}">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-2xl">{{ $actionEnum->icon() }}</span>
                                    <div>
                                        <h4 class="text-xs font-bold text-slate-950 dark:text-white leading-tight">
                                            {{ $actionEnum->label() }}
                                        </h4>
                                        <span class="text-[10px] text-slate-600 dark:text-slate-400 font-medium block">
                                            {{ $actionEnum->labelJa() }}
                                        </span>
                                    </div>
                                </div>
                                @if(($status['ap_cost'] ?? 0) > 0)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $status['active'] ? 'bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800' : 'bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-950/70 dark:text-amber-300 dark:border-amber-800/60' }}">
                                        ⚡ {{ $status['ap_cost'] }} AP
                                    </span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $status['active'] ? 'bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800' : 'bg-indigo-100 text-indigo-800 border border-indigo-300 dark:bg-indigo-950/70 dark:text-indigo-300 dark:border-indigo-800/60' }}">
                                        1 Week Block
                                    </span>
                                @endif
                            </div>

                            <!-- Rewards & Duration Pills -->
                            <div class="flex items-center gap-1.5 mt-2.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-300 dark:border-emerald-800/60">
                                    🏆 +{{ $status['points'] }} Points
                                </span>
                                @if($key === 'sabbath_rest')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-950/70 dark:text-amber-300 dark:border-amber-800/60">
                                        🛡️ Clears Exhaustion
                                    </span>
                                @elseif($key === 'receive_mentoring')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-300 dark:bg-indigo-950/70 dark:text-indigo-300 dark:border-indigo-800/60">
                                        🤝 Senior Debrief
                                    </span>
                                @elseif($key === 'supporter_letter_admin')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-100 text-cyan-800 border border-cyan-300 dark:bg-cyan-950/70 dark:text-cyan-300 dark:border-cyan-800/60">
                                        ✉️ Supporter Care &amp; Admin
                                    </span>
                                @endif
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-900 dark:text-slate-400 dark:border-slate-800">
                                    {{ in_array($key, ['fasting_retreat', 'midlevel_conference']) ? 'Max 1/mo' : 'Max 1/wk' }}
                                </span>
                            </div>

                            <p class="text-[11px] text-slate-700 dark:text-slate-300 mt-2.5 leading-relaxed font-normal">
                                @if($key === 'midlevel_conference')
                                    A problem-solving and strategy retreat for active movement practitioners rather than an introductory training session.
                                @else
                                    {{ $actionEnum->description() }}
                                @endif
                            </p>
                        </div>

                        <div class="mt-3.5 pt-2.5 border-t border-slate-200 dark:border-slate-800/80">
                            @if($status['active'])
                                <div class="w-full py-1.5 px-3 rounded-lg text-center text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800 flex items-center justify-center gap-1.5">
                                    <span>✓</span>
                                    <span>Scheduled for This Week</span>
                                </div>
                            @elseif($status['eligible'])
                                <button 
                                    type="button" 
                                    wire:click="scheduleWorkerRhythm('{{ $actionEnum->value }}')"
                                    wire:loading.attr="disabled"
                                    class="w-full py-2 px-3 rounded-lg text-xs font-bold bg-indigo-600 hover:bg-indigo-500 active:scale-[0.98] text-white shadow-md shadow-indigo-600/20 dark:shadow-indigo-950 transition cursor-pointer flex items-center justify-center gap-1.5"
                                >
                                    <span wire:loading.remove wire:target="scheduleWorkerRhythm('{{ $actionEnum->value }}')">
                                        <span>🗓️</span>
                                        <span>Schedule (Week {{ $player?->current_game_week ?? 1 }})</span>
                                    </span>
                                    <span wire:loading wire:target="scheduleWorkerRhythm('{{ $actionEnum->value }}')" class="flex items-center gap-1">
                                        <span class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                        <span>Scheduling...</span>
                                    </span>
                                </button>
                            @else
                                @if(in_array($key, ['fasting_retreat', 'midlevel_conference']) && ($status['hasExistingActions'] ?? false) && !($status['isMonthComplete'] ?? false) && !$isDayBlocked)
                                    <button 
                                        type="button" 
                                        wire:click="dedicateWeekToRhythm('{{ $actionEnum->value }}')"
                                        wire:loading.attr="disabled"
                                        class="w-full py-1.5 px-3 rounded-lg text-[11px] font-bold bg-amber-600 hover:bg-amber-500 text-white shadow-md transition cursor-pointer text-center"
                                        title="Clear and refund all scheduled actions this week to dedicate the entire week to {{ $actionEnum->label() }}"
                                    >
                                        <span wire:loading.remove wire:target="dedicateWeekToRhythm('{{ $actionEnum->value }}')">
                                            <span>⚡ Dedicate Week (Clear Actions)</span>
                                        </span>
                                        <span wire:loading wire:target="dedicateWeekToRhythm('{{ $actionEnum->value }}')" class="flex items-center justify-center gap-1">
                                            <span class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                            <span>Dedicating...</span>
                                        </span>
                                    </button>
                                @else
                                    <button 
                                        type="button" 
                                        disabled
                                        class="w-full py-1.5 px-3 rounded-lg text-[11px] font-medium bg-slate-100 text-slate-500 border border-slate-200 dark:bg-slate-900 dark:text-slate-500 dark:border-slate-800/80 cursor-not-allowed text-center truncate"
                                        title="{{ $status['reason'] }}"
                                    >
                                        {{ $status['reason'] ?? 'Unavailable' }}
                                    </button>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <!-- Planner Sub-View: Field Actions (Steps 1, 2, 3) -->
        @if($isDayBlocked && $activeWorkerRhythm)
            <div class="mb-3 p-3 rounded-xl bg-amber-50 dark:bg-gradient-to-r dark:from-amber-950/40 dark:via-indigo-950/20 dark:to-slate-900 border border-amber-200 dark:border-amber-700/60 flex items-center justify-between gap-3 text-xs text-amber-900 dark:text-amber-300 flex-wrap">
                <div class="flex items-center gap-2">
                    <span class="text-base">{{ $activeWorkerRhythm->action_type?->icon() ?? '⛔' }}</span>
                    <span><strong class="text-slate-900 dark:text-white">Week {{ $player?->current_game_week ?? 1 }} is reserved for {{ $activeWorkerRhythm->actionTitle }}.</strong> Field actions cannot be scheduled this week. Advance to the next week to resolve and gain points!</span>
                </div>
                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        wire:click="setHqSubView('rhythms')"
                        class="text-xs font-bold text-amber-900 hover:text-amber-950 dark:text-amber-200 dark:hover:text-white px-2.5 py-1 rounded-lg bg-amber-200/80 hover:bg-amber-300 dark:bg-amber-900/60 dark:hover:bg-amber-800 transition cursor-pointer"
                    >
                        View Rhythms ➔
                    </button>
                    <button 
                        type="button" 
                        wire:click="cancelAction({{ $activeWorkerRhythm->id }})"
                        class="text-xs font-bold text-rose-700 hover:text-rose-900 px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 border border-rose-300 dark:border-rose-800 dark:text-rose-300 dark:bg-rose-950/60 dark:hover:bg-rose-900 transition cursor-pointer"
                    >
                        Cancel Rhythm ✕
                    </button>
                </div>
            </div>
        @endif

    <!-- Mobile Step Funnel Navigation Bar (Visible only on mobile/tablet, hidden on lg screens) -->
    <div class="block lg:hidden bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2 shadow-md mb-2">
        <div class="flex items-center justify-between gap-1.5">
            <!-- Step 1 Button: Ward -->
            <button 
                type="button" 
                @click="mobileStep = 1; $wire.setMobileStep(1)"
                class="flex-1 py-2 px-1.5 rounded-xl text-center transition-all flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                :class="mobileStep === 1 ? 'bg-indigo-600 text-white shadow-md font-bold ring-2 ring-indigo-400' : 'bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white border border-slate-200 dark:border-slate-700'"
            >
                <span class="text-[9px] uppercase tracking-wider flex items-center gap-1 opacity-90">
                    <span class="w-3.5 h-3.5 rounded-full inline-flex items-center justify-center text-[8px] font-bold" :class="mobileStep === 1 ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300'">1</span>
                    <span>Ward</span>
                </span>
                <span class="text-xs font-bold truncate max-w-[95px]">
                    {{ $selectedWard?->name ? str_replace('-ku', '', $selectedWard->name) : 'Pick' }}
                </span>
            </button>

            <span class="text-slate-400 dark:text-slate-600 text-xs font-bold">➔</span>

            <!-- Step 2 Button: Residents -->
            <button 
                type="button" 
                @click="mobileStep = 2; $wire.setMobileStep(2)"
                class="flex-1 py-2 px-1.5 rounded-xl text-center transition-all flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                :class="mobileStep === 2 ? 'bg-indigo-600 text-white shadow-md font-bold ring-2 ring-indigo-400' : 'bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white border border-slate-200 dark:border-slate-700'"
            >
                <span class="text-[9px] uppercase tracking-wider flex items-center gap-1 opacity-90">
                    <span class="w-3.5 h-3.5 rounded-full inline-flex items-center justify-center text-[8px] font-bold" :class="mobileStep === 2 ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300'">2</span>
                    <span>People</span>
                </span>
                <span class="text-xs font-bold truncate max-w-[95px]">
                    @if($selectedNpc)
                        {{ $selectedNpc->displayName }}
                    @else
                        {{ $npcs->count() }} Residents
                    @endif
                </span>
            </button>

            <span class="text-slate-400 dark:text-slate-600 text-xs font-bold">➔</span>

            <!-- Step 3 Button: Action & Queue -->
            <button 
                type="button" 
                @click="mobileStep = 3; $wire.setMobileStep(3)"
                class="flex-1 py-2 px-1.5 rounded-xl text-center transition-all flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                :class="mobileStep === 3 ? 'bg-indigo-600 text-white shadow-md font-bold ring-2 ring-indigo-400' : 'bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:text-slate-950 dark:hover:text-white border border-slate-200 dark:border-slate-700'"
            >
                <span class="text-[9px] uppercase tracking-wider flex items-center gap-1 opacity-90">
                    <span class="w-3.5 h-3.5 rounded-full inline-flex items-center justify-center text-[8px] font-bold" :class="mobileStep === 3 ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300'">3</span>
                    <span>Queue</span>
                </span>
                <span class="text-xs font-bold truncate max-w-[95px]" :class="mobileStep === 3 ? 'text-amber-200' : 'text-amber-600 dark:text-amber-400'">
                    {{ $player->action_points ?? 12 }} AP left
                </span>
            </button>
        </div>
    </div>

    @if($player?->is_burned_out)
        <div class="mb-5 p-5 rounded-3xl bg-rose-950/80 border border-rose-800 shadow-2xl space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="text-3xl animate-bounce">🚨</span>
                    <div>
                        <h3 class="text-sm md:text-base font-black text-rose-200">Severe Ministry Burnout — Mandatory 3-Month Sabbatical Leave</h3>
                        <p class="text-xs text-rose-300/80">
                            You worked to total exhaustion without observing weekly Sabbath rest, draining all your AP for 5 consecutive days.
                        </p>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-xl text-xs font-black bg-rose-900 text-rose-100 border border-rose-600 shadow-md">
                    {{ $player?->burnoutMonthsRemaining($player?->current_game_month) }} Month(s) Remaining
                </span>
            </div>
            <p class="text-xs text-slate-300 leading-relaxed">
                All field ministry and training scheduling are suspended to allow physical, emotional, and spiritual recovery until <strong>Month {{ $player?->burned_out_until_game_month }}</strong>. You can advance game months to complete your mandatory sabbatical rest.
            </p>
        </div>
    @endif

    <!-- Desktop 3-Step Guided Workflow Bar (Visible on lg screens) -->
    <div class="hidden lg:grid grid-cols-12 gap-5 mb-1">
        <!-- Step 1: District -->
        <div class="col-span-3 px-3.5 py-2.5 rounded-2xl bg-white dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800/90 flex items-center justify-between text-xs shadow-sm">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white font-extrabold text-[11px] flex items-center justify-center shadow-sm">1</span>
                <div>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400 uppercase tracking-wider block font-semibold leading-none">Step 1</span>
                    <span class="font-bold text-slate-900 dark:text-white leading-tight">Pick District</span>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-indigo-700 border border-slate-200 dark:bg-slate-950 dark:text-indigo-300 dark:border-slate-800 truncate max-w-[100px]">
                {{ $selectedWard?->name ?? 'Select Ward' }}
            </span>
        </div>

        <!-- Step 2: Seeker / Resident -->
        <div id="step-2-breadcrumb" class="scroll-mt-28 col-span-4 px-3.5 py-2.5 rounded-2xl bg-white dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800/90 flex items-center justify-between text-xs shadow-sm">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white font-extrabold text-[11px] flex items-center justify-center shadow-sm">2</span>
                <div>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400 uppercase tracking-wider block font-semibold leading-none">Step 2</span>
                    <span class="font-bold text-slate-900 dark:text-white leading-tight">Pick Resident / Seeker</span>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-indigo-700 border border-slate-200 dark:bg-slate-950 dark:text-indigo-300 dark:border-slate-800 truncate max-w-[130px]">
                {{ $selectedNpc?->displayName ?? 'Ward-wide Action' }}
            </span>
        </div>

        <!-- Step 3: Action & Queue -->
        <div class="col-span-5 px-3.5 py-2.5 rounded-2xl bg-white dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800/90 flex items-center justify-between text-xs shadow-sm">
            <div class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white font-extrabold text-[11px] flex items-center justify-center shadow-sm">3</span>
                <div>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400 uppercase tracking-wider block font-semibold leading-none">Step 3 • Action HQ</span>
                    @if($player?->hasCompletedMonth)
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 leading-tight">Month {{ $player?->current_game_month ?? 1 }} Complete</span>
                    @else
                        <span class="font-bold text-slate-900 dark:text-white leading-tight">Queue for Week {{ $player?->current_game_week ?? 1 }}</span>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-amber-800 border border-slate-200 dark:bg-slate-950 dark:text-amber-300 dark:border-slate-800">
                    ⚡ {{ $player?->action_points ?? 0 }} AP Available
                </span>
            </div>
        </div>
    </div>

    <!-- Main Planning Grid (3 Columns on Desktop, Step-Focused on Mobile) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Column 1: Nagoya 16 Wards Interactive Map (lg:col-span-3) -->
        <div 
            class="lg:col-span-3 bg-white dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800/80 rounded-2xl p-4 shadow-lg flex-col h-[660px] sm:h-[700px] lg:h-[780px] xl:h-[840px] relative"
            :class="mobileStep === 1 ? 'flex' : 'hidden lg:flex'"
            x-data="{ hoveredWard: null }"
        >
            <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-1.5">
                    <span class="text-sm">🗺️</span>
                    <h3 class="text-xs font-bold text-slate-800 dark:text-slate-300 uppercase tracking-wider">
                        Pick District Map
                    </h3>
                </div>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">{{ $wards->count() }} wards</span>
            </div>

            <!-- Interactive Nagoya 16-Ward Clickable SVG Map -->
            <div class="relative flex-1 min-h-0 rounded-2xl overflow-hidden bg-slate-950 border border-slate-800 shadow-inner flex items-center justify-center p-1.5">
                <svg
                    viewBox="0 0 {{ $wardMapData['width'] }} {{ $wardMapData['height'] }}"
                    class="w-full h-full select-none"
                    role="img"
                    aria-label="Interactive Nagoya 16 Wards District Picker Map"
                >
                    <defs>
                        <filter id="selectedWardGlow" x="-20%" y="-20%" width="140%" height="140%">
                            <feGaussianBlur stdDeviation="3" result="blur"/>
                            <feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>
                        </filter>
                    </defs>

                    <!-- Subtle background grid -->
                    @for($gx = 40; $gx < $wardMapData['width']; $gx += 48)
                        <line x1="{{ $gx }}" y1="0" x2="{{ $gx }}" y2="{{ $wardMapData['height'] }}" stroke="#1e293b" stroke-width="0.6" stroke-dasharray="3,4" />
                    @endfor
                    @for($gy = 40; $gy < $wardMapData['height']; $gy += 48)
                        <line x1="0" y1="{{ $gy }}" x2="{{ $wardMapData['width'] }}" y2="{{ $gy }}" stroke="#1e293b" stroke-width="0.6" stroke-dasharray="3,4" />
                    @endfor

                    @php
                        $wardsById = $wards->keyBy('id');
                    @endphp

                    @foreach($wardMapData['wards'] as $w)
                        @php
                            $wardModel = $wardsById->get($w['id']);
                            $isSelected = $selectedWardId === $w['id'];
                            $isHome = $player && $player->home_ward_id === $w['id'];
                            $hasCoworkers = ($residentMissionariesByWard->get($w['id']) ?? collect())->contains(fn($u) => $u->id !== $player?->id);
                            $isOpen = $w['openness'] >= 40;
                            $fill = $isSelected
                                ? '#4f46e5'
                                : ($isOpen ? '#065f46' : '#1e293b');
                            $stroke = $isSelected
                                ? '#a5b4fc'
                                : ($isOpen ? '#10b981' : '#475569');
                            $shortName = str_replace('-ku', '', $w['name']);
                        @endphp
                        <g
                            wire:key="ward-map-poly-{{ $w['id'] }}"
                            wire:click="selectWard({{ $w['id'] }})"
                            @click="mobileStep = 2"
                            @mouseenter="hoveredWard = {{ \Illuminate\Support\Js::from([
                                'name' => $w['name'],
                                'name_ja' => $w['name_ja'],
                                'openness' => $w['openness'],
                                'poverty' => $w['poverty'],
                                'isHome' => $isHome,
                                'distKm' => ($player && $wardModel) ? $player->distanceToWard($wardModel) : 0,
                                'transitAp' => ($player && $wardModel) ? $player->commuteApCostForWard($wardModel) : 0,
                            ]) }}"
                            @mouseleave="hoveredWard = null"
                            class="cursor-pointer transition-opacity duration-150 hover:opacity-95"
                            @if($isSelected) filter="url(#selectedWardGlow)" @endif
                        >
                            @foreach($w['polygons'] as $polyPoints)
                                <polygon
                                    points="{{ $polyPoints }}"
                                    fill="{{ $fill }}"
                                    fill-opacity="{{ $isSelected ? '0.88' : '0.68' }}"
                                    stroke="{{ $stroke }}"
                                    stroke-width="{{ $isSelected ? '2.2' : '1.1' }}"
                                    stroke-linejoin="round"
                                    class="transition-all duration-150 hover:fill-indigo-500/80 hover:stroke-indigo-300"
                                />
                            @endforeach

                            <text
                                x="{{ $w['cx'] }}"
                                y="{{ $w['cy'] }}"
                                text-anchor="middle"
                                dominant-baseline="middle"
                                font-family="ui-sans-serif, system-ui, sans-serif"
                                font-size="{{ $isSelected ? '9.5' : '8' }}"
                                font-weight="{{ $isSelected ? '800' : '700' }}"
                                fill="{{ $isSelected ? '#ffffff' : '#e2e8f0' }}"
                                class="pointer-events-none"
                            >
                                {{ $shortName }}
                            </text>

                            @if($isHome)
                                <text
                                    x="{{ $w['cx'] }}"
                                    y="{{ $w['cy'] - 10 }}"
                                    text-anchor="middle"
                                    font-size="9"
                                    class="pointer-events-none"
                                >🏡</text>
                            @elseif($hasCoworkers)
                                <circle
                                    cx="{{ $w['cx'] }}"
                                    cy="{{ $w['cy'] - 9 }}"
                                    r="3"
                                    fill="#818cf8"
                                    stroke="#ffffff"
                                    stroke-width="0.9"
                                    class="pointer-events-none"
                                />
                            @endif
                        </g>
                    @endforeach
                </svg>

                <!-- Floating Map Legend -->
                <div class="pointer-events-none absolute top-2 left-2 flex flex-col gap-1 bg-slate-900/85 backdrop-blur px-2 py-1.5 rounded-xl border border-slate-800 text-[9px] text-slate-300">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm bg-indigo-600 border border-indigo-300 inline-block"></span>
                        <span>Selected</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-sm bg-emerald-800 border border-emerald-500 inline-block"></span>
                        <span>40%+ Open</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span>🏡</span>
                        <span>Home</span>
                    </div>
                </div>
            </div>

            <!-- Hovered / Selected Ward Details Card -->
            @php
                $selectedIsHome = $player && $selectedWard && $player->home_ward_id === $selectedWard->id;
                $selectedDistKm = ($player && $selectedWard) ? $player->distanceToWard($selectedWard) : 0.0;
                $selectedTransitAp = ($player && $selectedWard) ? $player->commuteApCostForWard($selectedWard) : 0;
                $selectedCoworkers = $selectedWard
                    ? ($residentMissionariesByWard->get($selectedWard->id) ?? collect())->filter(fn($u) => $u->id !== $player?->id)
                    : collect();
            @endphp

            <div class="mt-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 text-xs space-y-1.5">
                <template x-if="hoveredWard">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-indigo-700 dark:text-indigo-300" x-text="hoveredWard.name + ' (' + hoveredWard.name_ja + ')'"></span>
                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-900 dark:bg-emerald-950/80 dark:text-emerald-300" x-text="hoveredWard.openness + '% Open'"></span>
                        </div>
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-2">
                            <span x-show="hoveredWard.isHome">🏡 Your Home Base</span>
                            <span x-show="!hoveredWard.isHome" x-text="hoveredWard.distKm + ' km' + (hoveredWard.transitAp > 0 ? ' (+' + hoveredWard.transitAp + ' AP)' : ' (0 AP)')"></span>
                            <span x-show="hoveredWard.poverty >= 50" class="text-rose-600 dark:text-rose-400 font-semibold">• High Need 🍲</span>
                        </div>
                    </div>
                </template>

                <template x-if="!hoveredWard">
                    <div>
                        @if($selectedWard)
                            <div class="flex items-center justify-between gap-2">
                                <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                    <span>📍 {{ $selectedWard->name }}</span>
                                    <span class="text-slate-500 dark:text-slate-400 font-normal text-[11px]">({{ $selectedWard->name_ja }})</span>
                                    @if($selectedIsHome)
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-500/20 dark:text-amber-300">🏡 Home</span>
                                    @endif
                                </div>
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded {{ $selectedWard->spiritual_openness >= 40 ? 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950/70 dark:text-emerald-400' : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ $selectedWard->spiritual_openness }}% Open
                                </span>
                            </div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-2 flex-wrap">
                                @if(! $selectedIsHome && $player?->home_ward_id)
                                    <span>{{ $selectedDistKm }} km {{ $selectedTransitAp > 0 ? "(+{$selectedTransitAp} AP)" : '(0 AP)' }}</span>
                                @endif
                                @if($selectedCoworkers->isNotEmpty())
                                    <span class="text-indigo-600 dark:text-indigo-300 font-semibold">🏠 {{ $selectedCoworkers->count() }} co-worker{{ $selectedCoworkers->count() > 1 ? 's' : '' }}</span>
                                @endif
                                @if($selectedWard->poverty_need_index >= 50)
                                    <span class="text-rose-600 dark:text-rose-400 font-semibold">High Need 🍲</span>
                                @endif
                            </div>
                        @else
                            <div class="text-slate-500 dark:text-slate-400">Click any ward on the map to select it.</div>
                        @endif
                    </div>
                </template>

                <!-- Quick Ward Select Dropdown for precision / accessibility -->
                <div class="pt-1.5 border-t border-slate-200/80 dark:border-slate-800/80">
                    <select
                        aria-label="Quick select Nagoya ward"
                        wire:change="selectWard($event.target.value)"
                        class="w-full rounded-lg bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-[11px] font-medium text-slate-800 dark:text-slate-200 px-2 py-1 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        @foreach($wards as $ward)
                            @php
                                $wardCoworkersCount = ($residentMissionariesByWard->get($ward->id) ?? collect())->filter(fn($u) => $u->id !== $player?->id)->count();
                            @endphp
                            <option value="{{ $ward->id }}" @selected($selectedWardId === $ward->id)>
                                {{ $ward->name }} ({{ $ward->name_ja }}) — {{ $ward->spiritual_openness }}% Open{{ $wardCoworkersCount > 0 ? " • 🏠 {$wardCoworkersCount} ".Str::plural('co-worker', $wardCoworkersCount) : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Mobile Quick Advance Footer -->
            <div class="mt-3 pt-2 border-t border-slate-200 dark:border-slate-800/80 flex items-center justify-between text-xs lg:hidden">
                <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Selected: <strong class="text-slate-900 dark:text-white">{{ $selectedWard?->name }}</strong></span>
                <button 
                    type="button"
                    @click="mobileStep = 2; $wire.setMobileStep(2)"
                    class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition flex items-center gap-1 shadow shrink-0"
                >
                    <span>View People</span>
                    <span>➔</span>
                </button>
            </div>
        </div>

        <!-- Column 2: Ward Residents / NPCs (lg:col-span-4) -->
        <div 
            id="step-2-box"
            class="scroll-mt-28 lg:col-span-4 bg-white dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800/80 rounded-2xl p-4 shadow-lg flex-col h-[660px] sm:h-[700px] lg:h-[780px] xl:h-[840px] relative"
            :class="mobileStep === 2 ? 'flex' : 'hidden lg:flex'"
        >
            <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-slate-200 dark:border-slate-800">
                <div>
                    <div class="flex items-center gap-2">
                        <button 
                            type="button" 
                            @click="mobileStep = 1; $wire.setMobileStep(1)"
                            class="lg:hidden text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 dark:hover:text-indigo-300 text-xs font-bold flex items-center gap-0.5"
                            title="Switch Ward"
                        >
                            <span>‹</span>
                            <span>Wards</span>
                        </button>
                        <h3 class="text-xs font-bold text-slate-800 dark:text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                            <span>👥</span>
                            <span>{{ $selectedWard?->name ?? 'Ward' }} Residents</span>
                        </h3>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $npcs->count() }} simulated residents</p>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-950/80 dark:text-indigo-300 dark:border-indigo-700/60 flex items-center gap-1 shadow-sm">
                        <span class="animate-pulse">↕</span>
                        <span>Scrollable</span>
                    </span>
                    @if($selectedWard && $selectedWard->poverty_need_index >= 50)
                        <span class="px-2 py-0.5 rounded text-[10px] bg-rose-100 text-rose-800 border border-rose-300 dark:bg-rose-950 dark:text-rose-300 dark:border-rose-800 font-bold">
                            Urgent Mercy Hub
                        </span>
                    @endif
                </div>
            </div>

            <!-- Home Base & Relocation Banner -->
            @if($selectedWard)
                @php
                    $coLaborersInWard = ($residentMissionariesByWard->get($selectedWard->id) ?? collect())->filter(fn($u) => $u->id !== $player?->id);
                @endphp
                <div class="mb-2 p-2.5 rounded-xl border {{ $isHomeWard ? 'bg-amber-50 border-amber-300 text-amber-900 dark:bg-amber-950/30 dark:border-amber-500/50 dark:text-amber-200' : 'bg-slate-50 border-slate-200 text-slate-800 dark:bg-slate-950/60 dark:border-slate-800 dark:text-slate-300' }} text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            @if($isHomeWard)
                                <div class="font-bold flex items-center gap-1.5 text-amber-900 dark:text-amber-300 text-xs">
                                    <span>🏡</span>
                                    <span>Your Home Base & Residence</span>
                                </div>
                                <div class="text-[10px] text-amber-800 dark:text-amber-300 mt-0.5 leading-tight">
                                    Embedded Neighbor: 0 min commute • <strong>+25% Trust & Rapid Follow-up Bonus</strong>
                                </div>
                            @else
                                <div class="font-semibold flex items-center gap-1.5 text-slate-900 dark:text-white text-xs">
                                    <span>{{ $commuteApCost > 0 ? '🚆' : '🚇' }}</span>
                                    <span>{{ $commuteDistanceKm }} km from Home ({{ $player?->homeWard?->name ?? 'Nagoya' }})</span>
                                    @if($commuteApCost > 0)
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950 dark:text-amber-400 dark:border-amber-800">
                                            +{{ $commuteApCost }} AP Commute
                                        </span>
                                    @else
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-medium bg-emerald-100 text-emerald-900 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800">
                                            0 AP Commute
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-600 dark:text-slate-400 mt-0.5 leading-tight">
                                    ~{{ $commuteMinutes }} min transit • Follow-up: {{ $commuteApCost > 1 ? 'Harder to follow up (-30% trust)' : ($commuteApCost > 0 ? 'Moderate friction (-15% trust)' : 'Standard follow-up') }}
                                </div>
                            @endif
                        </div>

                        @if(! $isHomeWard)
                            <button 
                                type="button" 
                                wire:click="moveToWard({{ $selectedWard->id }})"
                                class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-[10px] transition cursor-pointer shrink-0 shadow flex items-center gap-1 active:scale-95"
                                title="Relocate your residence and make {{ $selectedWard->name }} your ministry home base"
                            >
                                <span>🏡</span>
                                <span>Move Here</span>
                            </button>
                        @endif
                    </div>

                    @if($coLaborersInWard->isNotEmpty())
                        <div class="mt-2.5 pt-2 border-t border-slate-200 dark:border-slate-700/60 space-y-2.5">
                            <div class="flex items-center justify-between text-xs font-bold text-indigo-900 dark:text-indigo-300">
                                <span class="flex items-center gap-1.5">
                                    <span>🏠</span>
                                    <span><strong>Fellow Missionaries Living Here:</strong></span>
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-100 text-indigo-900 border border-indigo-300 dark:bg-indigo-500/20 dark:text-indigo-300 dark:border-indigo-400/30">
                                    {{ $coLaborersInWard->count() }} {{ Str::plural('Worker', $coLaborersInWard->count()) }}
                                </span>
                            </div>
                            @foreach($coLaborersInWard as $coLaborer)
                                <div wire:key="colaborer-{{ $coLaborer->id }}" class="bg-indigo-50/70 border border-indigo-200 dark:bg-indigo-950/40 dark:border-indigo-500/30 rounded-2xl p-3 text-xs shadow-sm space-y-2.5">
                                    <div class="flex items-center justify-between gap-3 flex-wrap">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <x-person-avatar :person="$coLaborer" size="md" :showBadges="true" class="shrink-0" />
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-bold text-slate-900 dark:text-white text-sm truncate">{{ $coLaborer->name }}</span>
                                                    @if($coLaborer->is_ai_colaborer && $coLaborer->archetypeBadgeLabel)
                                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold bg-indigo-100 text-indigo-900 border border-indigo-300 dark:bg-indigo-500/20 dark:text-indigo-300 dark:border-indigo-400/30">
                                                            {{ $coLaborer->archetypeBadgeLabel }}
                                                        </span>
                                                    @else
                                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold bg-indigo-100 text-indigo-900 border border-indigo-300 dark:bg-indigo-500/20 dark:text-indigo-300 dark:border-indigo-400/30">
                                                            Missionary Partner
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 flex items-center gap-1.5">
                                                    <span>{{ $coLaborer->nationalityFlag }} {{ $coLaborer->nationality }}</span>
                                                    <span>•</span>
                                                    <span>{{ $coLaborer->genderIcon }} {{ $coLaborer->age }}y</span>
                                                </div>
                                            </div>
                                        </div>
                                        <span class="text-[11px] text-indigo-900 dark:text-indigo-300 font-semibold bg-indigo-100 dark:bg-indigo-950/80 px-2 py-1 rounded-lg border border-indigo-300 dark:border-indigo-500/30 shrink-0">
                                            Co-op: {{ $coLaborer->coop_synergy_score }} pts
                                        </span>
                                    </div>
                                    @if($coLaborer->ai_strategy_notes)
                                        <p class="text-[11px] text-slate-700 dark:text-slate-300 leading-relaxed bg-white dark:bg-slate-900/60 p-2 rounded-xl border border-indigo-100 dark:border-indigo-500/20">
                                            {{ $coLaborer->ai_strategy_notes }}
                                        </p>
                                    @endif
                                    <div class="flex items-center gap-2 flex-wrap pt-1">
                                        @if($jointWalkStatus['allowed'] ?? true)
                                            <button 
                                                type="button"
                                                wire:click="conductJointPrayerWalk({{ $coLaborer->id }})"
                                                class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition cursor-pointer shadow flex items-center gap-1.5 active:scale-95"
                                                title="Conduct a 2-by-2 joint prayer walk with {{ $coLaborer->name }} (+15 Co-op score, +50% ward openness softening). {{ $jointWalkStatus['remaining_this_week'] ?? 3 }}/3 left this week (max 1/day)."
                                            >
                                                <span>👣</span>
                                                <span>Joint Prayer Walk (2 AP)</span>
                                                <span class="text-[10px] text-emerald-200 opacity-90 font-medium">({{ $jointWalkStatus['remaining_this_week'] ?? 3 }}/3 left)</span>
                                            </button>
                                        @else
                                            <button 
                                                type="button"
                                                disabled
                                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-400 font-bold text-xs cursor-not-allowed flex items-center gap-1.5 border border-slate-300 dark:border-slate-700/60 shadow-xs"
                                                title="{{ $jointWalkStatus['reason'] ?? 'Joint Prayer Walk limit reached.' }}"
                                            >
                                                <span>👣</span>
                                                <span class="text-slate-800 dark:text-slate-200">Joint Prayer Walk (2 AP)</span>
                                                <span class="text-[10px] font-bold {{ ($jointWalkStatus['walks_today'] ?? 0) >= 1 ? 'text-amber-800 dark:text-amber-400' : 'text-rose-800 dark:text-rose-400' }}">({{ ($jointWalkStatus['walks_today'] ?? 0) >= 1 ? '1/day cap' : '3/wk cap' }})</span>
                                            </button>
                                        @endif
                                        @php
                                            $isCoLaborerDoneToday = in_array($coLaborer->id, $doneColaborerIdsToday ?? [], true);
                                            $isIoICappedToday = ($totalIoIToday ?? 0) >= 3;
                                        @endphp
                                        @if(! $isCoLaborerDoneToday && ! $isIoICappedToday)
                                            <button 
                                                type="button"
                                                wire:click="conductIronOnIron({{ $coLaborer->id }})"
                                                class="px-2.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs transition cursor-pointer shadow flex items-center gap-1.5 active:scale-95"
                                                title="Iron-on-Iron meeting with {{ $coLaborer->name }} (+2 bonus AP, +25 Co-op score, and tactical missionary advice). {{ $remainingIoIToday ?? 3 }}/3 sessions left today (max 1/person/day)."
                                            >
                                                <span>⚔️</span>
                                                <span>Iron-on-Iron (+2 AP)</span>
                                                <span class="text-[10px] text-indigo-100 opacity-90 font-medium">({{ $remainingIoIToday ?? 3 }}/3 left)</span>
                                            </button>
                                        @elseif($isCoLaborerDoneToday)
                                            <button 
                                                type="button"
                                                disabled
                                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-400 font-bold text-xs cursor-not-allowed flex items-center gap-1.5 border border-slate-300 dark:border-slate-700/60 shadow-xs"
                                                title="You have already conducted Iron on Iron with {{ $coLaborer->name }} today (max 1 per person per day)."
                                            >
                                                <span>⚔️</span>
                                                <span class="text-slate-800 dark:text-slate-200">Iron-on-Iron (+2 AP)</span>
                                                <span class="text-[10px] font-bold text-amber-800 dark:text-amber-400">(Done today)</span>
                                            </button>
                                        @else
                                            <button 
                                                type="button"
                                                disabled
                                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-400 font-bold text-xs cursor-not-allowed flex items-center gap-1.5 border border-slate-300 dark:border-slate-700/60 shadow-xs"
                                                title="Daily Iron on Iron limit reached: max 3 sessions allowed per day (3/3 used today)."
                                            >
                                                <span>⚔️</span>
                                                <span class="text-slate-800 dark:text-slate-200">Iron-on-Iron (+2 AP)</span>
                                                <span class="text-[10px] font-bold text-rose-800 dark:text-rose-400">(3/day cap)</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <!-- Ward-Wide Platform Action Shortcut -->
            <div class="mb-2">
                <button 
                    type="button"
                    wire:click="selectWardPlatformAction('prayer_walk')"
                    @click="mobileStep = 3"
                    class="w-full py-2 px-3 rounded-xl border border-dashed border-emerald-400 dark:border-emerald-500/50 bg-emerald-50 hover:bg-emerald-100 text-emerald-900 dark:bg-emerald-950/20 dark:hover:bg-emerald-950/40 dark:text-emerald-300 text-xs font-semibold flex items-center justify-between transition cursor-pointer"
                >
                    <span class="flex items-center gap-1.5 truncate">
                        <span>👣</span>
                        <span>Prayer Walk or Event in {{ $selectedWard?->name ?? 'Ward' }}</span>
                    </span>
                    <span class="text-[10px] font-bold text-emerald-900 bg-emerald-100 px-2 py-0.5 rounded border border-emerald-300 dark:text-emerald-400 dark:bg-emerald-950/80 dark:border-emerald-800 shrink-0">
                        1 AP ➔
                    </span>
                </button>
            </div>

            <!-- Scrollable Grouped Residents Container -->
            <div 
                x-data="{
                    canScrollDown: true,
                    checkScroll(el) {
                        if (!el) return;
                        this.canScrollDown = (el.scrollHeight - el.scrollTop) > (el.clientHeight + 16);
                    }
                }"
                x-init="$nextTick(() => checkScroll($refs.residentsScroll))"
                class="relative flex-1 min-h-0 flex flex-col"
            >
                @if($npcs->isNotEmpty())
                    <div class="flex items-center justify-between gap-2 mb-2 px-1">
                        <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                            Grouped by spiritual journey
                        </span>
                        <div class="flex items-center gap-1.5 text-[10px] font-bold">
                            <button
                                type="button"
                                @click="$dispatch('npc-groups-toggle', true)"
                                class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition cursor-pointer"
                            >
                                Expand All
                            </button>
                            <button
                                type="button"
                                @click="$dispatch('npc-groups-toggle', false)"
                                class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition cursor-pointer"
                            >
                                Collapse All
                            </button>
                        </div>
                    </div>
                @endif

                <div 
                    x-ref="residentsScroll"
                    @scroll.passive="checkScroll($event.target)"
                    class="overflow-y-auto space-y-2.5 pr-1.5 flex-1 custom-scrollbar pb-8"
                >
                    @if($npcs->isEmpty())
                        <div class="text-center py-12 text-slate-500 text-xs">
                            No residents surfaced yet in this ward.<br>Host an International Event or Prayer Walk to discover seekers!
                        </div>
                    @else
                        @php
                            $selectedActionEnum = $selectedActionType ? \App\Enums\MinistryActionType::tryFrom($selectedActionType) : null;
                        @endphp

                        @foreach($npcGroups as $group)
                            @php
                                $groupCount = $group['npcs']->count();
                            @endphp
                            <div
                                wire:key="npc-group-{{ $group['key'] }}"
                                x-data="{ open: {{ $group['defaultOpen'] ? 'true' : 'false' }} }"
                                @npc-groups-toggle.window="open = $event.detail"
                                class="rounded-2xl border border-slate-200/80 dark:border-slate-800/80 bg-slate-50/70 dark:bg-slate-950/40 overflow-hidden"
                            >
                                <!-- Collapsible Group Header -->
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left hover:bg-slate-100/80 dark:hover:bg-slate-800/50 transition cursor-pointer"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-sm">{{ $group['icon'] }}</span>
                                        <span class="text-xs font-extrabold text-slate-800 dark:text-slate-200 truncate">{{ $group['label'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black border {{ $group['badgeClasses'] }}">
                                            {{ $groupCount }} {{ Str::plural('person', $groupCount) }}
                                        </span>
                                        <svg
                                            class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400 transition-transform duration-150"
                                            :class="open ? 'rotate-180' : ''"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </button>

                                <!-- Group Members -->
                                <div x-show="open" x-collapse.duration.150ms class="px-2 pb-2 space-y-2">
                                    @forelse($group['npcs'] as $npc)
                                        @php
                                            $npcQueuedActions = $queuedActions->where('target_npc_id', $npc->id);
                                            $isNpcSelected = $selectedNpcId === $npc->id;
                                        @endphp
                                        <div 
                                            wire:key="npc-card-{{ $npc->id }}"
                                            wire:click="selectNpc({{ $npc->id }})"
                                            @click="mobileStep = 3"
                                            class="p-3 rounded-xl border transition-all cursor-pointer {{ $isNpcSelected ? 'bg-indigo-50 border-indigo-500 shadow-md ring-1 ring-indigo-500/50 dark:bg-indigo-950/40 dark:border-indigo-500 dark:ring-indigo-500/50' : 'bg-white border-slate-200 hover:border-slate-300 dark:bg-slate-800/40 dark:border-slate-800 dark:hover:border-slate-700' }}"
                                        >
                                            <div class="flex items-start gap-3">
                                                <!-- Demographic Avatar (Nationality, Gender, Age) -->
                                                <x-person-avatar :person="$npc" size="md" :showBadges="true" class="shrink-0" />

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-start justify-between gap-2">
                                                        <div class="min-w-0">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <span class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $npc->displayName }}</span>
                                                                @if($npc->is_person_of_peace)
                                                                    <span class="px-1.5 py-0.2 rounded text-[9px] bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950 dark:text-amber-300 dark:border-amber-700 font-bold" title="Luke 10 Person of Peace">
                                                                        PoP ⭐
                                                                    </span>
                                                                @endif
                                                                @if($npc->hasPrayedSalvation)
                                                                    <span class="px-1.5 py-0.2 rounded text-[9px] bg-emerald-100 text-emerald-900 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-700 font-bold" title="Prayed Sinner's Prayer">
                                                                        ✝️ Saved
                                                                    </span>
                                                                @endif
                                                                @if($npc->is_baptized)
                                                                    <span class="px-1.5 py-0.2 rounded text-[9px] bg-cyan-100 text-cyan-900 border border-cyan-300 dark:bg-cyan-950 dark:text-cyan-300 dark:border-cyan-700 font-bold" title="Baptized in Water">
                                                                        🕊️ Baptized
                                                                    </span>
                                                                @elseif(($npc->baptism_status?->value ?? '') === 'committed')
                                                                    <span class="px-1.5 py-0.2 rounded text-[9px] bg-blue-100 text-blue-900 border border-blue-300 dark:bg-blue-950 dark:text-blue-300 dark:border-blue-700 font-bold" title="Committed to Baptism (Month {{ $npc->baptism_cost_months }}/{{ $npc->target_baptism_months }} in 6mo-2yr journey)">
                                                                        🌊 Committed ({{ $npc->baptism_cost_months }}/{{ $npc->target_baptism_months }}m)
                                                                    </span>
                                                                @elseif($npc->hasPrayedSalvation)
                                                                    <span class="px-1.5 py-0.2 rounded text-[9px] bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950 dark:text-amber-300 dark:border-amber-700 font-bold" title="Counting Cost / Family Consideration (Month {{ $npc->baptism_cost_months }}/{{ $npc->target_baptism_months }} in 6mo-2yr journey)">
                                                                        💭 Cost ({{ $npc->baptism_cost_months }}/{{ $npc->target_baptism_months }}m)
                                                                    </span>
                                                                @endif
                                                                @if($npc->leadership_tier->level() > 0)
                                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold border {{ $npc->leadership_tier->badgeClasses() }}" title="{{ $npc->leadership_tier->label() }}: {{ $npc->leadership_tier->coreFocus() }}">
                                                                        {{ $npc->leadership_tier->levelCode() }} {{ $npc->leadership_tier->roleTitle() }}
                                                                    </span>
                                                                @elseif($npc->trained_411)
                                                                    <span class="px-1.5 py-0.2 rounded text-[9px] bg-purple-100 text-purple-900 border border-purple-300 dark:bg-purple-950 dark:text-purple-300 dark:border-purple-700 font-bold">
                                                                        L1 Sower
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex-wrap">
                                                                <span>{{ $npc->role_archetype->label() }}</span>
                                                                <span class="text-slate-400 dark:text-slate-600">•</span>
                                                                <span class="text-slate-700 dark:text-slate-300 font-medium" title="{{ $npc->nationality }}">{{ $npc->nationalityFlag }} {{ $npc->nationality }}</span>
                                                                <span class="text-slate-400 dark:text-slate-600">•</span>
                                                                <span class="text-slate-700 dark:text-slate-300">{{ $npc->genderIcon }} {{ $npc->age }} yrs</span>
                                                            </div>
                                                        </div>

                                                        <!-- Traffic Light Status -->
                                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold border shrink-0 {{ $npc->status->badgeClasses() }}" title="{{ $npc->status === \App\Enums\ReceptivityStatus::Yellow ? "Seeking for {$npc->seeking_months} of {$npc->target_seeking_months} months (gradual conversion journey in Japan)" : $npc->status->value }}">
                                                            {{ $npc->status->icon() }} {{ $npc->status->value }}
                                                            @if($npc->status === \App\Enums\ReceptivityStatus::Yellow)
                                                                <span class="text-[9px] font-normal opacity-90">({{ $npc->seeking_months }}/{{ $npc->target_seeking_months }}m)</span>
                                                            @endif
                                                        </span>
                                                    </div>

                                                    <!-- Group / Church Affiliation Pill -->
                                                    @if($npc->ledChurches->isNotEmpty())
                                                        <div class="mt-1.5 flex items-center gap-1 text-[10px] font-bold text-indigo-800 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800/60 px-2 py-0.5 rounded-md w-fit max-w-full">
                                                            <span>⛪</span>
                                                            <span class="truncate">Leading: {{ $npc->ledChurches->pluck('name')->join(', ') }}</span>
                                                        </div>
                                                    @elseif($npc->church && ! $npc->church->is_dissolved)
                                                        <div class="mt-1.5 flex items-center gap-1 text-[10px] font-semibold text-purple-800 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/60 border border-purple-200 dark:border-purple-800/60 px-2 py-0.5 rounded-md w-fit max-w-full">
                                                            <span>👥</span>
                                                            <span class="truncate">Group: {{ $npc->church->name }}</span>
                                                        </div>
                                                    @endif

                                                    <!-- Need State Badge -->
                                                    @if($npc->need_state !== \App\Enums\NpcNeedState::None)
                                                        <div class="mt-2 flex items-center gap-1 text-[11px] px-2 py-0.5 rounded border {{ $npc->need_state->badgeClasses() }}">
                                                            <span>{{ $npc->need_state->icon() }}</span>
                                                            <span class="font-medium truncate">{{ $npc->need_state->label() }}</span>
                                                        </div>
                                                    @endif

                                                    <!-- Trust Progress Bar -->
                                                    <div class="mt-2.5">
                                                        <div class="flex justify-between text-[10px] text-slate-500 dark:text-slate-400 mb-0.5">
                                                            <span>Trust Level</span>
                                                            <span class="font-medium text-slate-700 dark:text-slate-300">{{ $npc->trust_level }}%</span>
                                                        </div>
                                                        <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                                                            <div class="h-full bg-emerald-500 rounded-full transition-all" style="width: {{ $npc->trust_level }}%"></div>
                                                        </div>
                                                    </div>

                                                    <!-- Selected / Queued Action Indicator under person's avatar/name and info -->
                                                    @if(($isNpcSelected && $selectedActionEnum) || $npcQueuedActions->isNotEmpty())
                                                        <div class="mt-2.5 pt-2 border-t border-slate-200/80 dark:border-slate-700/60 flex flex-wrap items-center gap-1.5">
                                                            @if($isNpcSelected && $selectedActionEnum)
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-black bg-indigo-600 text-white shadow-xs">
                                                                    <span>⚡ Selected Action:</span>
                                                                    <span>{{ $selectedActionEnum->icon() }} {{ $selectedActionEnum->label() }}</span>
                                                                    <span class="opacity-85">({{ $selectedActionEnum->apCost() + $commuteApCost }} AP)</span>
                                                                </span>
                                                            @endif

                                                            @foreach($npcQueuedActions as $qAction)
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-100 text-emerald-900 border border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-300 dark:border-emerald-700/60">
                                                                    <span>📋 Queued (W{{ $qAction->game_week ?: 1 }}):</span>
                                                                    <span>{{ $qAction->action_type->icon() }} {{ $qAction->action_type->label() }}</span>
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="px-3 py-2 text-[11px] text-slate-400 dark:text-slate-500 italic">
                                            No people in this category yet.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                <!-- Floating Bottom Scroll Indicator for Residents -->
                <div 
                    x-show="canScrollDown && {{ $npcs->count() }} > 2"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-2"
                    class="pointer-events-none absolute bottom-0 inset-x-0 flex flex-col items-center justify-end pb-1.5 pt-8 bg-gradient-to-t from-white via-white/90 to-transparent dark:from-slate-900 dark:via-slate-900/90 dark:to-transparent rounded-b-xl"
                >
                    <button
                        type="button"
                        @click="$refs.residentsScroll.scrollBy({ top: 160, behavior: 'smooth' })"
                        class="pointer-events-auto cursor-pointer px-3 py-1 rounded-full text-[10px] font-bold bg-indigo-600/95 hover:bg-indigo-500 text-white shadow-xl border border-indigo-400/50 flex items-center gap-1.5 backdrop-blur transition active:scale-95 animate-bounce"
                        title="Click to scroll down"
                    >
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
                        <span>Scroll for more people ({{ $npcs->count() }} total)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Column 3: Action Planner & Queued Drawer (lg:col-span-5) -->
        <div 
            class="lg:col-span-5 flex flex-col gap-5"
            :class="mobileStep === 3 ? 'flex' : 'hidden lg:flex'"
        >
            <!-- Action Selector Card -->
            <div class="bg-white dark:bg-slate-900/80 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-lg">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 mb-3 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center justify-between sm:justify-start gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <button 
                                type="button" 
                                @click="mobileStep = 2; $wire.setMobileStep(2)"
                                class="lg:hidden text-indigo-600 dark:text-indigo-400 hover:text-indigo-500 dark:hover:text-indigo-300 text-xs font-bold flex items-center gap-0.5 shrink-0"
                                title="Back to Residents"
                            >
                                <span>‹</span>
                                <span>People</span>
                            </button>
                            <h3 class="text-xs font-bold text-slate-800 dark:text-slate-300 uppercase tracking-wider flex items-center gap-1.5 truncate">
                                <span>⚡</span>
                                <span class="truncate">Schedule Relational Action</span>
                            </h3>
                        </div>
                        <button 
                            type="button" 
                            wire:click="openActionInfoModal()"
                            class="px-2 py-0.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 dark:bg-indigo-950/80 dark:hover:bg-indigo-900 dark:border-indigo-700/60 dark:text-indigo-300 text-[10px] font-bold flex items-center gap-1 transition cursor-pointer shrink-0"
                            title="Open detailed guide with descriptive text for all actions"
                        >
                            <span>ℹ️</span>
                            <span>Info</span>
                        </button>
                    </div>
                    @if($selectedNpc)
                        <div class="flex items-center justify-between sm:justify-end gap-3 p-2.5 sm:p-0 rounded-xl sm:rounded-none bg-slate-50 dark:bg-slate-950/60 sm:bg-transparent dark:sm:bg-transparent border border-slate-200/80 dark:border-slate-800/80 sm:border-0">
                            <div class="flex items-center gap-2.5 min-w-0 sm:flex-row-reverse">
                                <x-person-avatar :person="$selectedNpc" size="md" :showBadges="true" class="shrink-0" />
                                <div class="min-w-0 text-left sm:text-right">
                                    <div class="flex items-center sm:justify-end gap-1.5 flex-wrap">
                                        <span class="text-xs text-indigo-700 dark:text-indigo-400 font-bold break-words">{{ $selectedNpc->displayName }}</span>
                                        @if($selectedNpc->leadership_tier->level() > 0)
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold border {{ $selectedNpc->leadership_tier->badgeClasses() }}">
                                                {{ $selectedNpc->leadership_tier->levelCode() }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                                        <span>{{ $selectedNpc->nationalityFlag }} {{ $selectedNpc->nationality }}</span> • <span>{{ $selectedNpc->genderIcon }} {{ $selectedNpc->age }}y</span>
                                    </div>
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                        {{ $selectedNpc->leadership_tier->roleTitle() }}
                                    </div>
                                </div>
                            </div>
                            <button 
                                type="button" 
                                @click="mobileStep = 2; $wire.setMobileStep(2)" 
                                class="px-2.5 py-1 rounded-lg bg-slate-200/80 dark:bg-slate-800 text-[11px] font-semibold text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300 lg:hidden shrink-0"
                            >
                                Change
                            </button>
                        </div>
                    @else
                        <div class="flex items-center justify-between sm:justify-end gap-2 p-2.5 sm:p-0 rounded-xl sm:rounded-none bg-slate-50 dark:bg-slate-950/60 sm:bg-transparent dark:sm:bg-transparent border border-slate-200/80 dark:border-slate-800/80 sm:border-0">
                            <span class="text-xs text-amber-800 dark:text-amber-400 font-semibold">{{ $selectedWard?->name }} (Ward Action)</span>
                            <button 
                                type="button" 
                                @click="mobileStep = 2; $wire.setMobileStep(2)" 
                                class="px-2.5 py-1 rounded-lg bg-slate-200/80 dark:bg-slate-800 text-[11px] font-semibold text-slate-700 dark:text-slate-300 hover:text-amber-700 dark:hover:text-amber-300 lg:hidden shrink-0"
                            >
                                Pick Person
                            </button>
                        </div>
                    @endif
                </div>

                <!-- 5 Levels Ability Banner & Filter Toggle -->
                @if($selectedNpc)
                    <div class="mb-3 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 text-[11px] flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-inner">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-slate-500 dark:text-slate-400 text-[10px] uppercase font-bold tracking-wider">5 Levels Ability:</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $selectedNpc->leadership_tier->badgeClasses() }}">
                                    {{ $selectedNpc->leadership_tier->levelCode() }}: {{ $selectedNpc->leadership_tier->roleTitle() }}
                                </span>
                                @if($selectedNpc->leadership_tier->level() > 0)
                                    <span class="text-slate-500 dark:text-slate-400 text-[10px]">Toolset: <strong class="text-slate-700 dark:text-slate-300">{{ $selectedNpc->leadership_tier->coreToolset() }}</strong></span>
                                @endif
                            </div>
                            <div class="text-[10px] text-slate-600 dark:text-slate-400 mt-0.5 truncate">
                                {{ $selectedNpc->leadership_tier->coreFocus() }}
                            </div>
                        </div>
                        <button 
                            type="button"
                            wire:click="toggleFilterEligibleOnly"
                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold transition shrink-0 cursor-pointer flex items-center justify-center gap-1 {{ $filterEligibleOnly ? 'bg-indigo-600 text-white border border-indigo-400 shadow' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:hover:text-white dark:border-slate-700' }}"
                            title="Filter actions matching abilities"
                        >
                            <span>{{ $filterEligibleOnly ? 'Eligible Only' : 'Filter by Ability' }}</span>
                        </button>
                    </div>
                @else
                    <div class="mb-3 p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-[11px] text-indigo-900 dark:bg-indigo-950/40 dark:border-indigo-800/60 dark:text-indigo-300 flex items-center justify-between gap-2 shadow-inner">
                        <div class="flex items-center gap-2">
                            <span>💡</span>
                            <span><strong>No resident selected:</strong> Pick a person in Step 2 to unlock 1-on-1 ministry actions (Casual Talk, 3 Circles, Discipleship, Mentoring), or choose a Ward Action below like <strong>Prayer Walk</strong> or <strong>Cultural Event</strong>.</span>
                        </div>
                    </div>
                @endif

                <!-- NPL Training Progression & Invite Banner -->
                @if(!empty($availableTrainingInviteDetails))
                    <div class="mb-3 p-3.5 rounded-2xl bg-gradient-to-r from-indigo-50 via-cyan-50 to-emerald-50 dark:bg-slate-900 dark:from-indigo-950/90 dark:via-slate-900 dark:to-emerald-950/80 border border-indigo-200 dark:border-indigo-700/60 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-indigo-600 text-white">
                                        📩 Training Invite • Level {{ $availableTrainingInviteDetails['level'] }}
                                    </span>
                                    <span class="text-xs font-extrabold text-slate-900 dark:text-white">
                                        {{ $availableTrainingInviteDetails['title'] }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950/80 dark:text-amber-300 dark:border-amber-700">
                                        {{ $availableTrainingInviteDetails['ap_cost'] }} AP
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-700 dark:text-slate-300 leading-relaxed">
                                    {{ $availableTrainingInviteDetails['description'] }}
                                </p>
                                <div class="flex flex-wrap gap-1 pt-0.5">
                                    @foreach($availableTrainingInviteDetails['unlocks'] as $unlockedLabel)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-white/80 dark:bg-slate-900/70 text-indigo-800 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800/60">
                                            🔓 {{ $unlockedLabel }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                            <button
                                type="button"
                                wire:click="acceptTrainingInvite({{ $availableTrainingInviteDetails['level'] }})"
                                wire:loading.attr="disabled"
                                class="shrink-0 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm transition cursor-pointer disabled:opacity-50"
                            >
                                🎓 Accept Invite ({{ $availableTrainingInviteDetails['ap_cost'] }} AP)
                            </button>
                        </div>
                    </div>
                @elseif(!empty($nextTrainingMilestoneHint))
                    <div class="mb-3 px-3 py-2 rounded-xl bg-slate-100/90 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 text-[11px] text-slate-700 dark:text-slate-300 flex items-center gap-2">
                        <span>🔒</span>
                        <span><strong>Training Level {{ $trainingLevel }}/3:</strong> {{ $nextTrainingMilestoneHint }}</span>
                    </div>
                @endif

                <!-- Action Type Selector with Progressive Disclosure -->
                @php
                    $eligibleActionList = [];
                    $lockedActionList = [];
                    foreach ($actionTypes as $action) {
                        $isUnlocked = $action->isUnlockedFor($this->player);
                        $isEligible = $isUnlocked && $action->isEligibleFor($selectedNpc);
                        if ($action === \App\Enums\MinistryActionType::IronOnIron && $isEligible) {
                            if (($totalIoIToday ?? 0) >= 3 || ($selectedNpc && in_array($selectedNpc->id, $doneNpcIdsToday ?? [], true))) {
                                $isEligible = false;
                            }
                        }
                        if ($isEligible) {
                            $eligibleActionList[] = $action;
                        } else {
                            $lockedActionList[] = $action;
                        }
                    }
                @endphp

                <div x-data="{ showFutureActions: false }" class="mb-3">
                    <!-- Available Actions Grid (Immediately available to play) -->
                    <div class="mb-2">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                <span>⚡</span>
                                <span>Available Actions ({{ count($eligibleActionList) }})</span>
                            </span>
                            @if(count($lockedActionList) > 0)
                                <button 
                                    type="button" 
                                    @click="showFutureActions = !showFutureActions" 
                                    class="text-xs font-bold text-indigo-700 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 flex items-center gap-1 cursor-pointer"
                                >
                                    <span x-text="showFutureActions ? 'Hide Locked Actions' : 'Show Future Actions (' + {{ count($lockedActionList) }} + ')'">Show Future Actions ({{ count($lockedActionList) }})</span>
                                    <span x-text="showFutureActions ? '▲' : '▼'">▼</span>
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach($eligibleActionList as $action)
                                @php
                                    $isSelected = $selectedActionType === $action->value;
                                    $isRecommended = $selectedNpc && ($recommendedActionType === $action->value);
                                @endphp
                                <label 
                                    @click="scrollToQueue()"
                                    class="flex items-start gap-2.5 p-2.5 rounded-xl border transition-all relative {{ $isSelected ? 'bg-emerald-50 border-2 border-emerald-500 text-slate-900 shadow-md ring-2 ring-emerald-500/30 cursor-pointer dark:bg-slate-800 dark:border-emerald-400 dark:text-white dark:ring-emerald-500/40' : 'bg-white border-slate-200 text-slate-800 hover:border-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/80 cursor-pointer dark:bg-slate-800/40 dark:border-slate-800 dark:text-slate-300 dark:hover:border-slate-700' }}"
                                    title="{{ $action->description() }}"
                                >
                                    <input 
                                        type="radio" 
                                        name="action_type" 
                                        value="{{ $action->value }}" 
                                        wire:model.live="selectedActionType"
                                        class="mt-1 text-emerald-500 focus:ring-emerald-500"
                                    >
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-1.5">
                                            <span class="text-xs font-bold leading-snug break-words flex items-center gap-1 text-slate-950 dark:text-white">
                                                <span>{{ $action->icon() }}</span>
                                                <span>
                                                    @if($action === \App\Enums\MinistryActionType::PrayerWalk && $selectedNpc)
                                                        Prayer Walk together with {{ $selectedNpc->displayName }}
                                                    @else
                                                        {{ $action->label() }}
                                                    @endif
                                                </span>
                                            </span>
                                            <div class="flex items-center gap-1 shrink-0 flex-wrap justify-end">
                                                @if($isSelected)
                                                    <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-emerald-500 text-slate-950 shadow-sm flex items-center gap-0.5">
                                                        <span>✓</span>
                                                        <span>SELECTED</span>
                                                    </span>
                                                @endif
                                                @if($isRecommended && ! $isSelected)
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/40 flex items-center gap-0.5" title="Recommended action for this person">
                                                        <span>💡</span>
                                                        <span>Recommended</span>
                                                    </span>
                                                @endif
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $isSelected ? 'bg-slate-900 text-amber-300 border border-slate-800 dark:bg-slate-950 dark:text-amber-300 dark:border-slate-700' : 'bg-slate-100 text-slate-800 border border-slate-300 dark:bg-slate-900/90 dark:text-amber-400 dark:border-slate-700/50' }} flex items-center gap-1">
                                                    <span>{{ $action->apCost() + $commuteApCost }} AP</span>
                                                    @if($commuteApCost > 0)
                                                        <span class="text-[9px] text-amber-700 dark:text-amber-300 font-normal" title="Includes +{{ $commuteApCost }} AP transit cost from your home base">(+{{ $commuteApCost }})</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>

                                        @if($action === \App\Enums\MinistryActionType::PrayerWalk && $selectedNpc)
                                            <div class="text-[10px] text-emerald-700 dark:text-emerald-400/90 mt-1 leading-tight">
                                                👣 Joint harvest prayer walk (MAWL). Builds trust (+25%) & covers their Oikos.
                                            </div>
                                        @endif

                                        <div class="flex items-center justify-between gap-1 mt-1.5">
                                            <span class="text-[10px] text-slate-600 dark:text-slate-400 font-semibold truncate">{{ $action->fieldName() }}</span>
                                            <button 
                                                type="button" 
                                                wire:click.stop="openActionInfoModal('{{ $action->value }}')" 
                                                class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 border border-slate-300 dark:bg-slate-900/90 dark:hover:bg-slate-700 dark:text-slate-300 dark:hover:text-white dark:border-slate-700/60 text-[9px] font-bold transition cursor-pointer flex items-center gap-1 shrink-0"
                                                title="View descriptive text & strategy for {{ $action->label() }}"
                                            >
                                                <span>ℹ️</span>
                                                <span>Info</span>
                                            </button>
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Locked / Future Actions Section (Expandable Drawer) -->
                    @if(count($lockedActionList) > 0)
                        <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800">
                            <button 
                                type="button" 
                                @click="showFutureActions = !showFutureActions" 
                                class="w-full py-2.5 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-900/60 dark:hover:bg-slate-800 border border-slate-300 dark:border-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300 flex items-center justify-between transition cursor-pointer"
                            >
                                <span class="flex items-center gap-2">
                                    <span>🔒</span>
                                    <span>Future &amp; Locked Actions ({{ count($lockedActionList) }})</span>
                                    <span class="text-[10px] font-normal text-slate-500 dark:text-slate-400">— View progression &amp; unlock requirements</span>
                                </span>
                                <span class="flex items-center gap-1 text-[11px] font-bold text-indigo-700 dark:text-indigo-400">
                                    <span x-text="showFutureActions ? 'Collapse' : 'Expand Roadmap'">Expand Roadmap</span>
                                    <span x-text="showFutureActions ? '▲' : '▼'">▼</span>
                                </span>
                            </button>

                            <!-- Hidden by default, expandable so players can see future actions -->
                            <div x-show="showFutureActions" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-2.5">
                                @foreach($lockedActionList as $action)
                                    @php
                                        $trainingLockReason = $action->trainingLockReason($this->player);
                                        $ineligibilityReason = $trainingLockReason ?? $action->ineligibilityReason($selectedNpc);
                                        if (! $trainingLockReason && $action === \App\Enums\MinistryActionType::IronOnIron) {
                                            if (($totalIoIToday ?? 0) >= 3) {
                                                $ineligibilityReason = 'Daily Iron on Iron limit reached: max 3 sessions allowed per day (3/3 used today).';
                                            } elseif ($selectedNpc && in_array($selectedNpc->id, $doneNpcIdsToday ?? [], true)) {
                                                $ineligibilityReason = 'You have already scheduled Iron on Iron with '.$selectedNpc->displayName.' today (max 1 per person per day).';
                                            }
                                        }
                                        $isSelected = $selectedActionType === $action->value;
                                    @endphp
                                    <label 
                                        class="flex items-start gap-2.5 p-2.5 rounded-xl border transition-all relative bg-slate-50 border-slate-300 text-slate-700 dark:bg-slate-900/40 dark:border-slate-800/60 dark:text-slate-400 cursor-not-allowed opacity-90"
                                        title="Locked: {{ $ineligibilityReason }}"
                                    >
                                        <input 
                                            type="radio" 
                                            name="action_type" 
                                            value="{{ $action->value }}" 
                                            wire:model.live="selectedActionType"
                                            disabled
                                            class="mt-1 text-slate-400 opacity-40 cursor-not-allowed"
                                        >
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-start justify-between gap-1.5">
                                                <span class="text-xs font-bold leading-snug break-words flex items-center gap-1 text-slate-800 dark:text-slate-200">
                                                    <span>{{ $action->icon() }}</span>
                                                    <span>{{ $action->label() }}</span>
                                                </span>
                                                <div class="flex items-center gap-1 shrink-0 flex-wrap justify-end">
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-100 text-rose-800 border border-rose-300 dark:bg-rose-950/80 dark:text-rose-300 dark:border-rose-800/60 flex items-center gap-0.5" title="{{ $ineligibilityReason }}">
                                                        <span>🔒</span>
                                                        <span>Locked</span>
                                                    </span>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-900/90 dark:text-slate-400 dark:border-slate-800 flex items-center gap-1">
                                                        <span>{{ $action->apCost() + $commuteApCost }} AP</span>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="text-[10px] text-rose-800 dark:text-rose-400 mt-1 font-semibold leading-tight">
                                                {{ $ineligibilityReason }}
                                            </div>

                                            <div class="flex items-center justify-between gap-1 mt-1.5">
                                                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-semibold truncate">{{ $action->fieldName() }}</span>
                                                <button 
                                                    type="button" 
                                                    wire:click.stop="openActionInfoModal('{{ $action->value }}')" 
                                                    class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 border border-slate-300 dark:bg-slate-900/90 dark:hover:bg-slate-700 dark:text-slate-300 dark:hover:text-white dark:border-slate-700/60 text-[9px] font-bold transition cursor-pointer flex items-center gap-1 shrink-0"
                                                    title="View descriptive text & strategy for {{ $action->label() }}"
                                                >
                                                    <span>ℹ️</span>
                                                    <span>Info</span>
                                                </button>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Proximity & Commute Cost Indicator Banner -->
                @if($isHomeWard)
                    <div class="mb-3 px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900 dark:bg-emerald-950/40 dark:border-emerald-800/60 dark:text-emerald-300 flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <span>🏡</span>
                            <span><strong>Home Base Advantage:</strong> Local neighbor presence brings <strong>+25% follow-up trust</strong> and 0 AP commute overhead.</span>
                        </div>
                    </div>
                @elseif($commuteApCost > 0)
                    <div class="mb-3 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 dark:bg-amber-950/40 dark:border-amber-800/60 dark:text-amber-300 flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <span>🚇</span>
                            <span><strong>Commute Overhead:</strong> {{ $commuteDistanceKm }} km (~{{ $commuteMinutes }} min). Adds <strong>+{{ $commuteApCost }} AP transit cost</strong> and travel friction on follow-ups.</span>
                        </div>
                    </div>
                @else
                    <div class="mb-3 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-800 dark:bg-slate-950/50 dark:border-slate-800 dark:text-slate-300 flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <span>🚶</span>
                            <span><strong>Nearby Ward:</strong> {{ $commuteDistanceKm }} km (~{{ $commuteMinutes }} min transit). 0 AP surcharge; standard follow-up pace.</span>
                        </div>
                    </div>
                @endif

                <!-- Step 3: READY TO QUEUE WEEK X Box (Solid single color, clean section header, scrolls here on action click) -->
                <div id="ready-to-queue-box" class="mt-4 p-4 rounded-2xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 shadow-md space-y-3">
                    <!-- Section Header (Clean header, not styled like a button) -->
                    <div class="flex items-center justify-between pb-2 border-b border-slate-200 dark:border-slate-800">
                        <h3 class="text-xs font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider flex items-center gap-2">
                            <span>⚡</span>
                            <span>Ready to Queue • Week {{ $player?->current_game_week ?? 1 }}</span>
                        </h3>
                        @if($selectedActionEnum)
                            <span class="text-xs font-bold {{ $hasEnoughApForSelected ? 'text-amber-800 dark:text-amber-400' : 'text-rose-700 dark:text-rose-400' }}">
                                Cost: {{ $selectedActionCost }} AP
                                @if($commuteApCost > 0)
                                    <span class="text-[10px] text-amber-700 dark:text-amber-300 font-normal">(+{{ $commuteApCost }} transit)</span>
                                @endif
                            </span>
                        @else
                            <span class="text-[10px] text-slate-500 font-medium">Step 3 of 3</span>
                        @endif
                    </div>

                    @if($isDayBlocked)
                        <!-- Time Blocked Alert Banner for Step 3 -->
                        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-900 dark:text-amber-300 flex items-start gap-2.5">
                            <span class="text-base shrink-0">⛔</span>
                            <div>
                                <div class="font-bold text-amber-900 dark:text-amber-200">Field Actions Time-Blocked for Week {{ $player?->current_game_week ?? 1 }}</div>
                                <p class="text-[11px] text-amber-800 dark:text-amber-300/90 mt-0.5 leading-relaxed">
                                    You are participating in <strong>{{ $activeWorkerRhythm?->actionTitle ?? 'a worker spiritual rhythm' }}</strong> this week.
                                    Worker rhythms consume your schedule for this week. Regular field actions cannot be queued. Advance the week to continue, or cancel the retreat in the Queued Actions list.
                                </p>
                            </div>
                        </div>
                    @endif

                    @if($selectedActionEnum)
                        <!-- Selected Action Summary -->
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2 truncate">
                                    <span class="text-base">{{ $selectedActionEnum->icon() }}</span>
                                    <span class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $selectedActionEnum->label() }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-transparent shrink-0">
                                        {{ $selectedActionEnum->fieldName() }}
                                    </span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $hasEnoughApForSelected ? 'bg-emerald-100 text-emerald-900 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800' : 'bg-rose-100 text-rose-900 border border-rose-300 dark:bg-rose-950 dark:text-rose-300 dark:border-rose-800' }}">
                                    {{ $hasEnoughApForSelected ? 'AP Available' : 'Low AP' }}
                                </span>
                            </div>

                            <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-2 flex items-center gap-2 flex-wrap">
                                <span class="flex items-center gap-1.5">
                                    @if($selectedNpc)
                                        <x-person-avatar :person="$selectedNpc" size="xs" :showBadges="false" class="shrink-0" />
                                    @endif
                                    <span>🎯 Target: <strong class="text-slate-900 dark:text-white">{{ $targetPersonLabel }}</strong></span>
                                </span>
                                <span class="text-slate-400 dark:text-slate-600">•</span>
                                <span class="font-bold {{ $hasEnoughApForSelected ? 'text-amber-800 dark:text-amber-400' : 'text-rose-700 dark:text-rose-400' }}">
                                    ⚡ {{ $selectedActionCost }} AP
                                    @if($commuteApCost > 0)
                                        <span class="text-[10px] text-amber-700 dark:text-amber-300 font-normal">(+{{ $commuteApCost }} transit)</span>
                                    @endif
                                </span>
                                <span class="text-slate-400 dark:text-slate-600">•</span>
                                <span class="text-slate-500 dark:text-slate-400 text-[10px]">
                                    Remaining: <strong class="text-slate-800 dark:text-slate-200">{{ $remainingApAfterQueue }} AP</strong>
                                </span>
                            </div>
                        </div>

                        <!-- Optional Notes -->
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">
                                Personal / Prayer Notes (Optional):
                            </label>
                            <input 
                                type="text" 
                                wire:model="notes" 
                                placeholder="Add prayer focus or personal notes (optional)..." 
                                class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-emerald-500"
                            >
                        </div>

                        <!-- Bottom Queue Button -->
                        <button 
                            id="queue-action-button"
                            type="button" 
                            wire:click="queueAction"
                            @click="scrollToStep2()"
                            wire:loading.attr="disabled"
                            @disabled($isDayBlocked || ! $hasEnoughApForSelected || ($player?->is_burned_out ?? false) || ($player?->hasCompletedMonth ?? false) || ($player?->hasReachedDailyPlayLimit ?? false))
                            class="w-full py-3 px-4 rounded-xl font-black text-xs transition-all flex items-center justify-center gap-2 cursor-pointer shadow-lg active:scale-[0.99] {{ ($hasEnoughApForSelected && ! $isDayBlocked && ! ($player?->is_burned_out ?? false) && ! ($player?->hasCompletedMonth ?? false) && ! ($player?->hasReachedDailyPlayLimit ?? false)) ? 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-emerald-950 ring-2 ring-emerald-400/50 hover:scale-[1.01]' : 'bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-300 dark:border-slate-700 cursor-not-allowed opacity-80' }}"
                        >
                            @if($player?->is_burned_out)
                                <span class="flex items-center gap-1.5 text-rose-300">
                                    <span>🚨</span>
                                    <span>Mandatory Sabbatical: Burnout Recovery ({{ $player?->burnoutMonthsRemaining($player?->current_game_month) }}m left)</span>
                                </span>
                            @elseif($player?->hasCompletedMonth)
                                <span class="flex items-center gap-1.5 text-slate-300">
                                    <span>🌙</span>
                                    <span>Month {{ $player?->current_game_month ?? 1 }} Complete • Resolving Tonight at Midnight</span>
                                </span>
                            @elseif($player?->hasReachedDailyPlayLimit)
                                <span class="flex items-center gap-1.5 text-amber-300">
                                    <span>🌙</span>
                                    <span>Daily Limit Reached (4 Weeks Played Today)</span>
                                </span>
                            @elseif($isDayBlocked)
                                <span class="flex items-center gap-1.5 text-amber-300">
                                    <span>⛔</span>
                                    <span>Week {{ $player?->current_game_week ?? 1 }} Blocked by {{ $activeWorkerRhythm?->actionTitle ?? 'Worker Rhythm' }}</span>
                                </span>
                            @else
                                <span wire:loading.remove wire:target="queueAction" class="flex items-center gap-1.5">
                                    <span class="text-sm">➕</span>
                                    <span>Queue for Week {{ $player?->current_game_week ?? 1 }} • {{ $selectedActionCost }} AP (Executes on Next Week)</span>
                                </span>
                                <span wire:loading wire:target="queueAction" class="flex items-center gap-1.5">
                                    <span class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                    <span>Queueing Action for Week {{ $player?->current_game_week ?? 1 }}...</span>
                                </span>
                            @endif
                        </button>
                    @else
                        <!-- No Action Selected Prompt -->
                        <div class="p-3.5 rounded-xl bg-slate-100 dark:bg-slate-900/60 border border-dashed border-slate-300 dark:border-slate-800 text-center">
                            <p class="text-xs text-slate-800 dark:text-slate-300 font-bold">
                                No action selected yet
                            </p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                Click an action from the list above to schedule it for Week {{ $player?->current_game_week ?? 1 }}.
                            </p>
                        </div>

                        <button 
                            id="queue-action-button-placeholder"
                            type="button" 
                            disabled 
                            class="w-full py-3 px-4 rounded-xl font-bold text-xs bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-300 dark:border-slate-700 cursor-not-allowed opacity-80"
                        >
                            @if($player?->hasCompletedMonth)
                                Month {{ $player?->current_game_month ?? 1 }} Complete • All 4 Weeks Resolved
                            @elseif($player?->hasReachedDailyPlayLimit)
                                Daily Limit Reached • Next Month Starts Tonight at Midnight
                            @else
                                Select an Action Above to Queue for Week {{ $player?->current_game_week ?? 1 }}
                            @endif
                        </button>
                    @endif

                    <!-- Mobile Quick Action: Choose another person in ward -->
                    <div class="pt-1 flex items-center justify-between text-xs lg:hidden">
                        <button 
                            type="button" 
                            @click="mobileStep = 2; $wire.setMobileStep(2)"
                            class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-200 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer border border-slate-800"
                        >
                            <span>👥</span>
                            <span>Select Another Person in {{ $selectedWard?->name }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Current Scheduled Actions & Recent Breakthroughs Drawer -->
            <div class="bg-white dark:bg-slate-900/80 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-lg flex-1 flex flex-col space-y-4">
                <!-- Scheduled for Today -->
                <div>
                    <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200 dark:border-slate-800">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                                <span>📋</span>
                                <span>Scheduled for Week {{ $player?->current_game_week ?? 1 }}</span>
                            </h3>
                            @if(($player?->current_game_week ?? 1) >= 4)
                                <p class="text-[10px] text-slate-500 dark:text-slate-400">Executes immediately when completing Week 4</p>
                            @else
                                <p class="text-[10px] text-slate-500 dark:text-slate-400">Executes immediately when turning to Week {{ ($player?->current_game_week ?? 1) + 1 }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 font-semibold border border-slate-200 dark:border-transparent">
                                {{ $queuedActions->count() }} Pending
                            </span>
                            @if($queuedActions->count() > 1)
                                <button 
                                    type="button" 
                                    wire:click="cancelAllPendingActions"
                                    class="text-rose-700 hover:text-rose-900 dark:text-rose-400 dark:hover:text-rose-300 px-2 py-0.5 rounded bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-900 text-[10px] transition cursor-pointer font-bold"
                                    title="Cancel and refund all pending actions"
                                >
                                    Cancel All ✕
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="overflow-y-auto space-y-2 max-h-44 pr-1 custom-scrollbar">
                        @forelse($queuedActions as $queued)
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 text-xs">
                                <div class="flex items-center gap-2.5 min-w-0 pr-2">
                                    @if($queued->action_type?->isWorkerRhythm())
                                        <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-900 dark:bg-indigo-950/90 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700/60 flex items-center justify-center text-sm shrink-0">
                                            {{ $queued->action_type->icon() }}
                                        </span>
                                    @elseif($queued->targetNpc)
                                        <x-person-avatar :person="$queued->targetNpc" size="xs" :showBadges="true" class="shrink-0" />
                                    @else
                                        <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 dark:bg-slate-800/90 dark:text-slate-300 border border-slate-200 dark:border-slate-700/60 flex items-center justify-center text-sm shrink-0">🏛️</span>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 dark:text-white flex items-center gap-1.5">
                                            <span>{{ $queued->actionTitle }}</span>
                                            @if($queued->action_type?->isWorkerRhythm())
                                                <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400">(Time Blocked • +{{ $queued->action_type->rhythmPoints() }} pts)</span>
                                            @else
                                                <span class="text-[10px] font-bold text-amber-800 dark:text-amber-400">({{ $queued->ap_cost }} AP)</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                            @if($queued->action_type?->isWorkerRhythm())
                                                Worker Rhythm • Spiritual Rest / Strategy
                                            @else
                                                {{ $queued->ward->name }} • {{ $queued->targetNpc?->name ?? 'Ward-wide platform event' }}
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <button 
                                    type="button" 
                                    wire:click="cancelAction({{ $queued->id }})"
                                    class="text-rose-700 hover:text-rose-900 dark:text-rose-400 dark:hover:text-rose-300 px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-900 text-[10px] shrink-0 transition cursor-pointer font-bold"
                                    title="{{ $queued->action_type?->isWorkerRhythm() ? 'Cancel rhythm and unblock week' : 'Cancel and refund AP' }}"
                                >
                                    {{ $queued->action_type?->isWorkerRhythm() ? 'Cancel Rhythm ✕' : 'Cancel ✕' }}
                                </button>
                            </div>
                        @empty
                            <div class="text-center py-4 text-slate-500 text-xs">
                                No actions scheduled yet for Week {{ $player?->current_game_week ?? 1 }}.<br>Spend your AP bandwidth above, then advance the week to see developments!
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>
    </div>
    @endif

    <!-- Modal: Recent Weekly Developments (Last 4 Weeks) -->
    @if($showWeeklyDevelopmentsModal)
        <div 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-in fade-in duration-200"
            wire:keydown.escape.window="closeWeeklyDevelopmentsModal"
        >
            <div 
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 max-w-2xl w-full shadow-2xl relative max-h-[85vh] flex flex-col"
                @click.outside="$wire.closeWeeklyDevelopmentsModal()"
            >
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-4 border-b border-slate-200 dark:border-slate-800 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-50 dark:bg-emerald-500/20 border border-emerald-200 dark:border-emerald-500/30 flex items-center justify-center text-xl shrink-0">
                            🌱
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <span>Recent Weekly Developments</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-900 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-700">
                                    Last 4 Weeks
                                </span>
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Field outcomes and discipleship stories recorded across Nagoya.
                            </p>
                        </div>
                    </div>

                    <button 
                        type="button" 
                        wire:click="closeWeeklyDevelopmentsModal"
                        class="text-slate-400 hover:text-slate-700 dark:hover:text-white p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800/50 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700/50 text-xs transition cursor-pointer"
                        title="Close modal"
                        aria-label="Close modal"
                    >
                        ✕
                    </button>
                </div>

                <!-- Modal Content (Scrollable) -->
                <div class="overflow-y-auto py-4 space-y-5 custom-scrollbar grow pr-1">
                    @forelse($recentWeeksDevelopments as $weekData)
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between pb-1 border-b border-slate-200 dark:border-slate-800/60">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">
                                        📅 {{ $weekData['label'] }}
                                    </span>
                                    @if($weekData['is_current'])
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold bg-indigo-100 text-indigo-900 border border-indigo-300 dark:bg-indigo-900/60 dark:text-indigo-300 dark:border-indigo-700">
                                            Current Week
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[10px] text-slate-600 dark:text-slate-400 font-semibold">
                                    {{ $weekData['actions']->count() }} {{ Str::plural('development', $weekData['actions']->count()) }}
                                </span>
                            </div>

                            @forelse($weekData['actions'] as $outcome)
                                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700/80 transition space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-indigo-700 dark:text-indigo-300">{{ $outcome->actionTitle }}</span>
                                            @if($outcome->targetNpc)
                                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                                    👤 {{ $outcome->targetNpc->name }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2 text-[10px] text-slate-500 dark:text-slate-400">
                                            <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-emerald-700 dark:text-emerald-400 font-medium">
                                                📍 {{ $outcome->ward->name }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-indigo-700 dark:text-indigo-400 font-semibold">
                                                Week {{ $outcome->game_week ?: ($outcome->game_day > 4 ? min(4, (int) ceil($outcome->game_day / 7)) : ($outcome->game_day ?: 1)) }}
                                            </span>
                                            @if($outcome->ap_cost)
                                                <span class="text-amber-800 dark:text-amber-400 font-semibold">{{ $outcome->ap_cost }} AP</span>
                                            @endif
                                        </div>
                                    </div>

                                    <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed bg-white dark:bg-slate-900/50 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800/50">
                                        {{ $outcome->outcome_notes }}
                                    </p>
                                </div>
                            @empty
                                <div class="text-center py-4 px-3 rounded-2xl bg-slate-100/90 dark:bg-slate-950/40 border border-slate-300 dark:border-slate-800/50 text-slate-700 dark:text-slate-300 text-xs font-semibold italic">
                                    No actions resolved for this week.
                                </div>
                            @endforelse
                        </div>
                    @empty
                        <div class="text-center py-8 px-4 rounded-2xl bg-slate-100/80 dark:bg-slate-950/40 border border-slate-300 dark:border-slate-800 text-slate-700 dark:text-slate-300 space-y-2">
                            <div class="text-3xl">🌱</div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">No Weekly Developments Yet</p>
                            <p class="text-xs text-slate-600 dark:text-slate-400 max-w-sm mx-auto">
                                Queue your ministry actions using your Action Points bandwidth. When the weekly tick processes, developments from the field will appear here!
                            </p>
                        </div>
                    @endforelse
                </div>

                <!-- Modal Footer -->
                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
                    <span class="text-[11px] text-slate-600 dark:text-slate-400 font-medium">
                        Showing outcomes from up to the last 4 game weeks.
                    </span>
                    <button 
                        type="button" 
                        wire:click="closeWeeklyDevelopmentsModal"
                        class="px-5 py-2 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-white transition cursor-pointer shadow-sm"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal: Action Information & Descriptive Text -->
    @if($showActionInfoModal && $infoActionEnum)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-in fade-in duration-200">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 max-w-lg w-full shadow-2xl relative max-h-[90vh] overflow-y-auto custom-scrollbar">
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-3 border-b border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/80 border border-indigo-200 dark:border-indigo-500/40 flex items-center justify-center text-2xl shadow-sm dark:shadow-lg">
                            {{ $infoActionEnum->icon() }}
                        </div>
                        <div>
                            <h3 class="text-base font-black text-slate-900 dark:text-white tracking-tight leading-snug">
                                {{ $infoActionEnum->label() }}
                            </h3>
                            <div class="text-xs text-indigo-600 dark:text-indigo-400 font-medium">
                                {{ $infoActionEnum->labelJa() }}
                            </div>
                        </div>
                    </div>
                    <button 
                        type="button" 
                        wire:click="closeActionInfoModal" 
                        class="text-slate-400 hover:text-slate-700 dark:hover:text-white p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer text-base"
                    >
                        ✕
                    </button>
                </div>

                <!-- Badges & AP Cost -->
                <div class="flex flex-wrap items-center gap-2 mt-4">
                    <span class="px-2.5 py-1 rounded-xl bg-amber-100 text-amber-900 border border-amber-300 dark:bg-amber-950/60 dark:border-amber-600/50 dark:text-amber-300 text-xs font-bold flex items-center gap-1">
                        <span>⚡</span>
                        <span>{{ $infoActionEnum->apCost() }} Action Points</span>
                    </span>
                    <span class="px-2.5 py-1 rounded-xl bg-emerald-100 text-emerald-900 border border-emerald-300 dark:bg-emerald-950/60 dark:border-emerald-600/50 dark:text-emerald-300 text-xs font-bold">
                        {{ $infoActionEnum->fieldName() }}
                    </span>
                    <span class="px-2.5 py-1 rounded-xl bg-purple-100 text-purple-900 border border-purple-300 dark:bg-purple-950/60 dark:border-purple-600/50 dark:text-purple-300 text-xs font-bold">
                        {{ $infoActionEnum->toolboxLevel() }}
                    </span>
                    @if($infoActionEnum->requiresTargetNpc())
                        <span class="px-2.5 py-1 rounded-xl bg-blue-100 text-blue-900 border border-blue-300 dark:bg-blue-950/60 dark:border-blue-600/50 dark:text-blue-300 text-[11px] font-semibold">
                            🎯 Target Resident
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-xl bg-indigo-100 text-indigo-900 border border-indigo-300 dark:bg-indigo-950/60 dark:border-indigo-600/50 dark:text-indigo-300 text-[11px] font-semibold">
                            🏙️ Ward-Wide Strategic Event
                        </span>
                    @endif
                </div>

                <!-- Descriptive Content -->
                <div class="mt-5 space-y-4 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-800">
                        <strong class="text-slate-500 dark:text-slate-400 block font-bold mb-1 text-[11px] uppercase tracking-wider">
                            Description & Kingdom Practice:
                        </strong>
                        <p class="text-slate-800 dark:text-slate-200 leading-relaxed">
                            {{ $infoActionEnum->description() }}
                        </p>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-indigo-50 border border-indigo-200 dark:bg-indigo-950/30 dark:border-indigo-900/50 space-y-2">
                        <strong class="text-indigo-900 dark:text-indigo-300 block font-bold text-[11px] uppercase tracking-wider">
                            💡 Movement Lore & 5 Levels Coaching Strategy:
                        </strong>
                        @if($infoActionEnum === \App\Enums\MinistryActionType::CasualTalk)
                            <p>In Japanese culture, building trust (*shinrai*) begins with natural, low-pressure conversation. Casual talk is the foundation of Field 1 (Entry Strategy), uncovering relational networks (Oikos).</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::DeepTalk)
                            <p>Listening to deep burdens and burnout in corporate Nagoya (the salaryman grind) softens dry ground. Validating feelings moves people from Red/Yellow to receptive Green.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::PrayerForHealing)
                            <p>Luke 10:9 instructs us to "Heal the sick who are there and tell them, 'The kingdom of God has come near to you.'" Sincere, compassionate prayer often opens whole households.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::MercyCareFoodBible)
                            <p>Serving vulnerable neighbors with hot meals, warm fellowship, and Japanese Bibles around Nagoya, Kanayama, or Sakae hubs provides an Acts 2 platform of compassion.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::InternationalEvent)
                            <p>Organizing a cultural exchange, cooking night, or language cafe in a ward casts a wide net, quickly surfacing seekers and Persons of Peace without needing an initial target resident.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::PrayerWalk)
                            <p>Luke 10:2-6 intercession on foot along neighborhood streets! Can be conducted solo across a ward to discover Persons of Peace, or jointly with a resident contact using MAWL (Model, Assist, Watch, Leave) to train them in harvest prayer and place their relational Oikos under intercession. Traces luminous street prayer paths on the Nagoya map.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::Share15SecTestimony)
                            <p>A simple 15-second testimony (My life before Christ -> How Christ met me -> My life now with Christ) empowers any believer to reproduce without fear.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::Share3Circles)
                            <p>A clear visual gospel tool: God’s Design -> Brokenness -> Gospel Rescue -> Repent & Believe -> Recover & Pursue. Highly accessible in visual Japanese culture.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::PraySalvation)
                            <p>Guiding an open seeker to pray and confess Jesus Christ as Lord and Savior (Romans 10:9-10). When a Person of Peace is saved, their entire family network often follows!</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::CommitToBaptism)
                            <p>Baptism in Japan carries deep spiritual significance, often requiring courage to transcend ancestral Buddhist/Shinto traditions. Essential for Acts 2 Church Circles.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::CommandsOfChrist)
                            <p>L2 Discipleship Curriculum: 7 to 9 basic commands of Jesus (Repent & Believe, Be Baptized, Pray, Love, Lord's Supper, Give, Make Disciples) accompanied by hand motions. Establishes immediate loving obedience in reproducing house churches.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::SwordBibleStudy)
                            <p>The primary Discovery Bible Study method in movements! Four simple questions: (1) What does this say about God? (2) What does this say about people? (3) Any sin to avoid or command to obey? (4) Any example to follow? Cultivates self-feeding disciples.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::Train411)
                            <p>The catalytic discipleship engine! 4 Questions, 1 sheet of paper, 1 hour. Trains new believers to immediately share with their own Oikos, sparking G2 Church reproduction as L1 Seed Sowers.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::ChurchCircles)
                            <p>Acts 2:38-47 healthy church formation! Uses the 3/3rds pattern: Look Back (Care, Worship, Loving Accountability), Look Up (Scripture discovery), and Look Ahead (Practice, Goals, Commissioning). Gives groups biblical identity as autonomous churches.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::MentorTimothy)
                            <p>Investing in emerging Japanese leaders (2 Timothy 2:2) to transition from L1 Seed Sower to L2 Church Planter. Breaks missionary bottlenecks by empowering local believers to pastor simple churches.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::IronOnIron)
                            <p>Quarterly peer coaching using Generational Mapping and 4 Fields diagnostic questions. Proverbs 27:17 "Iron sharpens iron" elevates L2 Church Planters to L3 Church Plant Multipliers through brutal facts, celebration, and bottleneck troubleshooting.</p>
                        @elseif($infoActionEnum === \App\Enums\MinistryActionType::SwarmTraining)
                            <p>Multi-team movement saturation! Brings experienced training teams (L4 Movement Trainers & L5 Strategy Coordinators) to model harvest entry, assist local sowers, watch them lead, and launch regional midlevel training cohorts.</p>
                        @endif
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="mt-6 flex items-center justify-between gap-3 pt-3 border-t border-slate-200 dark:border-slate-800">
                    <button 
                        type="button" 
                        wire:click="closeActionInfoModal" 
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-slate-100 hover:bg-slate-200 border border-slate-300 dark:border-transparent dark:bg-slate-800/80 dark:hover:bg-slate-800 transition cursor-pointer"
                    >
                        Close
                    </button>
                    <button 
                        type="button" 
                        wire:click="selectActionFromModal('{{ $infoActionEnum->value }}')" 
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-500 hover:to-emerald-500 shadow-lg shadow-indigo-600/30 transition cursor-pointer flex items-center gap-1.5"
                    >
                        <span>✓</span>
                        <span>Select {{ $infoActionEnum->label() }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Mobile Sticky Bottom Confirmation Dock (Visible on mobile/tablet in Step 3 when an action is selected) -->
    <div 
        class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white dark:bg-slate-950 border-t border-slate-200 dark:border-slate-800 p-3 shadow-2xl"
        x-show="@js($hqSubView === 'planner') && mobileStep === 3 && @js($selectedActionEnum !== null)"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-full opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-full opacity-0"
    >
        <div class="flex items-center justify-between gap-3 max-w-lg mx-auto">
            <div class="min-w-0 flex-1">
                <div class="text-[10px] uppercase font-bold tracking-wider text-slate-500 dark:text-slate-400">
                    Ready to Queue • Week {{ $player?->current_game_week ?? 1 }}
                </div>
                <div class="text-xs font-bold text-slate-900 dark:text-white truncate flex items-center gap-1 mt-0.5">
                    <span>{{ $selectedActionEnum?->icon() ?? '⚡' }}</span>
                    <span>{{ $selectedActionEnum?->label() ?? 'Selected Action' }}</span>
                </div>
                <div class="text-[11px] text-slate-600 dark:text-slate-300 truncate flex items-center gap-1.5 mt-0.5">
                    @if($selectedNpc)
                        <x-person-avatar :person="$selectedNpc" size="xs" :showBadges="false" class="shrink-0" />
                    @endif
                    <span>For <strong class="text-indigo-700 dark:text-indigo-300">{{ $selectedNpc ? $selectedNpc->displayName : ($selectedWard?->name ?? 'Ward') }}</strong> • <span class="font-bold {{ $hasEnoughApForSelected ? 'text-amber-800 dark:text-amber-400' : 'text-rose-700 dark:text-rose-400' }}">⚡ {{ $selectedActionCost }} AP</span></span>
                </div>
            </div>

            <button 
                type="button"
                wire:click="queueAction"
                @click="scrollToStep2()"
                wire:loading.attr="disabled"
                @disabled($isDayBlocked || ! $hasEnoughApForSelected || ($player?->is_burned_out ?? false) || ($player?->hasCompletedMonth ?? false) || ($player?->hasReachedDailyPlayLimit ?? false))
                class="px-4 py-2.5 rounded-xl font-bold text-xs transition shadow-lg shrink-0 flex items-center justify-center gap-1.5 {{ ($hasEnoughApForSelected && ! $isDayBlocked && ! ($player?->is_burned_out ?? false) && ! ($player?->hasCompletedMonth ?? false) && ! ($player?->hasReachedDailyPlayLimit ?? false)) ? 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-emerald-950 active:scale-95' : 'bg-slate-800 text-slate-500 border border-slate-700 cursor-not-allowed opacity-60' }}"
            >
                @if($player?->is_burned_out)
                    <span class="flex items-center gap-1 text-rose-300">
                        <span>🚨</span>
                        <span>Burnout Leave</span>
                    </span>
                @elseif($player?->hasCompletedMonth)
                    <span class="flex items-center gap-1 text-slate-300">
                        <span>🌙</span>
                        <span>Month Done</span>
                    </span>
                @elseif($player?->hasReachedDailyPlayLimit)
                    <span class="flex items-center gap-1 text-amber-300">
                        <span>🌙</span>
                        <span>Night Rest</span>
                    </span>
                @elseif($isDayBlocked)
                    <span class="flex items-center gap-1 text-amber-300">
                        <span>⛔</span>
                        <span>Time Blocked</span>
                    </span>
                @else
                    <span wire:loading.remove wire:target="queueAction" class="flex items-center gap-1">
                        <span>➕</span>
                        <span>Queue for Week {{ $player?->current_game_week ?? 1 }}</span>
                    </span>
                    <span wire:loading wire:target="queueAction" class="flex items-center gap-1">
                        <span class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                        <span>Queueing...</span>
                    </span>
                @endif
            </button>
        </div>
    </div>
</div>
