<?php
$role = $role ?? 'customer';
$isAdmin = $role === 'admin';
$flashMessage = $_SESSION['flash_message'] ?? null;
unset($_SESSION['flash_message']);
?>

<div class="min-h-[80vh] bg-[#0A0A0A] flex items-center justify-center px-4 py-12 animate-fade-in">
    <div class="max-w-md w-full bg-[#111111] border border-white/10 rounded-3xl p-8 shadow-2xl space-y-8 relative overflow-hidden">
        <!-- Top Accent Bar -->
        <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-[var(--rust)] via-[var(--gold)] to-trini-red"></div>

        <div class="text-center space-y-2 pt-2">
            <div class="w-16 h-16 bg-neutral-900 border border-white/10 text-[var(--gold)] rounded-2xl flex items-center justify-center mx-auto shadow-lg">
                <i data-lucide="<?= $isAdmin ? 'shield-check' : 'user' ?>" class="w-8 h-8"></i>
            </div>
            <h1 class="text-3xl font-oswald font-bold uppercase text-white tracking-wide">
                <?= $isAdmin ? 'Admin Portal Access' : 'Customer Login' ?>
            </h1>
            <p class="text-xs text-neutral-400">
                <?= $isAdmin ? 'Management dashboard & customer activity monitoring' : 'Sign in to access your Krewe profile & loyalty points' ?>
            </p>
        </div>

        <!-- Role Switcher Tabs -->
        <div class="grid grid-cols-2 p-1.5 bg-black/60 rounded-2xl border border-white/10 text-xs font-bold font-oswald uppercase">
            <a href="?route=auth/login&role=customer" class="py-2.5 rounded-xl text-center transition flex items-center justify-center gap-1.5 <?= !$isAdmin ? 'bg-neutral-800 text-[var(--gold)] shadow border border-white/10' : 'text-neutral-400 hover:text-white' ?>">
                <i data-lucide="user" class="w-4 h-4"></i> Customer
            </a>
            <a href="?route=auth/login&role=admin" class="py-2.5 rounded-xl text-center transition flex items-center justify-center gap-1.5 <?= $isAdmin ? 'bg-neutral-800 text-[var(--gold)] shadow border border-white/10' : 'text-neutral-400 hover:text-white' ?>">
                <i data-lucide="shield" class="w-4 h-4"></i> Admin Portal
            </a>
        </div>

        <!-- Flash / Error Messages -->
        <?php if (!empty($flashMessage)): ?>
            <div class="bg-amber-500/15 border border-amber-500/40 text-amber-300 text-xs font-medium px-4 py-3 rounded-xl flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-amber-400 shrink-0"></i>
                <span><?= htmlspecialchars($flashMessage) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="bg-red-500/15 border border-red-500/40 text-red-300 text-xs font-medium px-4 py-3 rounded-xl flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 text-red-400 shrink-0"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Clean Login Form -->
        <form action="?route=auth/login" method="POST" class="space-y-5">
            <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">

            <div class="form-group">
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-neutral-300 mb-2">Email Address</label>
                <div class="relative">
                    <i data-lucide="mail" class="w-5 h-5 absolute left-3.5 top-3.5 text-neutral-500"></i>
                    <input 
                        type="email" 
                        id="email"
                        name="email" 
                        placeholder="name@example.com" 
                        required 
                        class="w-full bg-black/60 border border-white/15 rounded-xl pl-11 pr-4 py-3 text-sm text-white focus:outline-none focus:border-[var(--gold)] transition"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-neutral-300 mb-2">Password</label>
                <div class="relative">
                    <i data-lucide="lock" class="w-5 h-5 absolute left-3.5 top-3.5 text-neutral-500"></i>
                    <input 
                        type="password" 
                        id="password"
                        name="password" 
                        placeholder="••••••••" 
                        required 
                        class="w-full bg-black/60 border border-white/15 rounded-xl pl-11 pr-4 py-3 text-sm text-white focus:outline-none focus:border-[var(--gold)] transition"
                    >
                </div>
            </div>

            <button type="submit" class="w-full bg-[var(--gold)] text-black font-oswald font-bold uppercase tracking-widest text-base py-4 rounded-xl hover:bg-yellow-500 transition shadow-xl flex items-center justify-center gap-2">
                <span>Sign In as <?= $isAdmin ? 'Admin' : 'Customer' ?></span>
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            </button>
        </form>

        <div class="pt-4 border-t border-white/10 text-center text-xs text-neutral-400">
            Don't have an account? 
            <a href="?route=auth/register&role=<?= htmlspecialchars($role) ?>" class="text-[var(--gold)] font-bold hover:underline">
                Create <?= $isAdmin ? 'Admin' : 'Customer' ?> Account
            </a>
        </div>
    </div>
</div>
