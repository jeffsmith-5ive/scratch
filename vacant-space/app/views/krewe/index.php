<?php
// Variables from KreweController: $isMember, $isLoggedIn, $points, $account, $rewards, $categories, $ranks, $currentRank, $userRedemptions, $userTransactions, $flashMessage
$account = $account ?? [];
$categories = $categories ?? ['All'];
$userRedemptions = $userRedemptions ?? [];
$userTransactions = $userTransactions ?? [];
$flashMessage = $flashMessage ?? null;
?>

<?php if (!$isMember): ?>
<!-- --- GUEST VIEW (LANDING PAGE) --- -->
<div class="min-h-screen text-[#f5f0e8] relative animate-fade-in">
    <!-- DEV TOOL: Simulate Login -->
    <a 
        href="?route=krewe&member=true" 
        class="fixed top-24 right-4 z-50 bg-white/5 text-xs px-3 py-1.5 rounded-full backdrop-blur border border-white/10 hover:bg-[var(--gold)] hover:text-black transition"
    >
        Dev: View as Member
    </a>

    <!-- 1. HERO SECTION -->
    <section class="relative py-24 md:py-36 px-4 overflow-hidden flex flex-col items-center text-center">
        <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1567365601293-10d510c4d291?auto=format&fit=crop&w=1600&q=80')] bg-cover bg-center opacity-20 mix-blend-overlay"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-[#0A0A0A] via-transparent to-[#0A0A0A]"></div>
        
        <div class="absolute top-0 left-0 w-64 h-64 bg-[var(--teal)]/10 rounded-full filter blur-3xl transform -translate-x-1/2 -translate-y-1/2"></div>
        <div class="absolute bottom-0 right-0 w-96 h-96 bg-[var(--rust)]/10 rounded-full filter blur-3xl transform translate-x-1/2 translate-y-1/2"></div>

        <div class="relative z-10 max-w-4xl mx-auto">
            <div class="inline-flex items-center justify-center p-3 bg-white/5 rounded-full mb-8 border border-white/10 backdrop-blur-sm animate-pulse">
                <i data-lucide="crown" class="w-5 h-5 text-[var(--gold)] mr-2"></i>
                <span class="text-xs font-bold tracking-[0.2em] uppercase text-[var(--gold)]">Inner Circle Access</span>
            </div>
            
            <h1 class="text-6xl md:text-8xl font-oswald font-extrabold uppercase tracking-tight mb-6 leading-none drop-shadow-2xl">
                Join the <span class="text-transparent bg-clip-text bg-gradient-to-r from-[var(--gold)] to-[var(--rust)]">Krewe</span>
            </h1>
            
            <h2 class="text-xl md:text-2xl font-light text-neutral-300 mb-10 max-w-2xl mx-auto drop-shadow-md">
                Not just a list. It's a movement. <br/>
                <span class="text-white font-medium border-b-2 border-[var(--gold)] pb-1">Early drops • Limited releases • Road Access</span>
            </h2>

            <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                <a href="?route=auth/login" class="px-10 py-4 bg-[var(--gold)] text-black font-bold rounded-full hover:bg-white transition shadow-[0_0_20px_rgba(212,160,23,0.3)] uppercase tracking-wide">
                    Sign In / Join the Krewe
                </a>
                <a href="?route=krewe&member=true" class="px-8 py-4 bg-white/10 border border-white/20 text-white font-bold rounded-full hover:bg-white/20 transition uppercase tracking-wide text-sm">
                    Preview Member Catalogue
                </a>
            </div>
        </div>
    </section>

    <!-- 2. TEASER KREWE SHOP (LOCKED) -->
    <section class="py-24 px-4 border-t border-white/5 relative overflow-hidden">
        <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1514362545857-3bc16c4c7d1b?auto=format&fit=crop&w=1600&q=80')] bg-cover bg-center opacity-5"></div>
        <div class="max-w-7xl mx-auto text-center relative z-10">
            <h3 class="text-3xl font-oswald font-bold uppercase tracking-wide mb-4 flex items-center justify-center text-white">
                <i data-lucide="lock" class="w-6 h-6 mr-3 text-[var(--gold)]"></i> Krewe Shop Rewards (<?= count($rewards) ?> Rewards)
            </h3>
            <p class="text-neutral-400 mb-12">Earn points. Redeem culture. Join to unlock.</p>
            
            <!-- Blurred Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 opacity-20 filter blur-md pointer-events-none select-none">
                <?php for($i=1; $i<=4; $i++): ?>
                <div class="bg-white/5 p-4 rounded-xl aspect-[4/5] flex flex-col justify-end border border-white/10">
                    <div class="h-4 bg-white/20 rounded w-3/4 mb-2"></div>
                    <div class="h-3 bg-white/10 rounded w-1/2"></div>
                </div>
                <?php endfor; ?>
            </div>

            <div class="absolute inset-0 flex items-center justify-center z-20">
                <a href="?route=auth/login" class="bg-black/80 backdrop-blur-md border border-[var(--gold)] text-[var(--gold)] px-10 py-4 rounded-full font-bold uppercase tracking-wide hover:bg-[var(--gold)] hover:text-black transition shadow-2xl transform hover:scale-105">
                    Sign In to Unlock Rewards
                </a>
            </div>
        </div>
    </section>
