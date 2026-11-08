<div class="bg-[#0A0A0A] min-h-screen py-16 px-4 sm:px-6 lg:px-8" id="gift-cards-container">
   <div class="max-w-7xl mx-auto">
      <div class="bg-neutral-900 rounded-3xl border border-neutral-800 shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-2 min-h-[600px]">
         
         <!-- Left: Image/Visual & Live Card Preview Canvas -->
         <div class="relative bg-neutral-950 flex flex-col items-center justify-center p-8 md:p-12 overflow-hidden border-b lg:border-b-0 lg:border-r border-neutral-800">
            <!-- Background Artwork -->
            <div class="absolute inset-0 opacity-20">
               <img 
                 src="/public/images/gift_card.jpg" 
                 alt="Jeff Brewery Gift Card" 
                 class="w-full h-full object-cover blur-sm scale-105" 
               />
            </div>
            <div class="absolute inset-0 bg-gradient-to-t from-neutral-950 via-neutral-950/50 to-transparent"></div>
            
            <!-- Live Preview Card Wrapper -->
            <div class="relative z-10 w-full max-w-[440px] aspect-[1.6/1] bg-neutral-900 rounded-2xl border border-neutral-700/60 shadow-[0_15px_35px_rgba(0,0,0,0.75)] overflow-hidden flex flex-col justify-between p-6 transition-transform duration-300 hover:scale-[1.02]">
               <!-- Official Jeff Brewery Gift Card Artwork -->
               <img id="card-preview-bg" src="/public/images/gift_card.jpg" class="absolute inset-0 w-full h-full object-cover z-0" alt="Jeff Brewery Gift Voucher">
               <div class="absolute inset-0 bg-gradient-to-b from-black/50 via-transparent to-black/85 z-0"></div>

               <!-- Card Header Info -->
               <div class="relative z-10 flex justify-between items-start">
                  <div>
                     <p class="text-[10px] tracking-widest text-jeff-gold uppercase font-bold drop-shadow">Digital Gift Voucher</p>
                     <h3 class="text-lg font-display font-black text-white uppercase tracking-wider mt-0.5 drop-shadow">Jeff Brewery</h3>
                  </div>
                  <div class="bg-black/75 backdrop-blur-md border border-jeff-gold/40 px-4 py-1.5 rounded-full shadow-lg">
                     <span class="text-xl font-display font-extrabold text-jeff-gold">$<span id="preview-amount">50</span></span>
                  </div>
               </div>

               <!-- Live Message Preview Box -->
               <div class="relative z-10 mt-auto pb-2">
                  <p id="preview-msg" class="text-neutral-100 text-xs sm:text-sm font-light italic line-clamp-2 drop-shadow-[0_2px_4px_rgba(0,0,0,0.9)]">"Happy Birthday! Enjoy some premium vibes!"</p>
               </div>

               <!-- Card Footer Meta -->
               <div class="relative z-10 flex justify-between items-end border-t border-white/15 pt-2.5 text-[11px] text-neutral-300">
                  <div>
                     <p class="uppercase text-[9px] tracking-wider text-jeff-gold font-bold">To</p>
                     <p id="preview-to" class="text-white font-semibold truncate max-w-[140px]">Alex</p>
                  </div>
                  <div class="text-right">
                     <p class="uppercase text-[9px] tracking-wider text-jeff-gold font-bold">From</p>
                     <p id="preview-from" class="text-white font-semibold truncate max-w-[140px]">Sam</p>
                  </div>
               </div>
            </div>

            <div class="relative z-10 text-center mt-8 max-w-sm">
               <h1 class="text-2xl font-display font-bold text-white uppercase tracking-wide">Give the Gift of Vibes</h1>
               <p class="text-neutral-400 text-sm font-light mt-1">
                  Let them pick exactly what they want. Delivered instantly with your personal message.
               </p>
            </div>
         </div>

         <!-- Right: Selection & Customization Inputs -->
         <div class="p-8 md:p-12 flex flex-col justify-center text-white">
            <h2 class="text-3xl font-display font-bold text-white mb-2 uppercase">Configure Gift Voucher</h2>
            <p class="text-neutral-400 mb-6 text-sm font-light">Select an amount and add your recipient delivery details below.</p>

            <!-- Amounts Grid -->
            <div class="grid grid-cols-3 gap-3 mb-8" id="amounts-grid">
               <?php 
               $amounts = [25, 50, 100, 250, 500, 1000];
               foreach ($amounts as $amount):
                   $isDefault = ($amount === 50);
               ?>
                  <button
                    type="button"
                    data-amount="<?= $amount ?>"
                    class="amount-btn py-3 px-2 rounded-xl font-display font-bold text-lg border-2 transition-all duration-200 relative focus:outline-none <?= $isDefault ? 'border-jeff-orange bg-jeff-orange/5 text-jeff-orange shadow-md scale-105' : 'border-neutral-800 bg-black text-neutral-400 hover:border-neutral-700 hover:bg-neutral-900 hover:text-white' ?>"
                  >
                     $<?= $amount ?>
                     <div class="check-indicator absolute -top-1.5 -right-1.5 bg-jeff-orange text-white rounded-full p-0.5 shadow-sm <?= $isDefault ? '' : 'hidden' ?>">
                        <i data-lucide="check" class="w-3 h-3"></i>
                     </div>
                  </button>
               <?php endforeach; ?>
            </div>

            <!-- Custom Form Integration Inputs -->
            <div class="space-y-4 mb-8">
               <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                     <label class="block text-xs uppercase tracking-wider text-neutral-400 font-bold mb-1.5">Recipient Name</label>
                     <input type="text" id="input-to" class="w-full bg-black/50 border border-neutral-800 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-jeff-orange transition" placeholder="Alex" required>
                  </div>
                  <div>
                     <label class="block text-xs uppercase tracking-wider text-neutral-400 font-bold mb-1.5">Recipient Email</label>
                     <input type="email" id="input-email" class="w-full bg-black/50 border border-neutral-800 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-jeff-orange transition" placeholder="alex@example.com" required>
                  </div>
               </div>

               <div>
                  <label class="block text-xs uppercase tracking-wider text-neutral-400 font-bold mb-1.5">Your Name</label>
                  <input type="text" id="input-from" class="w-full bg-black/50 border border-neutral-800 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-jeff-orange transition" placeholder="Sam" required>
               </div>

               <div>
                  <label class="block text-xs uppercase tracking-wider text-neutral-400 font-bold mb-1.5">Personal Message</label>
                  <textarea id="input-msg" rows="2" maxlength="160" class="w-full bg-black/50 border border-neutral-800 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-jeff-orange transition placeholder-neutral-600" placeholder="Happy Birthday! Enjoy some premium vibes!"></textarea>
               </div>
            </div>

            <div class="mt-auto">
               <div class="flex justify-between items-center mb-6">
                  <span class="text-neutral-400 font-bold uppercase tracking-wider text-sm">Total</span>
                  <span class="text-3xl font-display font-bold text-white" id="total-display">$50</span>
               </div>
               <button 
                 id="add-giftcard-btn"
                 class="w-full bg-jeff-orange text-white font-bold py-5 rounded-xl hover:bg-orange-600 transition shadow-xl text-lg flex justify-center items-center uppercase tracking-wide group focus:outline-none"
               >
                 Add to Cart <i data-lucide="shopping-cart" class="ml-2 w-5 h-5 transform group-hover:scale-110 transition"></i>
               </button>
            </div>
         </div>
      </div>
   </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    let selectedAmount = 50;

    const amountBtns = document.querySelectorAll('.amount-btn');
    const totalDisplay = document.getElementById('total-display');
    const addBtn = document.getElementById('add-giftcard-btn');

    // Canvas Preview DOM Links
    const inputTo = document.getElementById('input-to');
    const inputFrom = document.getElementById('input-from');
    const inputMsg = document.getElementById('input-msg');

    const previewAmount = document.getElementById('preview-amount');
    const previewTo = document.getElementById('preview-to');
    const previewFrom = document.getElementById('preview-from');
    const previewMsg = document.getElementById('preview-msg');

    // Live Synchronizer Event Handlers
    inputTo.addEventListener('input', (e) => {
        previewTo.textContent = e.target.value.trim() || 'Alex';
    });

    inputFrom.addEventListener('input', (e) => {
        previewFrom.textContent = e.target.value.trim() || 'Sam';
    });

    inputMsg.addEventListener('input', (e) => {
        previewMsg.textContent = e.target.value.trim()
            ? `"${e.target.value.trim()}"`
            : '"Happy Birthday! Enjoy some premium vibes!"';
    });

    // Amount Selection Interceptor
    amountBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            selectedAmount = parseInt(btn.dataset.amount, 10);
            totalDisplay.textContent = `$${selectedAmount}`;
            previewAmount.textContent = selectedAmount;

            // Reset execution classes
            amountBtns.forEach(b => {
                b.className = "amount-btn py-3 px-2 rounded-xl font-display font-bold text-lg border-2 transition-all duration-200 relative focus:outline-none border-neutral-800 bg-black text-neutral-400 hover:border-neutral-700 hover:bg-neutral-900 hover:text-white";
                b.querySelector('.check-indicator').classList.add('hidden');
            });

            // Set active states
            btn.className = "amount-btn py-3 px-2 rounded-xl font-display font-bold text-lg border-2 transition-all duration-200 relative focus:outline-none border-jeff-orange bg-jeff-orange/5 text-jeff-orange shadow-md scale-105";
            btn.querySelector('.check-indicator').classList.remove('hidden');
        });
    });

    // AJAX Submission Processing Form Hook
    addBtn.addEventListener('click', () => {
        const recipientEmail = document.getElementById('input-email').value.trim();

        // Basic frontend verification validation checking
        if (!inputTo.value.trim() || !inputFrom.value.trim() || !recipientEmail) {
            alert('Please populate the Recipient Details, Email, and Sender fields.');
            return;
        }

        // Generate descriptive custom configurations object payload mapping
        const giftCardData = {
            id: `gift-card-${selectedAmount}-${Date.now()}`,
            qty: 1,
            custom_metadata: {
                amount: selectedAmount,
                to_name: inputTo.value.trim(),
                to_email: recipientEmail,
                from_name: inputFrom.value.trim(),
                message: inputMsg.value.trim()
            }
        };

        // Disable button and show loader UI state changes
        const originalText = addBtn.innerHTML;
        addBtn.setAttribute('disabled', 'true');
        addBtn.innerHTML = '<i data-lucide="loader-2" class="w-5 h-5 mr-2 animate-spin"></i> Adding to Cart...';
        if (window.lucide) lucide.createIcons();

        // Execution of cart route post fetch
        fetch('?route=cart/add', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(giftCardData)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                addBtn.innerHTML = '<i data-lucide="check" class="w-5 h-5 mr-2"></i> Added!';
                if (window.lucide) lucide.createIcons();

                document.querySelectorAll('.cart-count').forEach(badge => {
                    badge.innerText = data.count;
                    badge.classList.remove('hidden');
                    badge.classList.add('animate-bounce');
                });
                document.querySelectorAll('.cart-count-text').forEach(badge => {
                    badge.innerText = data.count;
                });

                setTimeout(() => {
                    addBtn.removeAttribute('disabled');
                    addBtn.innerHTML = originalText;
                    if (window.lucide) lucide.createIcons();

                    const cartToggle = document.querySelector('.cart-toggle');
                    if (cartToggle) {
                        cartToggle.click();
                    }
                }, 800);
            } else {
                alert('Failed to update cart structure backend endpoints.');
                addBtn.removeAttribute('disabled');
                addBtn.innerHTML = originalText;
                if (window.lucide) lucide.createIcons();
            }
        })
        .catch(err => {
            console.error(err);
            addBtn.removeAttribute('disabled');
            addBtn.innerHTML = originalText;
            if (window.lucide) lucide.createIcons();
        });
    });

    if (window.lucide) {
        window.lucide.createIcons();
    }
});
</script>