</div>

<?php else: ?>
<!-- --- MEMBER VIEW (POSTGRESQL LOYALTY DASHBOARD) --- -->
<div class="min-h-screen pb-24 text-[#f5f0e8] animate-fade-in">
    
    <!-- 1. HERO: STATUS & POWER -->
    <section class="border-b border-white/5 pt-28 pb-20 px-4 rounded-b-[3rem] relative overflow-hidden shadow-2xl bg-gradient-to-b from-black to-neutral-950">
        <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1559526323-cb2f2fe2591b?auto=format&fit=crop&w=1600&q=80')] bg-cover bg-center opacity-10 mix-blend-overlay"></div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-[var(--teal)]/10 rounded-full filter blur-3xl transform translate-x-1/2 -translate-y-1/2"></div>
        <div class="absolute bottom-0 left-0 w-64 h-64 bg-[var(--rust)]/10 rounded-full filter blur-3xl transform -translate-x-1/2 translate-y-1/2"></div>

        <div class="max-w-7xl mx-auto relative z-10 space-y-6">
            <?php if ($flashMessage): ?>
                <div class="bg-emerald-950/90 border border-emerald-500/40 text-emerald-300 px-5 py-4 rounded-2xl shadow-xl flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-400"></i>
                        <span class="text-sm font-bold"><?= htmlspecialchars($flashMessage) ?></span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
            <?php endif; ?>

            <!-- Dynamic Redemption Notification Banner (Hidden until JS redemption) -->
            <div id="krewe-toast-banner" class="hidden rounded-2xl p-5 border shadow-2xl transition-all duration-300"></div>

            <div class="flex flex-col lg:flex-row justify-between lg:items-end gap-8">
                <div>
                    <div class="flex items-center space-x-2 mb-2">
                        <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                        <span class="text-xs font-bold uppercase tracking-widest text-neutral-400">
                            PostgreSQL Live Loyalty Ledger • <?= htmlspecialchars($_SESSION['user_name'] ?? 'Krewe Member') ?>
                        </span>
                    </div>
                    <h1 class="text-4xl md:text-6xl font-oswald font-extrabold uppercase mb-2 leading-none text-white">Krewe Rewards Shop</h1>
                    <p class="text-xl text-neutral-300 font-light">Earn points from every brew. Redeem authentic island culture.</p>
                </div>
                
                <!-- Member Status & Quick Summary Card -->
                <div class="bg-white/5 backdrop-blur-md border border-white/10 p-6 rounded-2xl flex flex-wrap sm:flex-nowrap items-center gap-6 hover:bg-white/10 transition shadow-xl">
                    <div class="w-16 h-16 bg-gradient-to-br from-[var(--gold)] to-[var(--rust)] rounded-full flex items-center justify-center shadow-lg relative shrink-0">
                        <i data-lucide="<?= htmlspecialchars($currentRank['icon']) ?>" class="w-8 h-8 text-black relative z-10"></i>
                    </div>
                    <div class="pr-4 sm:border-r sm:border-white/10">
                        <p class="text-[10px] uppercase tracking-widest text-[var(--gold)] font-bold mb-1">Current Krewe Tier</p>
                        <p class="text-2xl font-bold font-oswald leading-none mb-1 text-white"><?= htmlspecialchars($currentRank['name']) ?></p>
                        <p class="text-xs text-neutral-400">Lifetime Earned: <strong class="text-white"><?= number_format((int)($account['lifetime_points_earned'] ?? $points)) ?> pts</strong></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-emerald-400 font-bold mb-1">Available Balance</p>
                        <p class="text-3xl font-bold font-oswald text-[var(--gold)] leading-none">
                            <span id="hero-points-balance"><?= number_format($points) ?></span>
                            <span class="text-xs text-neutral-400 font-sans font-normal">pts</span>
                        </p>
                        <a href="?route=profile&tab=krewe" class="inline-flex items-center gap-1 text-[11px] text-teal-400 hover:text-teal-300 font-bold uppercase mt-1.5">
                            My Redemptions (<span id="hero-redemptions-count"><?= (int)($account['rewards_redeemed_count'] ?? count($userRedemptions)) ?></span>)
                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 -mt-10 relative z-20">
        
        <!-- 2. HOW POINTS WORK -->
        <section class="bg-[#111111] border border-white/10 rounded-2xl shadow-xl p-8 mb-12 border-b-4 border-[var(--gold)] relative overflow-hidden">
            <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -mr-16 -mt-16 z-0"></div>
            <div class="relative z-10">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
                    <h3 class="font-oswald font-bold text-2xl text-white flex items-center uppercase tracking-wide">
                        <i data-lucide="zap" class="w-6 h-6 mr-2 text-[var(--rust)] fill-current"></i> How You Earn Krewe Points
                    </h3>
                    <div class="flex items-center gap-3 text-xs">
                        <a href="?route=shop" class="bg-[var(--gold)] text-black font-bold uppercase px-4 py-2 rounded-xl hover:bg-yellow-500 transition">Shop Brews (+10 pts/$1)</a>
                        <a href="?route=profile&tab=krewe" class="bg-white/10 text-white font-bold uppercase px-4 py-2 rounded-xl hover:bg-white/20 transition border border-white/10">View My Krewe Wallet</a>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                    <div class="flex flex-col items-center text-center group">
                        <div class="w-16 h-16 bg-white/5 border border-white/10 rounded-full flex items-center justify-center text-white mb-4 group-hover:bg-[var(--teal)] group-hover:border-[var(--teal)] transition-all duration-300 shadow-sm group-hover:scale-110">
                            <i data-lucide="shopping-bag" class="w-8 h-8"></i>
                        </div>
                        <h4 class="font-bold text-lg mb-2 text-white">Buy Beer & Merch</h4>
                        <p class="text-sm text-neutral-400">Automatically earn 10 pts for every $1 spent at checkout (min 50 pts).</p>
                    </div>
                    <div class="flex flex-col items-center text-center group">
                        <div class="w-16 h-16 bg-white/5 border border-white/10 rounded-full flex items-center justify-center text-white mb-4 group-hover:bg-[var(--teal)] group-hover:border-[var(--teal)] transition-all duration-300 shadow-sm group-hover:scale-110">
                            <i data-lucide="star" class="w-8 h-8"></i>
                        </div>
                        <h4 class="font-bold text-lg mb-2 text-white">Join Limited Drops</h4>
                        <p class="text-sm text-neutral-400">Bonus 50 pts for purchasing Limited & Seasonal Releases.</p>
                    </div>
                    <div class="flex flex-col items-center text-center group">
                        <div class="w-16 h-16 bg-white/5 border border-white/10 rounded-full flex items-center justify-center text-white mb-4 group-hover:bg-[var(--teal)] group-hover:border-[var(--teal)] transition-all duration-300 shadow-sm group-hover:scale-110">
                            <i data-lucide="calendar" class="w-8 h-8"></i>
                        </div>
                        <h4 class="font-bold text-lg mb-2 text-white">Seasonal Multipliers</h4>
                        <p class="text-sm text-neutral-400">2x Points Multiplier during Carnival & Parang Season.</p>
                    </div>
                    <div class="flex flex-col items-center text-center group">
                        <div class="w-16 h-16 bg-white/5 border border-white/10 rounded-full flex items-center justify-center text-white mb-4 group-hover:bg-[var(--teal)] group-hover:border-[var(--teal)] transition-all duration-300 shadow-sm group-hover:scale-110">
                            <i data-lucide="award" class="w-8 h-8"></i>
                        </div>
                        <h4 class="font-bold text-lg mb-2 text-white">Instant Vouchers</h4>
                        <p class="text-sm text-neutral-400">Redeem points for merch, discounts, tasting flights & Brewday access.</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- 3. KREWE REWARDS CATALOGUE -->
            <div class="lg:col-span-2 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-white/10 pb-4">
                    <div>
                        <h3 class="font-oswald font-bold text-3xl text-white uppercase tracking-wide">Rewards Catalogue (<?= count($rewards) ?>)</h3>
                        <p class="text-xs text-neutral-400 mt-1">Filter by category below. Click Redeem to generate your unique voucher or collection code.</p>
                    </div>
                    <span class="text-sm font-bold bg-[var(--teal)]/20 text-[var(--teal)] border border-[var(--teal)]/30 px-4 py-1.5 rounded-full shrink-0">
                        Balance: <strong id="catalogue-points-balance"><?= number_format($points) ?></strong> pts
                    </span>
                </div>

                <!-- Category Filter Bar -->
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($categories as $idx => $cat): ?>
                        <button
                            type="button"
                            onclick="filterRewardsCategory('<?= htmlspecialchars($cat, ENT_QUOTES) ?>', this)"
                            class="krewe-cat-btn px-3.5 py-1.5 rounded-xl text-xs font-bold uppercase tracking-wider transition border <?= $idx === 0 ? 'bg-[var(--gold)] text-black border-[var(--gold)] shadow' : 'bg-[#141414] text-neutral-300 border-white/10 hover:border-white/30 hover:text-white' ?>"
                        >
                            <?= htmlspecialchars($cat) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                
                <!-- Rewards Grid -->
                <div id="krewe-rewards-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <?php foreach ($rewards as $item): 
                        $rid = (int)$item['id'];
                        $cost = (int)$item['points_required'];
                        $stock = $item['stock_quantity'];
                        $limit = $item['redemption_limit'];
                        $userCnt = (int)($item['user_redemptions_count'] ?? 0);
                        $isOutOfStock = !empty($item['is_out_of_stock']);
                        $isLimitReached = !empty($item['is_limit_reached']);
                        $canAfford = $points >= $cost;
                        $pointsNeeded = max(0, $cost - $points);
                        $canRedeem = !$isOutOfStock && !$isLimitReached && $canAfford;

                        $typeColors = [
                            'physical'   => 'bg-blue-950/80 text-blue-300 border-blue-500/30',
                            'discount'   => 'bg-emerald-950/80 text-emerald-300 border-emerald-500/30',
                            'voucher'    => 'bg-amber-950/80 text-amber-300 border-amber-500/30',
                            'experience' => 'bg-purple-950/80 text-purple-300 border-purple-500/30'
                        ];
                        $rType = strtolower($item['reward_type'] ?? 'physical');
                        $typeBadgeClass = $typeColors[$rType] ?? $typeColors['physical'];
                    ?>
                    <div
                        class="krewe-reward-card bg-[#121212] border <?= $canRedeem ? 'border-white/15 hover:border-[var(--gold)]/60' : 'border-white/5 opacity-85' ?> rounded-2xl overflow-hidden group hover:shadow-2xl transition duration-300 flex flex-col justify-between"
                        data-reward-id="<?= $rid ?>"
                        data-category="<?= htmlspecialchars($item['category']) ?>"
                        data-cost="<?= $cost ?>"
                        data-out-of-stock="<?= $isOutOfStock ? '1' : '0' ?>"
                        data-limit-reached="<?= $isLimitReached ? '1' : '0' ?>"
                    >
                        <div>
                            <div class="aspect-square overflow-hidden relative bg-gradient-to-b from-[#171717] to-[#0a0a0a] flex items-center justify-center">
                                <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="w-full h-full object-contain object-center group-hover:scale-105 transition duration-700" />
                                <div class="absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-black/70 to-transparent pointer-events-none"></div>
                                <div class="absolute top-3 left-3 flex flex-wrap gap-1.5 z-10">
                                    <span class="bg-black/90 backdrop-blur text-white text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-lg border border-white/10">
                                        <?= htmlspecialchars($item['category']) ?>
                                    </span>
                                    <span class="<?= $typeBadgeClass ?> backdrop-blur text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-lg border">
                                        <?= htmlspecialchars(ucfirst($rType)) ?>
                                    </span>
                                </div>

                                <!-- Stock Badge -->
                                <div class="absolute top-3 right-3">
                                    <?php if ($isOutOfStock): ?>
                                        <span id="stock-badge-<?= $rid ?>" class="bg-red-950/90 text-red-300 border border-red-500/40 text-[10px] font-bold uppercase px-2.5 py-1 rounded-lg">
                                            Out of Stock
                                        </span>
                                    <?php elseif ($stock !== null && $stock <= 10): ?>
                                        <span id="stock-badge-<?= $rid ?>" class="bg-amber-950/90 text-amber-300 border border-amber-500/40 text-[10px] font-bold uppercase px-2.5 py-1 rounded-lg">
                                            Only <?= $stock ?> Left
                                        </span>
                                    <?php elseif ($stock !== null): ?>
                                        <span id="stock-badge-<?= $rid ?>" class="bg-black/80 text-neutral-300 border border-white/10 text-[10px] font-semibold px-2.5 py-1 rounded-lg">
                                            <?= $stock ?> in stock
                                        </span>
                                    <?php else: ?>
                                        <span id="stock-badge-<?= $rid ?>" class="bg-emerald-950/80 text-emerald-300 border border-emerald-500/30 text-[10px] font-semibold px-2.5 py-1 rounded-lg">
                                            Instant Digital
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <!-- Overlay if Locked / Out of Stock / Limit Reached -->
                                <div
                                    id="lock-overlay-<?= $rid ?>"
                                    class="absolute inset-0 bg-black/65 backdrop-blur-[2px] flex items-center justify-center <?= $canRedeem ? 'hidden' : '' ?>"
                                >
                                    <span id="lock-label-<?= $rid ?>" class="bg-black/90 border border-white/15 text-white px-4 py-2 rounded-full text-xs font-bold flex items-center shadow-lg">
                                        <?php if ($isOutOfStock): ?>
                                            <i data-lucide="x-circle" class="w-3.5 h-3.5 mr-2 text-red-400"></i> Out of Stock
                                        <?php elseif ($isLimitReached): ?>
                                            <i data-lucide="check-circle" class="w-3.5 h-3.5 mr-2 text-emerald-400"></i> Limit Reached (<?= $limit ?>/<?= $limit ?>)
                                        <?php else: ?>
                                            <i data-lucide="lock" class="w-3.5 h-3.5 mr-2 text-[var(--gold)]"></i> Need <?= number_format($pointsNeeded) ?> more pts
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="p-5 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <h4 class="font-bold text-white text-lg font-oswald tracking-wide leading-tight"><?= htmlspecialchars($item['name']) ?></h4>
                                    <?php if ($canRedeem): ?>
                                        <span class="afford-badge shrink-0 bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 text-[10px] font-bold uppercase px-2 py-0.5 rounded">
                                            Unlocked
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-neutral-400 leading-relaxed line-clamp-2"><?= htmlspecialchars($item['description'] ?? '') ?></p>
                                <?php if ($limit !== null): ?>
                                    <p class="text-[10px] text-neutral-500 font-semibold uppercase tracking-wider pt-1">
                                        Member Limit: <?= $userCnt ?> / <?= $limit ?> Redeemed
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-3 border-t border-white/5 flex justify-between items-center">
                            <span class="text-[var(--gold)] font-oswald font-bold text-lg bg-black border border-white/10 px-3 py-1 rounded-xl">
                                <?= number_format($cost) ?> <span class="text-xs text-neutral-400 font-sans font-normal">pts</span>
                            </span>
                            <button
                                type="button"
                                id="redeem-btn-<?= $rid ?>"
                                onclick='openRedeemModal(<?= json_encode([
                                    "id"          => $rid,
                                    "name"        => $item["name"],
                                    "category"    => $item["category"],
                                    "reward_type" => $rType,
                                    "cost"        => $cost,
                                    "description" => $item["description"] ?? "",
                                    "image"       => $item["image_url"]
                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                <?= !$canRedeem ? 'disabled' : '' ?>
                                class="px-5 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider transition flex items-center gap-1.5 <?= $canRedeem ? 'bg-[var(--gold)] text-black hover:bg-yellow-400 shadow-lg cursor-pointer' : 'bg-white/5 text-neutral-500 cursor-not-allowed border border-white/10' ?>"
                            >
                                <?php if ($isOutOfStock): ?>
                                    Sold Out
                                <?php elseif ($isLimitReached): ?>
                                    Max Claimed
                                <?php elseif ($canAfford): ?>
                                    <i data-lucide="gift" class="w-3.5 h-3.5"></i> Redeem
                                <?php else: ?>
                                    Locked
                                <?php endif; ?>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- SIDEBAR: MY RECENT REDEMPTIONS, FEATURED & RANKS -->
            <div class="space-y-8">
                
                <!-- 4. MY KREWE WALLET & RECENT REDEMPTIONS -->
                <div class="bg-[#111111] border border-white/10 rounded-2xl p-6 shadow-2xl space-y-4">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <h3 class="font-oswald font-bold text-xl uppercase tracking-wide text-white flex items-center gap-2">
                            <i data-lucide="ticket" class="w-5 h-5 text-[var(--gold)]"></i> My Redeemed Vouchers
                        </h3>
                        <a href="?route=profile&tab=krewe" class="text-[11px] font-bold uppercase text-[var(--gold)] hover:underline">Full History</a>
                    </div>

                    <div id="sidebar-redemptions-list" class="space-y-3 max-h-80 overflow-y-auto pr-1">
                        <?php if (empty($userRedemptions)): ?>
                            <div id="empty-redemptions-msg" class="text-center py-6 text-neutral-500 text-xs">
                                No rewards redeemed yet. Pick an unlocked reward on the left to claim your first voucher!
                            </div>
                        <?php else: ?>
                            <?php foreach (array_slice($userRedemptions, 0, 5) as $red): ?>
                                <div class="bg-black/60 border border-white/10 rounded-xl p-3.5 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-xs text-white truncate"><?= htmlspecialchars($red['reward_name']) ?></span>
                                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-emerald-950 text-emerald-400 border border-emerald-500/30">
                                            <?= htmlspecialchars($red['status']) ?>
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] font-mono text-amber-300 bg-neutral-900/90 px-2.5 py-1 rounded border border-white/5">
                                        <span>Voucher: <?= htmlspecialchars($red['voucher_code'] ?? $red['redemption_reference']) ?></span>
                                        <span class="text-neutral-400">-<?= number_format((int)$red['points_spent']) ?> pts</span>
                                    </div>
                                    <div class="text-[10px] text-neutral-500 flex justify-between">
                                        <span>Ref: <?= htmlspecialchars($red['redemption_reference']) ?></span>
                                        <span><?= date('M j, Y', strtotime($red['redeemed_at'])) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 5. KREWE RANKS -->
                <div class="bg-[#111111] border border-white/10 rounded-2xl p-6 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-[var(--gold)]/5 rounded-full -mr-10 -mt-10 z-0"></div>
                    <div class="relative z-10">
                        <h3 class="font-oswald font-bold text-xl uppercase tracking-wide text-white mb-6 drop-shadow-sm">Krewe Ranks</h3>
                        <div class="space-y-6">
                        <?php foreach ($ranks as $idx => $rank): ?>
                            <?php 
                            $isCurrent = $rank['name'] === $currentRank['name'];
                            $isPast = max($points, (int)($account['lifetime_points_earned'] ?? 0)) >= $rank['min'];
                            ?>
                            <div class="flex items-center relative <?= ($isPast || $isCurrent) ? 'opacity-100' : 'opacity-40' ?>">
                                <?php if ($idx !== count($ranks) - 1): ?>
                                    <div class="absolute left-5 top-10 w-0.5 h-6 bg-white/10"></div>
                                <?php endif; ?>
                                
                                <div class="w-10 h-10 rounded-full flex items-center justify-center border-2 z-10 transition-all duration-300 <?= $isCurrent ? 'bg-black border-[var(--gold)] text-[var(--gold)] shadow-[0_0_15px_rgba(212,160,23,0.3)] scale-110' : ($isPast ? 'bg-[var(--teal)] border-[var(--teal)] text-white' : 'bg-neutral-900 border-white/10 text-neutral-500') ?>">
                                    <i data-lucide="<?= htmlspecialchars($rank['icon']) ?>" class="w-5 h-5"></i>
                                </div>
                                <div class="ml-4 flex-1">
                                    <div class="flex justify-between items-center">
                                        <h4 class="font-bold text-sm <?= $isCurrent ? 'text-[var(--gold)] uppercase tracking-wider' : 'text-white uppercase tracking-wider' ?>"><?= htmlspecialchars($rank['name']) ?></h4>
                                        <?php if ($isCurrent): ?>
                                            <span class="text-[10px] bg-[var(--teal)] text-white px-2 py-0.5 rounded-full font-bold tracking-widest uppercase">YOU</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-neutral-400"><?= htmlspecialchars($rank['range']) ?> pts</p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 6. RECENT POINTS LEDGER -->
                <div class="bg-[#111111] border border-white/10 rounded-2xl p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <h3 class="font-oswald font-bold text-lg uppercase tracking-wide text-white flex items-center gap-2">
                            <i data-lucide="history" class="w-4 h-4 text-teal-400"></i> Recent Points Activity
                        </h3>
                        <a href="?route=profile&tab=krewe" class="text-[11px] font-bold uppercase text-teal-400 hover:underline">All Transactions</a>
                    </div>
                    <div id="sidebar-transactions-list" class="space-y-2.5 max-h-64 overflow-y-auto pr-1">
                        <?php foreach (array_slice($userTransactions, 0, 6) as $tx): 
                            $amt = (int)$tx['points_amount'];
                            $isPositive = $amt > 0;
                        ?>
                            <div class="flex items-center justify-between gap-2 bg-black/40 border border-white/5 p-2.5 rounded-xl text-xs">
                                <div class="min-w-0">
                                    <p class="text-white font-semibold truncate"><?= htmlspecialchars($tx['description']) ?></p>
                                    <p class="text-[10px] text-neutral-500"><?= date('M j, Y g:i A', strtotime($tx['created_at'])) ?></p>
                                </div>
                                <span class="font-mono font-bold shrink-0 <?= $isPositive ? 'text-emerald-400' : 'text-amber-400' ?>">
                                    <?= $isPositive ? '+' . number_format($amt) : number_format($amt) ?> pts
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==================== REDEMPTION CONFIRMATION MODAL ==================== -->
<div id="krewe-redeem-modal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-black/80 backdrop-blur-sm p-4">
    <div class="bg-[#141414] border border-white/15 rounded-3xl max-w-md w-full overflow-hidden shadow-2xl animate-fade-in">
        <div class="h-1.5 bg-gradient-to-r from-[var(--rust)] via-[var(--gold)] to-emerald-500"></div>
        <div class="p-6 space-y-5">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-16 h-16 aspect-square rounded-2xl bg-[#0a0a0a] border border-white/15 overflow-hidden shrink-0 flex items-center justify-center">
                        <img id="modal-reward-image" src="/public/images/krewe_sticker_pack.jpg" alt="Reward Preview" class="w-full h-full object-cover object-center" />
                    </div>
                    <div>
                        <span id="modal-reward-category" class="text-[10px] font-bold uppercase tracking-widest text-[var(--gold)] block">Category</span>
                        <h3 id="modal-reward-name" class="text-xl font-oswald font-bold text-white uppercase">Reward Name</h3>
                    </div>
                </div>
                <button type="button" onclick="closeRedeemModal()" class="text-neutral-400 hover:text-white p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <p id="modal-reward-desc" class="text-xs text-neutral-300 leading-relaxed bg-black/50 p-3.5 rounded-xl border border-white/5"></p>

            <!-- Points Calculation Breakdown -->
            <div class="bg-black/70 border border-white/10 rounded-2xl p-4 space-y-2.5 text-sm">
                <div class="flex justify-between items-center text-neutral-400">
                    <span>Current Balance:</span>
                    <strong id="modal-current-balance" class="text-white font-mono">0 pts</strong>
                </div>
                <div class="flex justify-between items-center text-amber-400">
                    <span>Points Required:</span>
                    <strong id="modal-points-cost" class="font-mono">-0 pts</strong>
                </div>
                <div class="border-t border-white/10 pt-2.5 flex justify-between items-center">
                    <span class="font-bold text-white">Remaining Balance:</span>
                    <strong id="modal-remaining-balance" class="text-lg font-oswald text-emerald-400">0 pts</strong>
                </div>
            </div>

            <div id="modal-redeem-error" class="hidden bg-red-950/80 border border-red-500/40 text-red-300 text-xs p-3 rounded-xl"></div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeRedeemModal()" class="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-neutral-300 text-xs font-bold uppercase tracking-wider transition">
                    Cancel
                </button>
                <button type="button" id="modal-confirm-redeem-btn" onclick="confirmRewardRedemption()" class="px-6 py-2.5 rounded-xl bg-[var(--gold)] hover:bg-yellow-400 text-black text-xs font-bold uppercase tracking-wider transition shadow-lg flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span>Confirm Redemption</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentUserPoints = <?= (int)$points ?>;
let selectedRewardForModal = null;

function filterRewardsCategory(category, btn) {
    document.querySelectorAll('.krewe-cat-btn').forEach(b => {
        b.classList.remove('bg-[var(--gold)]', 'text-black', 'border-[var(--gold)]', 'shadow');
        b.classList.add('bg-[#141414]', 'text-neutral-300', 'border-white/10');
    });
    if (btn) {
        btn.classList.add('bg-[var(--gold)]', 'text-black', 'border-[var(--gold)]', 'shadow');
        btn.classList.remove('bg-[#141414]', 'text-neutral-300', 'border-white/10');
    }

    document.querySelectorAll('.krewe-reward-card').forEach(card => {
        if (category === 'All' || card.dataset.category === category) {
            card.classList.remove('hidden');
        } else {
            card.classList.add('hidden');
        }
    });
}

function openRedeemModal(reward) {
    selectedRewardForModal = reward;
    const modal = document.getElementById('krewe-redeem-modal');
    if (!modal) return;

    document.getElementById('modal-reward-category').innerText = reward.category + ' • ' + reward.reward_type.toUpperCase();
    document.getElementById('modal-reward-name').innerText = reward.name;
    document.getElementById('modal-reward-desc').innerText = reward.description || 'Redeemable with your Jeff Brewery Krewe Points.';
    const modalImg = document.getElementById('modal-reward-image');
    if (modalImg && reward.image) {
        modalImg.src = reward.image;
        modalImg.alt = reward.name;
    }
    document.getElementById('modal-current-balance').innerText = currentUserPoints.toLocaleString() + ' pts';
    document.getElementById('modal-points-cost').innerText = '-' + reward.cost.toLocaleString() + ' pts';

    const remaining = currentUserPoints - reward.cost;
    document.getElementById('modal-remaining-balance').innerText = remaining.toLocaleString() + ' pts';

    const errBox = document.getElementById('modal-redeem-error');
    if (errBox) errBox.classList.add('hidden');

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    if (window.lucide) lucide.createIcons();
}

function closeRedeemModal() {
    const modal = document.getElementById('krewe-redeem-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    selectedRewardForModal = null;
}

function confirmRewardRedemption() {
    if (!selectedRewardForModal) return;

    const btn = document.getElementById('modal-confirm-redeem-btn');
    const errBox = document.getElementById('modal-redeem-error');
    btn.disabled = true;
    btn.innerHTML = '<span>Processing...</span>';

    fetch('?route=krewe/redeem', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ reward_id: selectedRewardForModal.id })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i data-lucide="check-circle" class="w-4 h-4"></i><span>Confirm Redemption</span>';

        if (!data.success) {
            if (errBox) {
                errBox.innerText = data.error || 'Unable to complete redemption.';
                errBox.classList.remove('hidden');
            }
            return;
        }

        // Update points balance across page
        currentUserPoints = data.new_balance;
        const heroBal = document.getElementById('hero-points-balance');
        const catBal = document.getElementById('catalogue-points-balance');
        if (heroBal) heroBal.innerText = currentUserPoints.toLocaleString();
        if (catBal) catBal.innerText = currentUserPoints.toLocaleString();

        const heroRedCnt = document.getElementById('hero-redemptions-count');
        if (heroRedCnt) {
            heroRedCnt.innerText = (parseInt(heroRedCnt.innerText || '0', 10) + 1).toString();
        }

        // Update stock badge if applicable
        if (data.remaining_stock !== null && data.remaining_stock !== undefined) {
            const sb = document.getElementById('stock-badge-' + data.reward_id);
            if (sb) {
                if (data.remaining_stock <= 0) {
                    sb.innerText = 'Out of Stock';
                } else if (data.remaining_stock <= 10) {
                    sb.innerText = 'Only ' + data.remaining_stock + ' Left';
                } else {
                    sb.innerText = data.remaining_stock + ' in stock';
                }
            }
        }

        // Refresh affordability of all cards on the page
        document.querySelectorAll('.krewe-reward-card').forEach(card => {
            const rId = card.dataset.rewardId;
            const cost = parseInt(card.dataset.cost || '0', 10);
            const isOos = (rId == data.reward_id && data.remaining_stock !== null && data.remaining_stock <= 0) || card.dataset.outOfStock === '1';
            const isLim = card.dataset.limitReached === '1';
            const overlay = document.getElementById('lock-overlay-' + rId);
            const lockLabel = document.getElementById('lock-label-' + rId);
            const rBtn = document.getElementById('redeem-btn-' + rId);

            if (isOos || isLim || currentUserPoints < cost) {
                if (overlay) overlay.classList.remove('hidden');
                if (lockLabel && !isOos && !isLim) {
                    lockLabel.innerHTML = '<i data-lucide="lock" class="w-3.5 h-3.5 mr-2 text-[var(--gold)]"></i> Need ' + (cost - currentUserPoints).toLocaleString() + ' more pts';
                }
                if (rBtn) {
                    rBtn.disabled = true;
                    rBtn.className = 'px-5 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider transition flex items-center gap-1.5 bg-white/5 text-neutral-500 cursor-not-allowed border border-white/10';
                    rBtn.innerText = isOos ? 'Sold Out' : 'Locked';
                }
            }
        });

        // Prepend to sidebar redemptions list
        const emptyMsg = document.getElementById('empty-redemptions-msg');
        if (emptyMsg) emptyMsg.remove();
        const redList = document.getElementById('sidebar-redemptions-list');
        if (redList) {
            const div = document.createElement('div');
            div.className = 'bg-emerald-950/30 border border-emerald-500/40 rounded-xl p-3.5 space-y-1.5 animate-fade-in';
            div.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-xs text-white truncate">${data.reward_name}</span>
                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-emerald-950 text-emerald-400 border border-emerald-500/30">${data.status}</span>
                </div>
                <div class="flex items-center justify-between text-[11px] font-mono text-amber-300 bg-neutral-900/90 px-2.5 py-1 rounded border border-white/5">
                    <span>Voucher: ${data.voucher_code}</span>
                    <span class="text-neutral-400">-${data.points_spent.toLocaleString()} pts</span>
                </div>
                <div class="text-[10px] text-neutral-400 flex justify-between">
                    <span>Ref: ${data.redemption_reference}</span>
                    <span>Just Now</span>
                </div>
            `;
            redList.prepend(div);
        }

        // Prepend to sidebar transactions list
        const txList = document.getElementById('sidebar-transactions-list');
        if (txList) {
            const txDiv = document.createElement('div');
            txDiv.className = 'flex items-center justify-between gap-2 bg-black/60 border border-amber-500/30 p-2.5 rounded-xl text-xs animate-fade-in';
            txDiv.innerHTML = `
                <div class="min-w-0">
                    <p class="text-white font-semibold truncate">Redeemed ${data.reward_name} (${data.redemption_reference})</p>
                    <p class="text-[10px] text-neutral-400">Just Now</p>
                </div>
                <span class="font-mono font-bold shrink-0 text-amber-400">-${data.points_spent.toLocaleString()} pts</span>
            `;
            txList.prepend(txDiv);
        }

        closeRedeemModal();

        // Show success notification banner
        const banner = document.getElementById('krewe-toast-banner');
        if (banner) {
            banner.className = 'bg-emerald-950/90 border border-emerald-500/50 text-white rounded-2xl p-5 shadow-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-4';
            banner.innerHTML = `
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-emerald-400 font-oswald font-bold uppercase tracking-wider text-base">
                        <i data-lucide="party-popper" class="w-5 h-5"></i>
                        Reward Redeemed Successfully!
                    </div>
                    <p class="text-sm text-neutral-200">
                        You claimed <strong>${data.reward_name}</strong> for <strong>${data.points_spent.toLocaleString()} pts</strong>.
                        Reference: <code class="bg-black/60 px-2 py-0.5 rounded text-amber-300 font-mono">${data.redemption_reference}</code> •
                        Voucher Code: <code class="bg-black/60 px-2 py-0.5 rounded text-emerald-300 font-mono">${data.voucher_code}</code>
                    </p>
                </div>
                <a href="?route=profile&tab=krewe" class="bg-[var(--gold)] text-black font-bold uppercase text-xs px-4 py-2.5 rounded-xl shrink-0 hover:bg-yellow-400 transition">
                    View in My Profile
                </a>
            `;
            banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        if (window.lucide) lucide.createIcons();
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i data-lucide="check-circle" class="w-4 h-4"></i><span>Confirm Redemption</span>';
        if (errBox) {
            errBox.innerText = 'Network error processing redemption.';
            errBox.classList.remove('hidden');
        }
    });
}
</script>
<?php endif; ?>
